@echo off
setlocal EnableExtensions
chcp 65001 >nul
title Crear Acceso Directo de Escritorio - PC 2 [Cliente Oficina]
color 0E

echo ===============================================================================
echo        ERP AGRÍCOLA COSECHA ^& GESTIÓN - ACCESO DIRECTO PC 2
echo       Conectar este equipo cliente al Servidor Central [PC 1]
echo ===============================================================================
echo.
echo NOTA: En este PC 2 NO se requiere instalar Docker, PHP ni base de datos.
echo       Solo se necesita conexion a la misma red local [Wi-Fi o cable] que el PC 1.
echo.

set "IP_PC1=%~1"
if "%IP_PC1%"=="" (
    set /p "IP_PC1=Ingrese la direccion IP del PC 1 (ejemplo 192.168.1.150): "
)

if "%IP_PC1%"=="" (
    echo [ERROR] Debe indicar una direccion IP valida.
    pause
    exit /b 1
)

set "TARGET_URL=http://%IP_PC1%:8080/"
set "SHORTCUT_PATH=%USERPROFILE%\Desktop\ERP Agricola.url"

(
echo [InternetShortcut]
echo URL=%TARGET_URL%
echo IconIndex=0
) > "%SHORTCUT_PATH%"

echo.
echo [OK] Acceso directo creado exitosamente en el Escritorio del PC 2:
echo      "%SHORTCUT_PATH%"
echo      Destino: %TARGET_URL%
echo.
echo Al hacer doble clic en el acceso directo se abrira el ERP en su navegador predeterminado.
echo.
pause
