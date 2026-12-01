@echo off
chcp 65001 >nul
REM T3-AL - Nhap lai SQL Mam Mart vao Laragon DUNG ma hoa UTF-8 (tranh loi chu bi vo font).
REM CANH BAO: xoa va tao lai database mammart_db (mat du lieu dang co trong database nay).
REM Chay: bam dup chuot, hoac mo cmd.exe tai thu muc goc site va go Docs\T3-AL\nhap_sql_laragon.bat
setlocal
set "MYSQL="
for /d %%i in (C:\laragon\bin\mysql\*) do if exist "%%i\bin\mysql.exe" set "MYSQL=%%i\bin\mysql.exe"
if "%MYSQL%"=="" (echo Khong tim thay mysql.exe trong C:\laragon\bin\mysql. Sua duong dan trong file nay. & pause & exit /b 1)
set "SQLFILE=%~dp0..\..\SQL\mammart_T2_510_products.sql"
if not exist "%SQLFILE%" (echo Khong thay %SQLFILE% & pause & exit /b 1)
echo Se XOA va nhap lai database mammart_db. Nhan Ctrl+C de huy, phim bat ky de tiep tuc.
pause >nul
"%MYSQL%" -uroot --default-character-set=utf8mb4 -e "DROP DATABASE IF EXISTS mammart_db; CREATE DATABASE mammart_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
"%MYSQL%" -uroot --default-character-set=utf8mb4 mammart_db < "%SQLFILE%"
if errorlevel 1 (echo NHAP LOI & pause & exit /b 1)
echo Xong. Tiep theo (Laragon > Terminal, tai thu muc goc site):
echo   php Docs\T2-AL\setup_t2al.php
echo   php Docs\T3-AL\kiem_tra_may.php
pause
