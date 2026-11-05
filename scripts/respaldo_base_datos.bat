@echo off
setlocal EnableExtensions
chcp 65001 >nul
title Respaldo de Base de Datos - ERP Agricola
color 0A

cd /d "%~dp0.."

set "UNATTENDED_FLAG="
if "%1"=="/auto" set "UNATTENDED_FLAG=-Unattended"
if "%1"=="--auto" set "UNATTENDED_FLAG=-Unattended"

where pwsh >nul 2>&1
if %errorlevel% equ 0 (
    pwsh -NoProfile -ExecutionPolicy Bypass -File "%~dp0backup_postgresql_seguro.ps1" %UNATTENDED_FLAG%
) else (
    powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0backup_postgresql_seguro.ps1" %UNATTENDED_FLAG%
)

if %errorlevel% neq 0 (
    color 0C
    echo.
    echo [ERROR] No fue posible completar el respaldo de base de datos.
    if "%UNATTENDED_FLAG%"=="" pause
    exit /b 1
)

exit /b 0
