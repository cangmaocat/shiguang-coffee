# 把「拾光咖啡」放到公网：Render 免费部署指南

> 目标：拿到一个老师随时能打开的网址，例如 `https://shiguang-coffee.onrender.com`

本项目已经配好 `Dockerfile`、`docker/entrypoint.sh`、`render.yaml`，你**不用改任何代码**。

---

## 第 1 步：把代码放到 GitHub（约 3 分钟）

1. 打开 <https://github.com> ，没有账号就点 Sign up 注册（邮箱验证即可，免费）。
2. 登录后打开 <https://github.com/new> 新建仓库：
   - Repository name：`shiguang-coffee`
   - 选择 **Public**
   - **不要**勾选 Add a README / .gitignore / license
   - 点 Create repository
3. 复制页面上给出的仓库地址（形如 `https://github.com/你的用户名/shiguang-coffee.git`）。
4. 回到本项目文件夹，**双击 `1-推送到GitHub.bat`**，把地址粘贴进去回车。
   弹出 GitHub 登录窗口就正常登录，看到 `[成功]` 就好了。

> 仓库里不会包含 `vendor/` 和 `.env`，镜像构建时会自动装依赖，这是刻意为之。

## 第 2 步：在 Render 一键部署（约 5 分钟）

1. 打开 <https://render.com> ，点 **Get Started**，选 **GitHub** 登录（最省事，不需要信用卡）。
2. 授权 Render 读取你的仓库（可以只授权这一个仓库）。
3. 右上角 **New +** → **Blueprint** → 选择 `shiguang-coffee` 仓库 → **Apply**。
   仓库里的 `render.yaml` 会自动建好服务、配好环境变量。
4. 等 3～6 分钟构建。日志出现 `>>> 拾光咖啡已就绪` 就成功了。
5. 顶部会显示你的网址：`https://shiguang-coffee.onrender.com`（名字重复时会带随机后缀）。

## 第 3 步：交给老师的信息这样写

| 项 | 填写内容 |
| --- | --- |
| 前端地址 | `https://你的域名.onrender.com` |
| 前端测试账号 | 手机号 `13800138000` / 密码 `coffee888` |
| 后端地址 | `https://你的域名.onrender.com/api` |
| 后端测试账号 | 同上（前端与后端是同一套 Laravel 应用，接口都在 `/api` 下） |
| 验证码 | `123456`（演示模式固定） |

常用接口示例：`/api/home`、`/api/menu`、`/api/cart`、`/api/orders`（需先登录）。

---

## 需要注意的三件事

1. **免费实例会休眠**：15 分钟没人访问就会睡，下次打开要等 30～60 秒才醒。答辩前先自己点开一次“唤醒”。
2. **数据会重置**：免费套餐没有持久磁盘，实例重启后数据库回到初始演示数据（14 款商品、演示用户、购物车、优惠券、历史订单都在），你演示时新下的订单会消失。
3. **国内访问速度**：Render 新加坡节点，一般能打开，偶尔偏慢；如果老师那边打不开，再换腾讯云/阿里云学生机（约 10 元/月），部署方式我可以再帮你换。

## 想改演示数据 / 加接口怎么办

改完代码在项目文件夹执行：

```powershell
git add -A
git commit -m "更新说明"
git push
```

Render 会自动重新部署（`autoDeploy: true`）。
