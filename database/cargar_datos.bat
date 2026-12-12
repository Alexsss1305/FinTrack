@echo off
rem =====================================================================
rem FinTrack - Carga de la base de datos con el MySQL de XAMPP
rem Uso: doble clic sobre este archivo (MySQL debe estar iniciado en XAMPP)
rem =====================================================================
chcp 65001 >nul
setlocal

set "MYSQL=C:\xampp\mysql\bin\mysql.exe"
set "DIR=%~dp0"

if not exist "%MYSQL%" (
    echo No se encontro MySQL en %MYSQL%
    echo Edita la variable MYSQL de este archivo con la ruta de tu XAMPP.
    pause
    exit /b 1
)

echo.
echo  FinTrack - Base de datos
echo  ------------------------
echo  1. Cargar solo los datos de prueba (usuarios demo, ana y carlos)
echo  2. Reinstalar TODO: borra la base fintrack, la crea de nuevo y carga los datos de prueba
echo  3. Salir
echo.
choice /c 123 /n /m "Elige una opcion [1-3]: "
if errorlevel 3 exit /b 0
if errorlevel 2 goto reinstalar
goto datos

:reinstalar
echo.
echo  ATENCION: se perderan todos los datos actuales de la base fintrack.
choice /c SN /n /m "Continuar? [S/N]: "
if errorlevel 2 exit /b 0
echo Creando la base de datos...
"%MYSQL%" -u root --default-character-set=utf8mb4 < "%DIR%fintrack.sql"
if errorlevel 1 goto error

:datos
echo Cargando datos de prueba...
"%MYSQL%" -u root --default-character-set=utf8mb4 --table < "%DIR%datos_prueba.sql"
if errorlevel 1 goto error

echo.
echo  Listo. Abre http://localhost/FinTrack/ e inicia sesion con:
echo    demo / Demo1234   (usuario con datos)
echo    admin / adminX1473 (administrador)
echo.
pause
exit /b 0

:error
echo.
echo  Ocurrio un error. Revisa que MySQL este iniciado en el panel de XAMPP.
echo  Si tu usuario root tiene contrasena, agrega -p despues de -u root en este archivo.
pause
exit /b 1
