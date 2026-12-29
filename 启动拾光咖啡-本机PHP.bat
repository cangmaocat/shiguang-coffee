@echo off
chcp 65001 >nul
title 拾光咖啡 SHIGUANG COFFEE（本机 PHP + SQLite 演示）
cd /d "%~dp0"

set "PHP=C:\php83\php.exe"
set "PORT=8001"
set "URL=http://127.0.0.1:%PORT%"

if not exist "%PHP%" (
  echo [错误] 未找到 PHP：%PHP%
  echo 请先把它改成你电脑上 php.exe 的实际路径。
  pause
  exit /b 1
)

rem 使用项目内 SQLite 数据库，不需要 MySQL 账号密码
set "DB_CONNECTION=sqlite"
set "DB_DATABASE=%~dp0database\database.sqlite"
set "DB_FOREIGN_KEYS=true"

if not exist "%DB_DATABASE%" (
  type nul > "%DB_DATABASE%"
  "%PHP%" artisan migrate --seed --force
)

powershell -NoProfile -Command "try { $r = Invoke-WebRequest -Uri '%URL%' -UseBasicParsing -TimeoutSec 2; exit 0 } catch { exit 1 }"
if not errorlevel 1 (
  echo 服务已在运行，正在打开浏览器...
  start "" "%URL%"
  exit /b 0
)

echo 正在启动 拾光咖啡 ...
echo 浏览器将自动打开 %URL%
echo 演示账号：13800138000    密码：coffee888
echo 提示：请保持这个窗口不要关闭；关闭后网页服务会停止。
echo.
start "" powershell -NoProfile -WindowStyle Hidden -Command "Start-Sleep -Seconds 2; Start-Process '%URL%'"
"%PHP%" artisan serve --host=127.0.0.1 --port=%PORT%
echo.
echo 拾光咖啡服务已停止。
pause
