@echo off
chcp 65001 >nul
title 拾光咖啡 SHIGUANG COFFEE
cd /d "%~dp0"

set "PORT=8001"
set "URL=http://127.0.0.1:%PORT%"
set "APP_DIR=%~dp0"
set "DB_FILE=%APP_DIR%database\database.sqlite"
set "PHP=%APP_DIR%.runtime\php83\php.exe"

rem ---------- 1. 优先使用随项目提供的便携 PHP 8.3；也兼容本机已装的新版本 ----------
if not exist "%PHP%" if exist "C:\php83\php.exe" set "PHP=C:\php83\php.exe"
if not exist "%PHP%" (
  for /f "delims=" %%I in ('where php 2^>nul') do if not defined PHP set "PHP=%%I"
)
if not exist "%PHP%" (
  echo.
  echo [错误] 未找到可用的 PHP 8.2+。
  echo 请确认项目内的 .runtime\php83\php.exe 存在，或安装 PHP 8.2+ 并加入 PATH。
  echo 也可参考 README.md 手动启动。
  pause
  exit /b 1
)
"%PHP%" -r "exit(PHP_VERSION_ID >= 80200 ? 0 : 1);" >nul 2>nul
if errorlevel 1 (
  echo.
  echo [错误] 检测到的 PHP 版本低于 8.2，而本项目使用 Laravel 12。
  echo 当前使用的 PHP：%PHP%
  echo 请删除旧的 PHP 环境变量，或直接使用项目内 .runtime\php83\php.exe。
  pause
  exit /b 1
)
if not exist "vendor\autoload.php" (
  echo.
  echo [错误] 缺少 vendor 依赖目录。请先执行 composer install。
  pause
  exit /b 1
)

rem ---------- 2. 首次运行自动准备配置、SQLite 文件与演示数据 ----------
if not exist ".env" (
  copy /Y ".env.example" ".env" >nul
  "%PHP%" artisan key:generate --force >nul
)
if not exist "%DB_FILE%" type nul > "%DB_FILE%"
set "DB_CONNECTION=sqlite"
set "DB_DATABASE=%DB_FILE%"
set "DB_FOREIGN_KEYS=true"

echo 正在检查数据表并准备演示数据（SQLite，无需 MySQL）...
"%PHP%" artisan migrate --force --no-interaction
if errorlevel 1 (
  echo [错误] 数据库迁移失败，请查看上面的报错信息。
  pause
  exit /b 1
)
"%PHP%" tools\seed_if_empty.php
if errorlevel 1 (
  echo [错误] 演示数据初始化失败，请查看上面的报错信息。
  pause
  exit /b 1
)

rem ---------- 3. 若服务已在运行则直接打开浏览器 ----------
powershell -NoProfile -Command "try { $r = Invoke-WebRequest -Uri '%URL%' -UseBasicParsing -TimeoutSec 2; if ($r.StatusCode -eq 200) { exit 0 } else { exit 1 } } catch { exit 1 }"
if not errorlevel 1 (
  echo 拾光咖啡已经在运行，正在打开浏览器...
  start "" "%URL%"
  exit /b 0
)

echo.
echo 拾光咖啡 SHIGUANG COFFEE 已准备就绪
echo 访问地址：%URL%
echo 演示账号：13800138000    密码：coffee888    验证码：123456
echo 数据库：项目内 SQLite（database\database.sqlite）
echo.
echo 提示：请保持这个黑色窗口不要关闭；关闭后网页服务会停止。
echo.
start "" powershell -NoProfile -WindowStyle Hidden -Command "Start-Sleep -Seconds 2; Start-Process '%URL%'"
rem 直接从 public 目录启动 PHP 内置服务器，不经过 Symfony 子进程，兼容含中文的 Windows 路径。
pushd "%APP_DIR%public"
"%PHP%" -S 127.0.0.1:%PORT% "..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"
set "SERVER_EXIT=%ERRORLEVEL%"
popd
echo.
echo 拾光咖啡服务已停止。
pause
exit /b %SERVER_EXIT%
