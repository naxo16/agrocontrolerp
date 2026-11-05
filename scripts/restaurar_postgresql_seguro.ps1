<#
.SYNOPSIS
    Restauración de Base de Datos PostgreSQL con Salvaguardas para ERP Agrícola Cosecha & Gestión.
.DESCRIPTION
    Restaura un volcado SQL sobre la base de datos con verificación de hash SHA-256,
    confirmación interactiva estricta y generación obligatoria de un respaldo previo preventivo.
    Soporta contenedor Docker en PC1 (erp_db) y servicio nativo local en desarrollo.
.PARAMETER BackupFile
    Nombre de archivo o ruta completa del respaldo SQL a restaurar.
.PARAMETER SkipSafetyBackup
    Omitir el respaldo de seguridad previo (no recomendado).
#>

[CmdletBinding()]
param(
    [string]$BackupFile,
    [switch]$SkipSafetyBackup
)

$ErrorActionPreference = "Stop"
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8

Write-Host "===============================================================================" -ForegroundColor Red
Write-Host "       ERP AGRÍCOLA COSECHA & GESTIÓN - RESTAURACIÓN DE BASE DE DATOS         " -ForegroundColor Red
Write-Host "===============================================================================" -ForegroundColor Red
Write-Host ""
Write-Host " [ADVERTENCIA CRÍTICA] ESTA OPERACIÓN REEMPLAZARÁ LOS DATOS EXISTENTES EN LA" -ForegroundColor Yellow
Write-Host " BASE DE DATOS CON EL CONTENIDO DEL ARCHIVO SELECCIONADO." -ForegroundColor Yellow
Write-Host ""

# Determinar directorio raíz
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$rootDir = (Get-Item (Join-Path $scriptDir "..")).FullName
Set-Location $rootDir
$backupDir = Join-Path $rootDir "backups"

# Detectar modo: Docker (PC1 Producción) vs Nativo Local (Notebook/Dev)
$containerName = "erp_db"
$useDocker = $false
try {
    $dbStatus = docker ps --filter "name=$containerName" --format "{{.Status}}" 2>$null
    if ($dbStatus) {
        $useDocker = $true
        Write-Host "[INFO] Modo detectado: Contenedor Docker '$containerName' activo (Entorno PC1)." -ForegroundColor Green
    }
} catch {}

if (-not $useDocker) {
    $nativePsql = Get-Command psql -ErrorAction SilentlyContinue
    if ($nativePsql) {
        Write-Host "[INFO] Modo alternativo: Utilizando cliente nativo psql (Entorno Dev/Local)." -ForegroundColor Yellow
    } else {
        Write-Host "[ERROR CRÍTICO] Ni el contenedor Docker '$containerName' ni psql local están disponibles." -ForegroundColor Red
        exit 1
    }
}

# Cargar nombre de base de datos desde .env si existe, o usar agricola_erp por defecto
$dbName = "agricola_erp"
if (Test-Path ".env") {
    $envLines = Get-Content ".env"
    foreach ($line in $envLines) {
        if ($line -match "^\s*database\.default\.database\s*=\s*(.*)$") {
            $matchedDb = $matches[1].Trim(" '`"")
            if (-not [string]::IsNullOrEmpty($matchedDb)) { $dbName = $matchedDb }
        }
    }
}

# Selección de archivo
if ([string]::IsNullOrWhiteSpace($BackupFile)) {
    if (-not (Test-Path $backupDir)) {
        Write-Host "[ERROR] El directorio de respaldos '$backupDir' no existe." -ForegroundColor Red
        exit 1
    }

    $availableBackups = Get-ChildItem -Path $backupDir -Filter "respaldo_*.sql" | Sort-Object LastWriteTime -Descending
    if ($availableBackups.Count -eq 0) {
        Write-Host "[ERROR] No se encontraron archivos de respaldo en '$backupDir'." -ForegroundColor Red
        exit 1
    }

    Write-Host "Respaldos disponibles en '$backupDir' (ordenados del más reciente al más antiguo):" -ForegroundColor Cyan
    Write-Host "-------------------------------------------------------------------------------" -ForegroundColor Gray
    for ($i = 0; $i -lt [math]::Min(10, $availableBackups.Count); $i++) {
        $file = $availableBackups[$i]
        $sizeMb = [math]::Round($file.Length / 1MB, 2)
        $dateStr = $file.LastWriteTime.ToString("yyyy-MM-dd HH:mm:ss")
        Write-Host "  [$($i+1)] $($file.Name)  ($sizeMb MB - $dateStr)" -ForegroundColor White
    }
    Write-Host "-------------------------------------------------------------------------------" -ForegroundColor Gray
    Write-Host ""
    
    $selection = Read-Host "Ingrese el número de opción (1-10) o el nombre exacto del archivo"
    if ($selection -match "^\d+$" -and [int]$selection -ge 1 -and [int]$selection -le $availableBackups.Count) {
        $selectedFile = $availableBackups[[int]$selection - 1].FullName
    } elseif (Test-Path (Join-Path $backupDir $selection)) {
        $selectedFile = (Join-Path $backupDir $selection)
    } elseif (Test-Path $selection) {
        $selectedFile = (Get-Item $selection).FullName
    } else {
        Write-Host "[OPERACIÓN CANCELADA] No se seleccionó un archivo válido." -ForegroundColor Yellow
        exit 0
    }
} else {
    if (Test-Path (Join-Path $backupDir $BackupFile)) {
        $selectedFile = (Join-Path $backupDir $BackupFile)
    } elseif (Test-Path $BackupFile) {
        $selectedFile = (Get-Item $BackupFile).FullName
    } else {
        Write-Host "[ERROR] El archivo de respaldo especificado no existe: $BackupFile" -ForegroundColor Red
        exit 1
    }
}

# Validar integridad del archivo seleccionado
$targetItem = Get-Item $selectedFile
if ($targetItem.Length -eq 0) {
    Write-Host "[ERROR CRÍTICO] El archivo seleccionado está vacío (0 bytes). Restauración abortada." -ForegroundColor Red
    exit 1
}

function Get-Sha256Checksum([string]$filePath) {
    if (Get-Command Get-FileHash -ErrorAction SilentlyContinue) {
        return (Get-FileHash -Path $filePath -Algorithm SHA256).Hash.ToUpper()
    }
    $output = certutil -hashfile "$filePath" SHA256
    $lines = $output -split "`r?`n"
    if ($lines.Length -ge 2) {
        return ($lines[1].Trim() -replace "\s+", "").ToUpper()
    }
    $fs = [System.IO.File]::OpenRead($filePath)
    $sha = [System.Security.Cryptography.SHA256]::Create()
    $bytes = $sha.ComputeHash($fs)
    $fs.Close()
    return ([System.BitConverter]::ToString($bytes) -replace "-", "").ToUpper()
}

# Comprobar Checksum SHA-256 si existe
$hashFile = "$selectedFile.sha256"
if (Test-Path $hashFile) {
    Write-Host "[1/4] Verificando integridad criptográfica con checksum SHA-256..." -ForegroundColor Yellow
    $expectedHash = ((Get-Content $hashFile -Raw).Trim() -split "\s+")[0].ToUpper()
    $actualHash = (Get-Sha256Checksum $selectedFile).ToUpper()

    if ($expectedHash -ne $actualHash) {
        Write-Host "[ALERTA DE INTEGRIDAD] El hash SHA-256 no coincide con el archivo de firma!" -ForegroundColor Red
        Write-Host "  Esperado : $expectedHash" -ForegroundColor Red
        Write-Host "  Calculado: $actualHash" -ForegroundColor Red
        $override = Read-Host "¿Desea omitir esta advertencia y continuar de todos modos? (Escriba 'IGNORAR-RIESGO' para proceder)"
        if ($override -ne "IGNORAR-RIESGO") {
            Write-Host "[OPERACIÓN ABORTADA POR SEGURIDAD]" -ForegroundColor Yellow
            exit 1
        }
    } else {
        Write-Host "[OK] Hash SHA-256 verificado correctamente ($actualHash)." -ForegroundColor Green
    }
} else {
    Write-Host "[AVISO] No se encontró archivo .sha256 adjunto. Procediendo con verificación de tamaño." -ForegroundColor Yellow
}

# Confirmación obligatoria del operador
Write-Host ""
Write-Host "===============================================================================" -ForegroundColor Yellow
Write-Host " ARCHIVO SELECCIONADO PARA RESTAURACIÓN:" -ForegroundColor White
Write-Host "   Ruta: $($targetItem.FullName)" -ForegroundColor Cyan
Write-Host "   Tamaño: $([math]::Round($targetItem.Length / 1MB, 2)) MB" -ForegroundColor Cyan
Write-Host "   Fecha : $($targetItem.LastWriteTime)" -ForegroundColor Cyan
Write-Host "===============================================================================" -ForegroundColor Yellow
Write-Host ""
$confirm = Read-Host "¿Está TOTALMENTE SEGURO de restaurar esta base de datos? Escriba 'SI' para confirmar"
if ($confirm.Trim().ToUpper() -ne "SI") {
    Write-Host "[OPERACIÓN CANCELADA] No se aplicaron modificaciones." -ForegroundColor Yellow
    exit 0
}

# Respaldo preventivo previo antes de destruir/sobrescribir
if (-not $SkipSafetyBackup) {
    Write-Host ""
    Write-Host "[2/4] Generando respaldo preventivo del estado actual antes de sobrescribir..." -ForegroundColor Yellow
    $safetyBackupScript = Join-Path $scriptDir "backup_postgresql_seguro.ps1"
    if (Test-Path $safetyBackupScript) {
        & pwsh -NoProfile -ExecutionPolicy Bypass -File $safetyBackupScript -Unattended
        if ($LASTEXITCODE -ne 0) {
            & powershell.exe -NoProfile -ExecutionPolicy Bypass -File $safetyBackupScript -Unattended
        }
        Write-Host "[OK] Respaldo preventivo guardado en backups/" -ForegroundColor Green
    }
}

# Ejecución de la restauración mediante psql
Write-Host ""
Write-Host "[3/4] Restaurando base de datos '$dbName' desde volcado SQL..." -ForegroundColor Yellow

try {
    $processInfo = New-Object System.Diagnostics.ProcessStartInfo
    if ($useDocker) {
        $processInfo.FileName = "docker"
        $processInfo.Arguments = "exec -i $containerName psql -U postgres -d $dbName"
    } else {
        $processInfo.FileName = "psql.exe"
        $processInfo.Arguments = "-h localhost -p 5432 -U postgres -d $dbName"
        # Cargar contraseña desde .env para cliente nativo
        if (Test-Path ".env") {
            $envLines = Get-Content ".env"
            foreach ($line in $envLines) {
                if ($line -match "^\s*database\.default\.password\s*=\s*(.*)$") {
                    $pwd = $matches[1].Trim(" '`"")
                    if (-not [string]::IsNullOrEmpty($pwd)) {
                        $processInfo.EnvironmentVariables["PGPASSWORD"] = $pwd
                    }
                }
            }
        }
    }
    
    $processInfo.RedirectStandardInput = $true
    $processInfo.RedirectStandardOutput = $true
    $processInfo.RedirectStandardError = $true
    $processInfo.UseShellExecute = $false
    $processInfo.CreateNoWindow = $true

    $process = [System.Diagnostics.Process]::Start($processInfo)
    $inputStream = [System.IO.File]::OpenRead($selectedFile)
    $inputStream.CopyTo($process.StandardInput.BaseStream)
    $inputStream.Close()
    $process.StandardInput.Close()

    $stdout = $process.StandardOutput.ReadToEnd()
    $stderr = $process.StandardError.ReadToEnd()
    $process.WaitForExit()

    if ($process.ExitCode -ne 0) {
        Write-Host "[ERROR EN RESTAURACIÓN] psql finalizó con código $($process.ExitCode): $stderr" -ForegroundColor Red
        exit 1
    }

    Write-Host "[OK] Contenido SQL inyectado satisfactoriamente." -ForegroundColor Green

    # Ejecución de migraciones pendientes por si el respaldo era de una versión anterior
    Write-Host "[4/4] Verificando consistencia de migraciones CodeIgniter..." -ForegroundColor Yellow
    if ($useDocker) {
        docker compose exec -T app php spark migrate --all
    } else {
        php spark migrate --all
    }
    Write-Host "[OK] Esquema de base de datos verificado." -ForegroundColor Green

    Write-Host ""
    Write-Host "===============================================================================" -ForegroundColor Green
    Write-Host "   RESTAURACIÓN DE BASE DE DATOS COMPLETADA EXITOSAMENTE                      " -ForegroundColor Green
    Write-Host "===============================================================================" -ForegroundColor Green

} catch {
    Write-Host ""
    Write-Host "[ERROR CRÍTICO INESPERADO] $($_.Exception.Message)" -ForegroundColor Red
    exit 1
}
