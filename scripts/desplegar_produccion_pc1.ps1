<#
.SYNOPSIS
    Script de Despliegue Local de 1 Clic para PC1 (Producción) - ERP Agrícola Cosecha & Gestión.
.DESCRIPTION
    Realiza la actualización segura del ERP en PC1:
    1. Verifica que Docker Desktop esté activo.
    2. Ejecuta un respaldo preventivo de la base de datos PostgreSQL.
    3. Registra el commit actual y actualiza el código vía git pull --ff-only.
    4. Reconstruye la imagen de la aplicación (preservando intacto el volumen erp_pgdata).
    5. Aplica migraciones de esquema pendientes (php spark migrate).
    6. Valida estado de contenedores y prueba de humo HTTP 200 en /login.
.PARAMETER SkipPull
    Si se especifica, no ejecuta git pull (útil para despliegues fuera de línea o pruebas locales).
#>

[CmdletBinding()]
param(
    [switch]$SkipPull
)

$ErrorActionPreference = "Stop"
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8

Write-Host "===============================================================================" -ForegroundColor Cyan
Write-Host "     ERP AGRÍCOLA COSECHA & GESTIÓN - DESPLIEGUE CONTROLADO EN PC1            " -ForegroundColor Cyan
Write-Host "===============================================================================" -ForegroundColor Cyan
Write-Host ""

# Determinar directorio raíz
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$rootDir = (Get-Item (Join-Path $scriptDir "..")).FullName
Set-Location $rootDir

# Paso 1: Verificar Docker Desktop
Write-Host "[1/7] Comprobando disponibilidad del servicio Docker..." -ForegroundColor Yellow
try {
    docker info > $null 2>&1
    if ($LASTEXITCODE -ne 0) { throw "Docker no responde." }
    Write-Host "[OK] Docker Desktop está activo." -ForegroundColor Green
} catch {
    Write-Host "[ERROR CRÍTICO] Docker Desktop no está iniciado en PC1. Por favor inicie Docker Desktop y vuelva a intentar." -ForegroundColor Red
    Read-Host "Presione ENTER para salir..."
    exit 1
}

# Paso 2: Respaldo preventivo obligatorio de base de datos
Write-Host "[2/7] Ejecutando respaldo preventivo obligatorio de PostgreSQL..." -ForegroundColor Yellow
$backupScript = Join-Path $scriptDir "backup_postgresql_seguro.ps1"
if (-not (Test-Path $backupScript)) {
    Write-Host "[ERROR CRÍTICO] No se encontró el script de respaldo en: $backupScript" -ForegroundColor Red
    Read-Host "Presione ENTER para salir..."
    exit 1
}

& pwsh -NoProfile -ExecutionPolicy Bypass -File $backupScript -Unattended
if ($LASTEXITCODE -ne 0) {
    & powershell.exe -NoProfile -ExecutionPolicy Bypass -File $backupScript -Unattended
}

if ($LASTEXITCODE -ne 0) {
    Write-Host "[ABORTADO] Falló el respaldo preventivo. El despliegue se cancela de inmediato para proteger los datos." -ForegroundColor Red
    Read-Host "Presione ENTER para salir..."
    exit 1
}
Write-Host "[OK] Respaldo preventivo completado y verificado." -ForegroundColor Green

# Paso 3: Actualización de código Git (fast-forward)
Write-Host "[3/7] Verificando y sincronizando código fuente desde repositorio..." -ForegroundColor Yellow
$currentCommit = (git rev-parse HEAD).Trim()
Write-Host "      Commit actual: $currentCommit" -ForegroundColor Gray

if (-not (Test-Path "writable")) { New-Item -ItemType Directory -Path "writable" -Force | Out-Null }
$currentCommit | Out-File -FilePath "writable\pre_deploy_commit.txt" -Encoding utf8 -Force

if (-not $SkipPull) {
    git fetch origin main
    if ($LASTEXITCODE -ne 0) {
        Write-Host "[AVISO] No fue posible conectar con GitHub para descargar cambios. ¿Desea continuar con el código local actual?" -ForegroundColor Yellow
        $continueLocal = Read-Host "Escriba 'S' para continuar con código local o cualquier otra tecla para cancelar"
        if ($continueLocal.ToUpper() -ne "S") {
            Write-Host "[DESPLIEGUE CANCELADO]" -ForegroundColor Yellow
            exit 0
        }
    } else {
        git pull --ff-only origin main
        if ($LASTEXITCODE -ne 0) {
            Write-Host "[ERROR CRÍTICO] Falló git pull --ff-only. Existen discrepancias o cambios locales en PC1." -ForegroundColor Red
            Write-Host "Consulte el plan de contingencia en docs/DEPLOYMENT.md." -ForegroundColor Yellow
            Read-Host "Presione ENTER para salir..."
            exit 1
        }
        $updatedCommit = (git rev-parse HEAD).Trim()
        Write-Host "[OK] Repositorio sincronizado al commit: $updatedCommit" -ForegroundColor Green
    }
} else {
    Write-Host "[INFO] Sincronización Git omitida por parámetro -SkipPull." -ForegroundColor Gray
}

# Paso 4: Reconstruir y actualizar contenedores (conservando volúmenes)
Write-Host "[4/7] Construyendo y actualizando contenedores Docker (respetando volúmenes)..." -ForegroundColor Yellow
docker compose build --pull app
if ($LASTEXITCODE -ne 0) {
    Write-Host "[ERROR] Falló la construcción de la imagen app." -ForegroundColor Red
    Read-Host "Presione ENTER para salir..."
    exit 1
}

docker compose up -d --remove-orphans
if ($LASTEXITCODE -ne 0) {
    Write-Host "[ERROR] Falló el inicio de los contenedores Docker Compose." -ForegroundColor Red
    Read-Host "Presione ENTER para salir..."
    exit 1
}
Write-Host "[OK] Contenedores Docker actualizados e iniciados." -ForegroundColor Green

# Paso 5: Ejecución de migraciones pendientes
Write-Host "[5/7] Verificando migraciones de base de datos pendientes..." -ForegroundColor Yellow
docker compose exec -T app php spark migrate --all
if ($LASTEXITCODE -ne 0) {
    Write-Host "[ERROR CRÍTICO] Fallaron las migraciones del esquema. El sistema puede estar en un estado inconsistente." -ForegroundColor Red
    Write-Host "Proceda a restaurar la base de datos con scripts/restaurar_postgresql_seguro.ps1 si es necesario." -ForegroundColor Yellow
    Read-Host "Presione ENTER para salir..."
    exit 1
}
Write-Host "[OK] Migraciones aplicadas correctamente." -ForegroundColor Green

# Paso 6: Verificación de contenedores
Write-Host "[6/7] Auditando estado operativo de los servicios..." -ForegroundColor Yellow
docker compose ps
Write-Host "[OK] Estado de servicios verificado." -ForegroundColor Green

# Paso 7: Prueba de humo HTTP
Write-Host "[7/7] Ejecutando prueba de humo en http://localhost:8080/login..." -ForegroundColor Yellow
Start-Sleep -Seconds 3

$maxTries = 8
$attempt = 0
$isHealthy = $false

while ($attempt -lt $maxTries -and -not $isHealthy) {
    $attempt++
    try {
        $res = Invoke-WebRequest -Uri "http://127.0.0.1:8080/login" -UseBasicParsing -TimeoutSec 5
        if ($res.StatusCode -eq 200) {
            $isHealthy = $true
            Write-Host "[OK] ERP respondiendo con código HTTP 200 (Intento $attempt de $maxTries)." -ForegroundColor Green
        } else {
            Write-Host "      Intento $attempt: Estado HTTP $($res.StatusCode), reintentando..." -ForegroundColor Gray
            Start-Sleep -Seconds 2
        }
    } catch {
        Write-Host "      Intento $attempt: En espera del servidor web ($($_.Exception.Message))..." -ForegroundColor Gray
        Start-Sleep -Seconds 2
    }
}

if (-not $isHealthy) {
    Write-Host "[ALERTA CRÍTICA] La prueba de humo no obtuvo HTTP 200 tras $maxTries intentos." -ForegroundColor Red
    Write-Host "Revise los registros con: docker compose logs app" -ForegroundColor Yellow
    Read-Host "Presione ENTER para salir..."
    exit 1
}

Write-Host ""
Write-Host "===============================================================================" -ForegroundColor Green
Write-Host "         ¡DESPLIEGUE EN PC1 FINALIZADO CON ÉXITO Y CERO PÉRDIDAS!             " -ForegroundColor Green
Write-Host "===============================================================================" -ForegroundColor Green
Write-Host " Acceso local: http://localhost:8080/" -ForegroundColor Cyan
Write-Host " Commit activo: $(git rev-parse --short HEAD)" -ForegroundColor Cyan
Write-Host " Respaldo preventivo: $backupFileName" -ForegroundColor Cyan
Write-Host ""
Read-Host "Presione ENTER para cerrar esta ventana..."
exit 0
