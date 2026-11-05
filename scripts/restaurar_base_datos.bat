@echo off
setlocal EnableExtensions
chcp 65001 >nul
title Restauracion de Base de Datos - ERP Agricola
color 0C

cd /d "%~dp0.."

where pwsh >nul 2>&1
if %errorlevel% equ 0 (
    pwsh -NoProfile -ExecutionPolicy Bypass -File "%~dp0restaurar_postgresql_seguro.ps1"
) else (
    powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0restaurar_postgresql_seguro.ps1"
)

if %errorlevel% neq 0 (
    echo.
    echo [ERROR] No fue posible restaurar la base de datos.
    pause
    exit /b 1
)

pause
exit /b 0
