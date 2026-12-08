@echo off
chcp 65001 >nul
title BolsaHub - Servidor
cd /d "%~dp0"
set "PHP=C:\php85\php.exe"
if not exist "%PHP%" set "PHP=php"
if not exist "app\credenciales.local.php" (
  echo  Primero ejecuta instalar_windows.bat
  pause
  exit /b 1
)
echo.
echo  BolsaHub en marcha:  http://localhost:8000
echo  Desde el celular (misma red wifi): http://TU-IP-LOCAL:8000
echo  Para ver tu IP escribe ipconfig. Cierra esta ventana para apagar.
echo.
start "" http://localhost:8000
"%PHP%" -S 0.0.0.0:8000 -t public public\router.php
pause
