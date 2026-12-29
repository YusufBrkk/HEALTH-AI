@echo off
chcp 65001 >nul
title HealthAI - Yerel Sunucu
cd /d "%~dp0"

echo.
echo   =====================================================
echo      HealthAI - Yapay Zeka Destekli Saglik Asistani
echo   =====================================================
echo.

set "PHP_EXE="
if exist "%~dp0php\php.exe" set "PHP_EXE=%~dp0php\php.exe"
if not defined PHP_EXE (
    where php >nul 2>nul
    if not errorlevel 1 set "PHP_EXE=php"
)
if not defined PHP_EXE (
    echo   [HATA] PHP bulunamadi.
    echo   Paket icinde php\php.exe olmali veya sistemde PHP 8+ kurulu olmalidir.
    echo   Alternatif: Tarayici-Demo\Tarayıcı Önizleme.html dosyasina cift tiklayin - PHP gerektirmez.
    echo.
    pause
    exit /b 1
)

echo   PHP surumu:
"%PHP_EXE%" -v | findstr /B "PHP "

set PORT=8765
:port_check
netstat -ano | findstr /C:"127.0.0.1:%PORT%" | findstr /C:"LISTENING" >nul 2>nul
if errorlevel 1 goto port_free
set /A PORT+=1
if %PORT% GTR 8770 goto port_full
goto port_check

:port_full
echo   [HATA] 8765-8770 araligindaki portlar dolu.
pause
exit /b 1

:port_free
set URL=http://127.0.0.1:%PORT%
echo   Sunucu baslatiliyor: %URL%
echo   Tarayici 2 saniye icinde acilacak.
echo   Eger acilmazsa bu adresi tarayiciya yazin: %URL%
echo   Durdurmak icin bu pencereyi kapatin.
echo.
start "" powershell -NoProfile -WindowStyle Hidden -Command "Start-Sleep 2; Start-Process '%URL%'"
"%PHP_EXE%" -S 127.0.0.1:%PORT% -t public
if errorlevel 1 (
  echo.
  echo   [HATA] PHP sunucusu baslatilamadi.
  echo   Alternatif: Tarayici-Demo\Tarayıcı Önizleme.html dosyasina cift tiklayin - PHP gerektirmez.
  pause
)

