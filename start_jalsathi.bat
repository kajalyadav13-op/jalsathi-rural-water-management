@echo off
title JalSathi Local Server Launcher
echo Starting JalSathi (MySQL + Apache on port 8080)...

tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL | find /I /N "mysqld.exe">NUL
if "%ERRORLEVEL%"=="1" (
    start "" /B "C:\xampp\mysql\bin\mysqld.exe" --defaults-file="C:\xampp\mysql\bin\my.ini" --standalone
)

tasklist /FI "IMAGENAME eq httpd.exe" 2>NUL | find /I /N "httpd.exe">NUL
if "%ERRORLEVEL%"=="1" (
    start "" /B "C:\xampp\apache\bin\httpd.exe"
)

timeout /t 3 /nobreak >NUL
start "" "http://localhost:8080/JalSathi/index.php"
echo JalSathi is running at http://localhost:8080/JalSathi/index.php
