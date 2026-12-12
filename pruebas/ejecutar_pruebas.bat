@echo off
rem Ejecuta las pruebas funcionales de FinTrack (Apache y MySQL deben estar iniciados)
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0prueba_funcional.ps1"
pause
