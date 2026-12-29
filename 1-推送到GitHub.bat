@echo off
chcp 65001 >nul
title 推送到 GitHub
cd /d "%~dp0"

echo ============================================
echo  把"拾光咖啡"代码推送到你自己的 GitHub 仓库
echo ============================================
echo.
echo 先在 https://github.com/new 新建一个仓库，
echo 仓库名建议 shiguang-coffee，类型选 Public，
echo 不要勾选 Add a README / .gitignore / license。
echo 建好后复制仓库地址（以 .git 结尾）。
echo.

set /p URL=请粘贴仓库地址后按回车：

if "%URL%"=="" (
  echo 没有输入地址，已退出。
  pause
  exit /b 1
)

git remote remove origin >nul 2>nul
git remote add origin "%URL%"
echo.
echo 正在推送，若弹出登录窗口请登录你的 GitHub 账号……
git push -u origin main

if errorlevel 1 (
  echo.
  echo [失败] 推送没有成功。常见原因：仓库地址写错、没登录 GitHub、网络不稳。
  echo 可以把上面的报错截图发给助手。
) else (
  echo.
  echo [成功] 代码已在 GitHub 上，接着去 Render 一键部署。
)
pause
