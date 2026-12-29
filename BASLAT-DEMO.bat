@echo off
chcp 65001 >nul
setlocal
cd /d "%~dp0"
if exist "Tarayici-Demo\Tarayıcı Önizleme.html" (
  start "" "%~dp0Tarayici-Demo\Tarayıcı Önizleme.html"
  echo HealthAI tarayici demosu acildi.
  echo PHP / kurulum gerekmez.
) else (
  echo Demo dosyasi bulunamadi: Tarayici-Demo\Tarayıcı Önizleme.html
  pause
)
