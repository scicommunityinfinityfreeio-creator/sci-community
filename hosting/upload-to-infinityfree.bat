@echo off
rem Double-click to upload SCI Community to InfinityFree (asks for the hosting password once).
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0upload-to-infinityfree.ps1"
echo.
pause
