@echo off
chcp 65001 >nul
title 拾光咖啡 SHIGUANG COFFEE
cd /d "%~dp0"

set "PHP=D:\VPN\laragon\bin\php\php-8.3.38-Win32-vs16-x64\php.exe"
set "MYSQLD=D:\VPN\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqld.exe"
set "MYINI=D:\VPN\laragon\bin\mysql\mysql-8.4.3-winx64\my.ini"
set "MYSQL=D:\VPN\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe"
set "PORT=8001"
set "URL=http://127.0.0.1:%PORT%"

if not exist "%PHP%" (
  where php >nul 2>nul
  if errorlevel 1 (
    echo.
    echo [错误] 未找到 PHP。请确认已安装 Laragon，或修改本文件中的 PHP 路径。
    pause
    exit /b 1
  )
  set "PHP=php"
)
if not exist "vendor\autoload.php" (
  echo.
  echo [错误] 缺少 vendor 目录，请先在项目目录执行 composer install。
  pause
  exit /b 1
)
if not exist ".env" (
  copy /Y ".env.example" ".env" >nul
  "%PHP%" artisan key:generate --force
)

rem ---------- 1. 确保 MySQL 正在运行 ----------
powershell -NoProfile -Command "try { $c = New-Object Net.Sockets.TcpClient; $c.Connect('127.0.0.1', 3306); $c.Close(); exit 0 } catch { exit 1 }"
if errorlevel 1 (
  if not exist "%MYSQLD%" (
    echo.
    echo 未找到 MySQL 服务。请先启动 Laragon 中的 MySQL，或修改本文件里的 MYSQLD / MYINI 路径。
    pause
    exit /b 1
  )
  echo 正在启动本机 MySQL 数据库服务...
  start "拾光咖啡 MySQL" /min "%MYSQLD%" --defaults-file="%MYINI%" --console
  for /L %%i in (1,1,30) do (
    powershell -NoProfile -Command "try { $c = New-Object Net.Sockets.TcpClient; $c.Connect('127.0.0.1', 3306); $c.Close(); exit 0 } catch { exit 1 }" >nul 2>nul
    if not errorlevel 1 goto :mysql_ok
    ping -n 2 127.0.0.1 >nul
  )
  echo.
  echo MySQL 启动超时。请手动打开 Laragon 并点击 Start All，再重新双击本文件。
  pause
  exit /b 1
)
:mysql_ok

rem ---------- 2. 数据库不存在则自动创建 ----------
if exist "%MYSQL%" (
  "%MYSQL%" -h127.0.0.1 -P3306 -uroot -e "CREATE DATABASE IF NOT EXISTS shiguang_coffee CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" >nul 2>nul
)

rem ---------- 3. 表结构迁移；首次运行自动写入模拟测试数据 ----------
echo 正在检查数据库表结构与演示数据...
"%PHP%" artisan migrate --force
"%PHP%" tools\seed_if_empty.php

rem ---------- 4. 若服务已在运行则直接打开浏览器 ----------
powershell -NoProfile -Command "try { $r = Invoke-WebRequest -Uri '%URL%' -UseBasicParsing -TimeoutSec 2; if ($r.StatusCode -eq 200) { exit 0 } else { exit 1 } } catch { exit 1 }"
if not errorlevel 1 (
  echo 拾光咖啡已经在运行，正在打开浏览器...
  start "" "%URL%"
  exit /b 0
)

echo 正在启动拾光咖啡 SHIGUANG COFFEE ...
echo 浏览器将自动打开 %URL%
echo 演示账号：13800138000    密码：coffee888
echo 数据表：MySQL 的 shiguang_coffee 库
echo.
echo 提示：请保持这个黑色窗口不要关闭；关闭后网页服务会停止。
start "" powershell -NoProfile -WindowStyle Hidden -Command "Start-Sleep -Seconds 2; Start-Process '%URL%'"
"%PHP%" artisan serve --host=127.0.0.1 --port=%PORT%
echo.
echo 拾光咖啡服务已停止。
pause
