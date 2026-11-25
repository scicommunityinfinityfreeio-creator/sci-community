@echo off
title SCI Community - setup on XAMPP
cd /d "%~dp0"
if not exist "%~dp0setup-helper.ps1" (
    echo setup-helper.ps1 is missing. Extract the whole zip first, then run this file again.
    pause
    exit /b 1
)
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0setup-helper.ps1"
echo.
pause
