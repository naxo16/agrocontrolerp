<#
.SYNOPSIS
    Respaldo de Base de Datos PostgreSQL seguro para ERP Agrícola Cosecha & Gestión.
.DESCRIPTION
    Ejecuta un volcado lógico (pg_dump) transaccional. Soporta tanto el contenedor Docker de PC1 (erp_db)
    como el servicio PostgreSQL local en entornos de desarrollo.
    Valida tamaño mayor a 0 bytes, calcula hash SHA-256 y aplica rotación de los últimos N respaldos.
.PARAMETER Unattended
    Si se especifica, no solicita confirmaciones interactivas ni pausa al finalizar.
.PARAMETER BackupDir
    Directorio de destino para los respaldos (por defecto .\backups).
.PARAMETER RetainCount
    Cantidad de respaldos a conservar localmente (por defecto 14).
#>

[CmdletBinding()]
param(
    [switch]$Unattended,
    [string]$BackupDir = "backups",
    [int]$RetainCount = 14
)

$ErrorActionPreference = "Stop"
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8

Write-Host "===============================================================================" -ForegroundColor Cyan
Write-Host "       ERP AGRÍCOLA COSECHA & GESTIÓN - RESPALDO SEGURO POSTGRESQL             " -ForegroundColor Cyan
Write-Host "===============================================================================" -ForegroundColor Cyan
Write-Host ""

# Determinar directorio raíz del ERP
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$rootDir = (Get-Item (Join-Path $scriptDir "..")).FullName
Set-Location $rootDir

# Resolver directorio de respaldos
$fullBackupDir = Join-Path $rootDir $BackupDir
if (-not (Test-Path $fullBackupDir)) {
    New-Item -ItemType Directory -Path $fullBackupDir -Force | Out-Null
    Write-Host "[INFO] Carpeta de respaldos creada: $fullBackupDir" -ForegroundColor Gray
}

# Detectar modo: Docker (PC1 Producción) vs Nativo Local (Notebook/Dev)
$containerName = "erp_db"
$useDocker = $false
try {
    $dbStatus = docker ps --filter "name=$containerName" --format "{{.Status}}" 2>$null
    if ($dbStatus) {
        $useDocker = $true
        Write-Host "[INFO] Modo detectado: Contenedor Docker '$containerName' activo (Entorno PC1)." -ForegroundColor Green
    }
} catch {
    # Docker daemon no disponible
}

if (-not $useDocker) {
    $nativePgDump = Get-Command pg_dump -ErrorAction SilentlyContinue
    if ($nativePgDump) {
        Write-Host "[INFO] Modo alternativo: Utilizando cliente nativo pg_dump (Entorno Dev/Local)." -ForegroundColor Yellow
    } else {
        Write-Host "[ERROR CRÍTICO] Ni el contenedor Docker '$containerName' ni pg_dump local están disponibles." -ForegroundColor Red
        Write-Host "Verifique que Docker Desktop esté corriendo en PC1 o que PostgreSQL esté en PATH." -ForegroundColor Yellow
        if (-not $Unattended) { Read-Host "Presione ENTER para salir..." }
        exit 1
    }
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

# Timestamp YYYYMMDD_HHMMSS
$timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
$backupFileName = "respaldo_agricola_$timestamp.sql"
$backupFilePath = Join-Path $fullBackupDir $backupFileName
$hashFilePath = Join-Path $fullBackupDir "$backupFileName.sha256"

Write-Host "[1/3] Extrayendo volcado transaccional desde PostgreSQL ($dbName)..." -ForegroundColor Yellow

try {
    $processInfo = New-Object System.Diagnostics.ProcessStartInfo
    if ($useDocker) {
        $processInfo.FileName = "docker"
        $processInfo.Arguments = "exec -i $containerName pg_dump -U postgres -d $dbName --clean --if-exists --no-owner"
    } else {
        $processInfo.FileName = "pg_dump.exe"
        $processInfo.Arguments = "-h localhost -p 5432 -U postgres -d $dbName --clean --if-exists --no-owner"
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
    
    $processInfo.RedirectStandardOutput = $true
    $processInfo.RedirectStandardError = $true
    $processInfo.UseShellExecute = $false
    $processInfo.CreateNoWindow = $true

    $process = [System.Diagnostics.Process]::Start($processInfo)
    $outputStream = [System.IO.File]::Create($backupFilePath)
    $process.StandardOutput.BaseStream.CopyTo($outputStream)
    $outputStream.Close()
    
    $errOutput = $process.StandardError.ReadToEnd()
    $process.WaitForExit()

    if ($process.ExitCode -ne 0) {
        throw "pg_dump finalizó con código de error $($process.ExitCode). Detalles: $errOutput"
    }

    # Validación de integridad de archivo
    if (-not (Test-Path $backupFilePath)) {
        throw "El archivo de respaldo no fue creado en el disco."
    }

    $fileInfo = Get-Item $backupFilePath
    if ($fileInfo.Length -le 0) {
        Remove-Item $backupFilePath -Force -ErrorAction SilentlyContinue
        throw "El archivo de respaldo generado está vacío (0 bytes). Se eliminó el archivo corrupto."
    }

    $sizeMb = [math]::Round($fileInfo.Length / 1MB, 2)
    Write-Host "[OK] Respaldo generado con éxito: $backupFileName ($sizeMb MB)" -ForegroundColor Green

    # Generación de Hash SHA-256
    Write-Host "[2/3] Calculando checksum criptográfico SHA-256..." -ForegroundColor Yellow
    $fileHash = Get-Sha256Checksum $backupFilePath
    "$fileHash  $backupFileName" | Out-File -FilePath $hashFilePath -Encoding ascii
    Write-Host "[OK] Checksum SHA-256: $fileHash" -ForegroundColor Green

    # Rotación automática de respaldos locales
    Write-Host "[3/3] Verificando rotación de respaldos (retención de últimos $RetainCount)..." -ForegroundColor Yellow
    $backups = Get-ChildItem -Path $fullBackupDir -Filter "respaldo_*.sql" | Sort-Object LastWriteTime -Descending

    if ($backups.Count -gt $RetainCount) {
        $toDelete = $backups | Select-Object -Skip $RetainCount
        foreach ($oldFile in $toDelete) {
            $oldHash = "$($oldFile.FullName).sha256"
            Write-Host "      -> Eliminando respaldo antiguo por rotación: $($oldFile.Name)" -ForegroundColor Gray
            Remove-Item $oldFile.FullName -Force -ErrorAction SilentlyContinue
            if (Test-Path $oldHash) {
                Remove-Item $oldHash -Force -ErrorAction SilentlyContinue
            }
        }
    }
    Write-Host "[OK] Rotación de respaldos completada." -ForegroundColor Green

    # Opcional en modo interactivo: copia externa
    if (-not $Unattended) {
        Write-Host ""
        Write-Host "¿Desea copiar este respaldo a una unidad externa (ej. D:\, E:\Backups, Pendrive USB)?" -ForegroundColor Cyan
        $destDrive = Read-Host "Ingrese la ruta de destino (o presione ENTER para omitir)"
        if (-not [string]::IsNullOrWhiteSpace($destDrive)) {
            try {
                if (-not (Test-Path $destDrive)) {
                    New-Item -ItemType Directory -Path $destDrive -Force | Out-Null
                }
                Copy-Item $backupFilePath -Destination $destDrive -Force
                Copy-Item $hashFilePath -Destination $destDrive -Force
                Write-Host "[OK] Copia de seguridad externa almacenada con éxito en: $destDrive" -ForegroundColor Green
            } catch {
                Write-Host "[AVISO] No fue posible copiar al destino especificado: $($_.Exception.Message)" -ForegroundColor Yellow
            }
        }
        Write-Host ""
        Write-Host "Operación finalizada satisfactoriamente." -ForegroundColor Green
    }

    exit 0

} catch {
    Write-Host ""
    Write-Host "[ERROR CRÍTICO EN RESPALDO] $($_.Exception.Message)" -ForegroundColor Red
    if ((Test-Path $backupFilePath) -and ((Get-Item $backupFilePath).Length -eq 0)) {
        Remove-Item $backupFilePath -Force -ErrorAction SilentlyContinue
    }
    if (-not $Unattended) { Read-Host "Presione ENTER para continuar..." }
    exit 1
}
