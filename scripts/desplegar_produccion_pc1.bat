@echo off
setlocal EnableExtensions
chcp 65001 >nul
title Despliegue Produccion PC1 - ERP Agricola
color 0B

echo ===============================================================================
echo        ERP AGRÍCOLA COSECHA ^& GESTIÓN - DESPLIEGUE CONTROLADO EN PC1
echo ===============================================================================
echo.

cd /d "%~dp0.."

where pwsh >nul 2>&1
if %errorlevel% equ 0 (
    pwsh -NoProfile -ExecutionPolicy Bypass -File "%~dp0desplegar_produccion_pc1.ps1"
) else (
    powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0desplegar_produccion_pc1.ps1"
)

if %errorlevel% neq 0 (
    color 0C
    echo.
    echo [ERROR] El despliegue no pudo completarse con exito.
    pause
    exit /b 1
)

exit /b 0
