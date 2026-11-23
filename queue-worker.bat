@echo off
title Laravel WhatsApp Queue Worker
cd /d "C:\laragon\www\wa-dashboard"

:loop
echo [%date% %time%] Menjalankan Laravel Queue Worker...
php artisan queue:work --sleep=3 --tries=1
echo [%date% %time%] Worker berhenti, memulai ulang dalam 3 detik...
timeout /t 3 /nobreak >nul
goto loop