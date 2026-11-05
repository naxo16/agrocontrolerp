@echo off
setlocal EnableExtensions
chcp 65001 >nul
title Programar Respaldo Automatico Diario - ERP Agricola
color 0A

echo ===============================================================================
echo   ERP AGRÍCOLA COSECHA ^& GESTIÓN - TAREA AUTOMATICA DE RESPALDO [20:00 HRS]
echo ===============================================================================
echo.

set "TASK_NAME=AgricolaERP_Respaldo_Diario"
set "BAT_PATH=%~dp0respaldo_base_datos.bat"

echo Registrando tarea programada en Windows Task Scheduler:
echo   Nombre de Tarea: %TASK_NAME%
echo   Hora de Ejecucion: 20:00 hrs [Diario]
echo   Script a ejecutar: %BAT_PATH% /auto
echo.

REM Crear tarea diaria a las 20:00
schtasks /create /tn "%TASK_NAME%" /tr ""%BAT_PATH%" /auto" /sc daily /st 20:00 /f

if not errorlevel 1 (
    echo.
    echo [OK] Tarea programada creada exitosamente.
    echo El sistema generara automaticamente un respaldo completo .sql
    echo de PostgreSQL en la carpeta 'backups' todos los dias a las 20:00 hrs.
) else (
    echo.
    echo [AVISO] Se requieren permisos de Administrador para registrar tareas programadas.
    echo Por favor haga clic derecho sobre este archivo y elija 'Ejecutar como Administrador'.
)

echo.
pause
