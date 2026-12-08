@echo off
chcp 65001 >nul
title BolsaHub - Instalacion
cd /d "%~dp0"
set "PHP=C:\php85\php.exe"
if not exist "%PHP%" set "PHP=php"
echo.
echo  Se usara PHP: %PHP%
"%PHP%" -v >nul 2>&1
if errorlevel 1 (
  echo  [ERROR] No se encontro PHP. Instala PHP en C:\php85 o agregalo al PATH.
  pause
  exit /b 1
)
"%PHP%" scripts\instalar.php
if errorlevel 1 (
  echo  La instalacion no termino. Lee el mensaje de arriba.
)
pause
