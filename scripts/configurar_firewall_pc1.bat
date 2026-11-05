@echo off
setlocal EnableExtensions
chcp 65001 >nul
title Configurar Regla de Firewall para Acceso Multi-PC [PC 1]
color 0B

echo ===============================================================================
echo        ERP AGRÍCOLA COSECHA ^& GESTIÓN - CONFIGURACION DE FIREWALL
echo          Habilitar Acceso Web Puerto 8080 en Red Local [LAN] para PC 2
echo ===============================================================================
echo.

REM Verificar permisos de Administrador
net session >nul 2>&1
if errorlevel 1 (
    echo [SOLICITUD] Se requieren permisos de Administrador para configurar el Firewall.
    echo Reejecutando como Administrador...
    powershell -NoProfile -Command "Start-Process cmd -ArgumentList '/c "%~f0"' -Verb RunAs"
    exit /b
)

echo [1/2] Creando regla de entrada en el Firewall de Windows...
powershell -NoProfile -Command "Remove-NetFirewallRule -DisplayName 'ERP Agricola Web (Puerto 8080)' -ErrorAction SilentlyContinue; New-NetFirewallRule -DisplayName 'ERP Agricola Web (Puerto 8080)' -Direction Inbound -LocalPort 8080 -Protocol TCP -Action Allow -Profile Private,Domain -Description 'Permite a equipos de la oficina acceder al ERP Agricola en el puerto 8080'"

if not errorlevel 1 (
    echo [OK] Regla de Firewall creada exitosamente.
) else (
    echo [AVISO] Revise si la regla ya existia o si su antivirus gestiona el firewall.
)

echo.
echo [2/2] Determinando la direccion IP local de este equipo...
powershell -NoProfile -Command "$ip = (Get-NetIPAddress -AddressFamily IPv4 | Where-Object { $_.InterfaceAlias -notmatch 'vEthernet|Loopback|WSL' -and $_.IPAddress -notlike '169.254*' -and $_.IPAddress -notlike '127.*' } | Select-Object -First 1).IPAddress; Write-Host 'Direccion IP para configurar en PC 2: ' -NoNewline -ForegroundColor Yellow; Write-Host $ip -ForegroundColor Green; Write-Host 'Enlace para el navegador de PC 2:     ' -NoNewline -ForegroundColor Yellow; Write-Host ('http://' + $ip + ':8080/') -ForegroundColor Cyan"

echo.
echo ===============================================================================
echo Configuracion completada. Ya puede acceder desde el PC 2.
echo ===============================================================================
pause
