@echo off
setlocal EnableExtensions
chcp 65001 >nul
title Crear Acceso Directo de Escritorio - PC 1 [Servidor]
color 0E

echo ===============================================================================
echo        ERP AGRÍCOLA COSECHA ^& GESTIÓN - ACCESO DIRECTO PC 1
echo                  Creando icono en el Escritorio local
echo ===============================================================================
echo.

set "TARGET_URL=http://localhost:8080/"
set "SHORTCUT_PATH=%USERPROFILE%\Desktop\ERP Agricola (Servidor).url"

(
echo [InternetShortcut]
echo URL=%TARGET_URL%
echo IconIndex=0
) > "%SHORTCUT_PATH%"

echo [OK] Acceso directo creado exitosamente en el Escritorio:
echo      "%SHORTCUT_PATH%"
echo      Destino: %TARGET_URL%
echo.
pause
