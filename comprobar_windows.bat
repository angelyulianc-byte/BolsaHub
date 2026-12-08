@echo off
chcp 65001 >nul
cd /d "%~dp0"
set "PHP=C:\php85\php.exe"
if not exist "%PHP%" set "PHP=php"
"%PHP%" scripts\comprobar.php
pause
