@echo off
title Price Updater - SokoShamba
echo ========================================
echo SokoShamba Price Updater
echo ========================================
echo Starting price update at %date% %time%
echo.

cd /d C:\xampp\htdocs\crop_price_system

echo Checking PHP installation...
C:\xampp\php\php.exe -v > nul 2>&1
if errorlevel 1 (
    echo ERROR: PHP not found at C:\xampp\php\php.exe
    pause
    exit /b 1
)

echo Running price update script...
C:\xampp\php\php.exe update_daily_prices.php

if errorlevel 1 (
    echo ERROR: Price update failed!
    echo [FAILED] Price update failed at %date% %time% >> logs\price_update.log
) else (
    echo SUCCESS: Price update completed!
    echo [SUCCESS] Price update completed at %date% %time% >> logs\price_update.log
)

echo.
echo ========================================
echo Log saved to logs\price_update.log
echo ========================================
echo.
pause