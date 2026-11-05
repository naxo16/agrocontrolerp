@echo off
setlocal EnableExtensions
chcp 65001 >nul
title ERP Agricola 2.0 - Inicio de Servidor Central [PC 1]
color 0A

echo ===============================================================================
echo        ERP AGRÍCOLA COSECHA ^& GESTIÓN - SERVIDOR CENTRAL [PC 1]
echo               Sistema de Cosecha, Cuadrillas y Liquidaciones
echo ===============================================================================
echo.

cd /d "%~dp0.."

REM 1. Comprobar si Docker esta instalado
where docker >nul 2>&1
if errorlevel 1 (
    color 0C
    echo [ERROR CRITICO] Docker no esta instalado en este equipo.
    echo Por favor instale Docker Desktop para Windows y vuelva a ejecutar este asistente.
    echo.
    pause
    exit /b 1
)

REM 2. Comprobar si Docker Engine esta ejecutandose
echo [1/4] Verificando estado del motor Docker...
docker info >nul 2>&1
if not errorlevel 1 (
    echo   [OK] Motor Docker en ejecucion.
    goto DOCKER_LISTO
)

echo [AVISO] Docker Desktop no esta iniciado. Intentando arrancarlo automaticamente...
if exist "%ProgramFiles%\Docker\Docker\Docker Desktop.exe" (
    start "" "%ProgramFiles%\Docker\Docker\Docker Desktop.exe"
) else if exist "%LocalAppData%\Programs\Docker\Docker\Docker Desktop.exe" (
    start "" "%LocalAppData%\Programs\Docker\Docker\Docker Desktop.exe"
)
echo Esperando a que el motor de Docker este completamente listo...

:WAIT_DOCKER
timeout /t 5 /nobreak >nul
docker info >nul 2>&1
if errorlevel 1 (
    echo   ...esperando a Docker Desktop...
    goto WAIT_DOCKER
)
echo   [OK] Docker Desktop esta en linea.

:DOCKER_LISTO

REM 3. Levantar los tres contenedores con Docker Compose
echo.
echo [2/4] Levantando contenedores [App PHP 8.4, Nginx Alpine, PostgreSQL 16]...
docker compose up -d
if errorlevel 1 (
    color 0C
    echo [ERROR] No fue posible levantar los contenedores con docker compose up -d.
    pause
    exit /b 1
)

REM 4. Verificar dependencias, base de datos y migraciones
echo.
echo [3/4] Verificando dependencias, migraciones y credenciales del sistema...
timeout /t 3 /nobreak >nul

docker compose exec -T app composer install --no-interaction --prefer-dist --optimize-autoloader
docker compose exec -T app php spark migrate --no-header
docker compose exec -T app php spark auth:bootstrap --no-header

REM 5. Obtener la IP local de este equipo [PC 1]
for /f "tokens=*" %%a in ('powershell -NoProfile -Command "(Get-NetIPAddress -AddressFamily IPv4 | Where-Object { $_.InterfaceAlias -notmatch 'vEthernet|Loopback|WSL' -and $_.IPAddress -notlike '169.254*' -and $_.IPAddress -notlike '127.*' } | Select-Object -First 1).IPAddress"') do set "LOCAL_IP=%%a"

if "%LOCAL_IP%"=="" set "LOCAL_IP=192.168.1.XXX"
echo %LOCAL_IP% > "%~dp0..\writable\server_ip.txt"

echo.
echo ===============================================================================
echo                      SISTEMA EN LINEA Y OPERATIVO!
echo ===============================================================================
echo.
echo   Acceso en ESTE COMPUTADOR [PC 1 - Servidor y Estacion]:
echo      http://localhost:8080/
echo.
echo   Acceso desde el SEGUNDO COMPUTADOR [PC 2 - Solo Navegador]:
echo      http://%LOCAL_IP%:8080/
echo.
echo   Cuentas Disponibles:
echo      - Administrador Tecnico:    admin  / admin@ejemplo.com
echo      - Supervisor (Julio):       julio  / julio@ejemplo.com
echo      - Supervisora (Lucia):      lucia  / lucia@ejemplo.com
echo.
echo ===============================================================================
echo Abriendo el navegador en este equipo...
start http://localhost:8080/

echo.
echo Mantenga esta ventana abierta si desea monitorear o presione cualquier tecla para finalizar.
pause
