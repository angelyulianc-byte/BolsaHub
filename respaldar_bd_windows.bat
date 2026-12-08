@echo off
chcp 65001 >nul
cd /d "%~dp0"
set "PGBIN=C:\Program Files\PostgreSQL\18\bin"
if not exist "respaldos" mkdir respaldos
set "F=%date:~-4%%date:~3,2%%date:~0,2%_%time:~0,2%%time:~3,2%"
set "F=%F: =0%"
echo  Se pedira la contrasena del usuario postgres.
"%PGBIN%\pg_dump.exe" -h 127.0.0.1 -U postgres -Fc -f "respaldos\bolsahub_%F%.dump" bolsahub
if errorlevel 1 ( echo [ERROR] No se pudo respaldar. ) else ( echo Respaldo guardado en la carpeta respaldos. )
pause
