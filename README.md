# 拾光咖啡 SHIGUANG COFFEE · Laravel 全栈到店自提点单项目

> 一盎咖啡 · 一段拾光。从 Adobe XD 原型图出发，完成 **UI 评审 → 19 屏 1:1 还原 → 数据表设计 → Laravel 后端 → 前后端联调 → 自测与跨模型交叉验证 → 汇报交付** 的完整全栈项目。

![UI 设计稿 19 屏总览](docs/design/UI设计稿-19屏总览.png)

## 一、项目概览

| 项目 | 说明 |
| --- | --- |
| 项目名称 | 拾光咖啡 SHIGUANG COFFEE（到店自提点单） |
| 原型来源 | 个人 UI 原型图 `docs/design/拾光咖啡-UI原型.xd`（原始文件 `25计应8班-黄志勇.xd`） |
| 技术栈 | Laravel 12 · PHP 8.3（随项目附带便携运行时）· SQLite（零配置，可切换 MySQL）· 原生 Blade + HTML/CSS/JS（无前端构建依赖） |
| 还原页面 | 设计稿 **19 屏**（splash、登录、注册、首页 A/B/C、菜单、商品详情、商品大杯态、购物车、确认订单、支付成功、我的、我的订单、会员中心、搜索、规格弹层、收藏 toast、App Icon 品牌页） |
| 路由页面 | **22 条页面路由**（15 个业务路径 + `/home-a` `/home-b` `/home-c` `/product-large` `/spec-modal` `/favorite-toast` 等状态/叠加态直链） |
| 数据表 | **22 张**（15 张业务表含 `users` + `migrations` 表 + Laravel 6 张框架表） |
| 模拟测试数据 | 1 个演示用户、14 款商品（菜单 8 款）、3 个分类、3 张轮播、9 张优惠券、2 个历史订单、3 项购物车、2 个兑换权益、2 个地址、12 条收藏、3 条搜索历史 |
| 后端接口 | 页面路由 22 条 + API 36 条 + `/up` 健康检查 |
| 加分功能 | **AI 咖啡顾问**：把 AI 真正做进产品（离线规则引擎 + 可选 DeepSeek/OpenAI 兼容大模型，白名单约束、自动回退） |
| 展示适配 | 手机端保持 375×812 原型；电脑/投影端（≥1180px）增加深咖金调品牌展示外壳，答辩观感更完整 |
| 自动化测试 | PHPUnit **37 个用例 / 430 条断言全部通过**；真实 Chrome 浏览器 E2E **93 / 93 通过，0 JS 报错** |
| 交叉验证 | 独立子代理（不同模型）只读代码审查，发现 12 项风险，已完成加固并写入记录 |

## 二、快速开始

### 方式 A：Windows 双击启动（推荐，无需配置）

双击项目根目录的 **`启动拾光咖啡.bat`**，脚本会自动：

1. 优先选用项目内 `.runtime\php83\php.exe`（PHP 8.3.38，已启用 Laravel 所需扩展，命令行与网页均可用）；
2. 没有 `.env` 时从 `.env.example` 生成并创建 APP_KEY；
3. 使用项目内 **SQLite** 数据库 `database/database.sqlite`（无需 MySQL / Navicat）；首次运行自动迁移，空库自动写入演示数据；
4. 从 `public` 目录直接启动 PHP 内置服务器（不经过 Symfony 子进程，兼容含中文/空格的 Windows 路径），在 **http://127.0.0.1:8001** 启动服务并自动打开浏览器。

> 交付文件夹已附带 `.runtime/php83`（约 88MB）和 `vendor`，断网也能运行；`.runtime` 被 `.gitignore` 排除，从 GitHub 克隆时请自备 PHP 8.2+ 或复制该目录。

### 方式 B：手动命令（PowerShell / CMD）

```powershell
cd shiguang-coffee

# 交付目录已内置 PHP 8.3 与 vendor，可直接运行；也可用自己安装的 php（>= 8.2）
.\.runtime\php83\php.exe artisan migrate:fresh --seed --force   # 重建并灌入干净演示数据
# 先进入 public 再启动内置服务器（中文路径下比 artisan serve 的子进程方式更稳）
Push-Location .\public
..\.runtime\php83\php.exe -S 127.0.0.1:8001 "..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"
Pop-Location
```

访问 **http://127.0.0.1:8001**（8000 端口可能被同机其他项目占用，故本项目使用 8001）。

**可选环境**：

- 默认数据库为 SQLite（`DB_CONNECTION=sqlite`）；如需 MySQL，在 `.env` 中配置 `DB_CONNECTION=mysql` 及 `DB_*` 并创建 `shiguang_coffee` 数据库，再执行 `artisan migrate --seed`。
- 仅当需要重新安装 PHP 依赖时才运行 `composer install`；仅当需要复跑浏览器自动化测试时才运行 `npm install`（生产运行不需要 Node 构建）。
- 修复/复验记录与可提交信息见 [`提交信息-地址账号与原型.md`](提交信息-地址账号与原型.md) 和 [`docs/交付修复与复验记录-2026-12-29.md`](docs/交付修复与复验记录-2026-12-29.md)。

### 演示账号

| 项 | 值 |
| --- | --- |
| 手机号 | `13800138000` |
| 密码 | `coffee888` |
| 昵称 / 等级 | 晚风 · 金卡会员（成长值 560，再消费 ¥320 升级黑卡） |
| 初始资产 | 1,280 积分、余额 ¥188、6 张可用优惠券、12 条收藏、2 个收货地址、1 张首单立减 ¥8 可领券 |
| 初始购物车 | 燕麦拿铁(大杯·热饮·半糖) ¥36 + 黄油可颂(现烤·加热) ¥18 + 冰美式(大杯·冰饮·无糖) ¥24，自动用券 −¥6，合计 **¥72** |
| 演示验证码 | `123456`（演示模式固定；注册/找回密码时点击「获取验证码」会自动回填） |

## 三、19 屏设计稿 → 页面还原对照

| # | 设计稿画板 | 访问路径 | 说明 / 真实交互 |
| --- | --- | --- | --- |
| 01 | splash 启动页 | `/` | 深棕底 + 光环 Logo；点击或 2.6 秒后进入登录/首页 |
| 02 | login 登录 | `/login` | 手机号+密码校验、密码显隐、忘记密码弹层、注册入口、微信/Apple 演示登录 |
| 03 | register 注册 | `/register` | 昵称/手机号/验证码/密码校验、协议勾选、获取验证码倒计时、注册即登录 |
| 04 | home-a 首页 A | `/home` `/home-a` | 时段问候+昵称、轮播 A、搜索入口、四大分类、推荐两卡、底部 Tab |
| 05 | home-b 首页 B | `/home-b` | 同一页面的轮播第 2 帧（黑巧燕麦摩卡） |
| 06 | home-c 首页 C | `/home-c` | 同一页面的轮播第 3 帧（日晒花魁手冲） |
| 07 | menu 菜单 | `/menu?cat=coffee` | 8 款菜单商品（设计稿显示前 5 行，可滚动），分类筛选、搜索、扫码、加购/直达详情 |
| 08 | product 商品详情 | `/product/1` | 燕麦拿铁 ¥32，杯型/温度/甜度组合实时改价，数量步进，收藏，加购弹规格层 |
| 09 | product-large 大杯态 | `/product/1?cup=big` 或 `/product-large` | 默认选大杯 ¥36（对应设计稿 09） |
| 10 | cart 购物车 | `/cart` | 三件商品合计 ¥72；数量步进、编辑删除、选券、备注、加购推荐、空态、去结算 |
| 11 | checkout 确认订单 | `/checkout` | 门店卡、取餐时段、商品清单、优惠券、发票、备注、支付方式、提交订单 |
| 12 | payment-success 支付成功 | `/payment-success/{order}` | 取餐码 `A 2 8` 逐字排版、三步骤进度（3 分钟后制作中→可取餐）、查看订单/返回首页 |
| 13 | profile 我的 | `/profile` | 深棕头部、金卡、积分/券/收藏真实统计、订单快捷入口、会员/地址/券/设置弹层 |
| 14 | orders 我的订单 | `/orders` | 全部/进行中/已完成、筛选、卡片、取餐码、确认取餐、申请售后、再来一单 |
| 15 | member 会员中心 | `/member` | 金卡卡面、成长进度、四项权益、积分兑换（800/500 分）真实扣减发券 |
| 16 | search 搜索 | `/search` | 热门搜索、历史搜索（单删/清空）、猜你想喝、首单券领取；2-gram 模糊匹配 |
| 17 | spec-modal 规格弹层 | `/spec-modal` `/product/1?overlay=spec` | 购物车/详情中的底部规格弹层（大杯·热饮·半糖 ¥36 可直接加购） |
| 18 | favorite-toast 收藏提示 | `/favorite-toast` `/product/1?overlay=fav` | 深色胶囊 toast「已加入收藏」叠加态 |
| 19 | launch-icon 品牌规范 | `/launch-icon` | App Icon 设计说明页（我的 → 设置 → 品牌图标与设计规范） |
| 附加 | AI 咖啡顾问 | 我的 → 设置 → AI 咖啡顾问 / 搜索无结果入口 | 非设计稿新增的加分功能，默认界面保持 1:1 不打扰 |

首页三张画板实现为同一页面的三帧轮播（自动播放 4 秒 + 点击指示点切换），`/home-a|b|c` 只是把初始帧固定到指定 banner，便于逐屏对照设计稿。

真实效果截图见 [`docs/screenshots`](docs/screenshots)，设计稿拼图见 [`docs/design`](docs/design)。

| 总览 A：启动与首页 | 总览 B：点单与结算 |
| --- | --- |
| ![总览A](docs/screenshots/总览-A-启动与首页.png) | ![总览B](docs/screenshots/总览-B-点单与结算.png) |

宽屏演示外壳（1440×900，新增）：

| 登录页 | AI 咖啡顾问 |
| --- | --- |
| ![宽屏登录页](docs/screenshots/宽屏/01-登录页-1440x900.png) | ![宽屏 AI 顾问](docs/screenshots/宽屏/03-AI咖啡顾问-1440x900.png) |

## 四、功能清单（全部前后端贯通）

- **认证**：注册（昵称/手机号/验证码/密码 8-16 位/同意协议）、密码登录、退出登录、忘记密码重置、微信/Apple 演示登录；未登录访问受保护页跳转 `/login`，已登录访问登录/注册跳 `/home`。
- **首页**：时段问候语 + 昵称、3 帧 banner 轮播、分类图标跳菜单筛选、搜索框、推荐商品卡（点卡片进详情、点 + 开规格弹层）。
- **菜单**：8 款产品在菜单中（4 款咖啡、2 款茶饮、2 款甜点），全部/咖啡/茶饮/甜点 chip 筛选 + 系列筛选（拿铁/美式/特调/甜点）、搜索/扫码（扫码弹出手动输入条码的演示提示）。
- **商品**：真实规格（杯型加价 ×2 倍：中杯 +0 / 大杯 +4 / 超大杯 +8；温度；甜度）、价格实时联动、数量步进、加入购物车合并同规格、收藏/取消收藏、收藏 toast、详情/收藏数实时统计。
- **购物车**：加减数量（减到 0 删除）、编辑模式删除、商品规格/单价/小计实时计算、优惠券自动最优或手动选券或不用券、备注、加购推荐（黄油可颂/芝士蛋糕）、空车空态引导去点单。
- **结算**：取餐时段三选一（10:30 / 10:45 / 11:00）、商品清单、备注与优惠券同步、发票抬头、支付方式（微信/支付宝/余额支付）、提交订单防重复点击、库存/余额校验。
- **支付成功 & 订单**：生成订单号、取餐码（A29 起递增，种子保留 A28/B16）、支付后清空购物车；制作中 180 秒后自动变为待取餐；确认取餐完成；已完成可申请售后；再来一单把原商品合并回购物车；全部/进行中/已完成 tab 与筛选 sheet。
- **优惠券**：满减、折扣（percent）、兑换券（free_item）三种类型；演示用户 6 张可用券 + 1 张可领首单立减 ¥8 + 2 张积分兑换券；过期/停用券不可领、不可兑、不可手动选。
- **会员**：积分 1,280、成长值 560、金卡/黑卡进度展示、权益卡、积分兑换（800 分燕麦拿铁兑换券 / 500 分黄油可颂兑换券，扣积分发券）、消费后积分与成长值自动累加、等级自动重算。
- **搜索**：热门词、历史记录（单删/清空，最多保留 10 条）、猜你想喝、真实商品搜索（支持 2-gram 中文模糊匹配，如「桂花拿铁」→ 桂花燕麦拿铁、「大杯冰美式」→ 冰美式）、空结果提示 + AI 顾问入口、可领取首单券。
- **我的**：真实昵称/头像/会员等级、积分/优惠券/收藏/地址统计、全部订单入口、快捷订单状态筛选、地址弹层、券包弹层、设置弹层（品牌图标、AI 咖啡顾问、关于、退出登录）。
- **AI 咖啡顾问（加分项）**：一句话推荐饮品/甜点（按提神、奶咖、不甜、茶香、桂花、冰爽、热饮、下午茶甜点、招牌、新品、预算等意图），只推荐在售菜单商品、可点推荐卡直达商品详情；支持接入 OpenAI 兼容大模型（DeepSeek），失败自动回退离线规则引擎。详见 [AI 协作与加分说明](docs/AI协作与加分说明.md)。

## 五、目录结构

```
shiguang-coffee/
├─ app/
│  ├─ Http/Controllers/        PageController（19 屏组装，按页注入真实数据）+ Api/*（认证、目录、购物车、订单、用户、AI）
│  ├─ Models/                  User/Product/Cart/Order/OrderItem/Coupon/UserCoupon/Reward/... 15 个模型
│  ├─ Services/ShopService.php 业务核心：计价、优惠券、购物车、订单状态机、会员、搜索
│  ├─ Services/CoffeeAdvisor.php AI 咖啡顾问（内置规则 + 可选大模型）
│  └─ Support/                 辅助类（如有）
├─ config/shiguang.php         业务配置（验证码、制作时长、时段、会员等级、AI、支付模式）
├─ database/
│  ├─ migrations/              框架表 + 2026_12_01_000001_create_shiguang_tables.php（14 张业务表；users 在框架迁移）
│  └─ seeders/DatabaseSeeder.php 演示模拟数据
├─ public/assets/
│  ├─ css/{xd.css,app.css}     xd.css 为 XD 1:1 像素样式，app.css 为交互控件样式
│  ├─ js/app.js                交互内核：定位/点击热区/弹层/toast/规格弹层/券包/AI 顾问/API
│  ├─ js/pages/*.js            14 个页面脚本（每页真实接口交互）
│  └─ xd/*                     11 张设计稿图片 + 19 个按画板还原的静态片段 img 目录
├─ resources/
│  ├─ xd/*.html                19 屏由 XD 原型精准导出的定位片段
│  └─ views/app.blade.php      单壳页面：注入片段 + window.__SG__ 启动数据
├─ routes/web.php              页面 + API 路由
├─ tests/                      Feature/Unit PHPUnit 自动化测试（37 个用例 / 430 断言）
├─ docs/                       交付文档、截图、测试记录、SQL 备份、XD 原型
├─ tools/seed_if_empty.php     启动脚本用的首次灌数辅助脚本
├─ tools/{shot.js,shiguang-e2e.js}  Playwright Core + 本机 Chrome 的真实浏览器 E2E
├─ 启动拾光咖啡.bat            一键启动脚本（Windows）
├─ .env.example / composer.json / README.md
├─ .runtime/php83/             随交付附带的便携 PHP 8.3（不提交 Git）
└─ vendor/                     Composer 依赖（随交付包提供）
```

## 六、核心实现说明

### 1. XD 1:1 还原与动态绑定

- 直接从 `.xd` 文件解析出 19 个画板的真实图层（坐标、字号、颜色、圆角、图片、渐变），生成 `resources/xd/<slug>.html` 定位片段；`public/assets/css/xd.css` 保证 375×812 画布下与设计稿像素级一致。
- 动态数据（菜单 8 行、购物车 3 行、订单卡片、会员积分、搜索历史等）由 `PageController` 先按设计稿做静态骨架，再由对应页面脚本按接口返回的真实数据重绘/更新文本，做到「设计稿默认态 1:1」与「真实数据可变化」兼得。
- `public/assets/js/app.js` 中的 `SG` 内核提供 `tap/one/openSheet/closeSheet/confirm/prompt/toast/api/specSheet/couponSheet/advisorSheet/layer` 等能力，所有页面复用。

### 2. 计价规则（ShopService）

- 金额单位：元，数据库 `DECIMAL(10,2)`，输出用 `fmt()` 去掉无意义尾零。
- 饮品价格 = 中杯基准价 + 杯型加价（拿铁类：大杯 +4、超大杯 +8；美式/冷萃：每档 +2；茶饮：每档 +3）× 数量；温度、甜度不加价。
- 甜点无规格选项，固定 `fixed_spec`（黄油可颂「现烤 · 加热」/ 提拉米苏、芝士蛋糕「冷藏 · 即食」），加入购物车直接成功并跳转购物车。
- 打包费 0；优惠券 `auto` 选最优、`manual` 用指定券、`none` 不用；满减按门槛判断，折扣券上限 max_discount，兑换券抵扣指定商品的最低单价一行；优惠后合计不低于 0。
- 购物车同商品 + 同规格（`spec_key`）合并数量；加购推荐固定黄油可颂/芝士蛋糕。

### 3. 订单状态机与取餐码

- 状态：`making` 制作中 → `ready` 可取餐（`paid_at` + `SHIGUANG_PREPARE_SECONDS`，默认 180 秒自动推进）→ `completed` 已完成；取消/待付款状态表结构预留。
- 点击「确认取餐」仅 `ready` 订单可确认；已完成且未评价/售后订单可「申请售后」（登记 `after_sale_status=requested`）。
- 取餐码按 `store_id + pickup_date` 最大值递增（初始 28，所以当天首单是 A29，种子保留设计稿的 A28「制作中」与历史 B16「已完成」）；`orders(store_id, pickup_date, pickup_code)` 唯一索引 + 事务内重试，避免并发撞码。
- 下单事务：重新校验购物车价格 → 校验券资格 → 写入订单与订单项 → 核销优惠券 → 扣余额（余额支付）/记录演示支付流水状态 → 累计积分与成长值 → 清空购物车并重置备注/优惠券/发票。
- 订单列表排序：进行中（制作中/待取餐/待付款）在前，其次已完成；同组内按 id 倒序，刚下的单排最前。

### 4. 安全与演示边界（详细见交叉验证记录）

- 演示模式 `SHIGUANG_DEMO_MODE`：仅演示环境允许固定验证码 `123456` 回显与「微信/Apple 一键登录演示账号」；`APP_ENV=production` 默认关闭，关闭后验证码为随机 6 位且不回显。
- 验证码与会话绑定、10 分钟过期、最多输错 5 次锁定；重置密码后轮换 remember_token 并使该用户其他设备会话失效。
- 支付模式 `SHIGUANG_PAYMENT_MODE=simulated`：课程演示环境微信/支付宝直接模拟支付成功（无真实支付网关，这是设计说明）；改成 `gateway` 后，未接真实支付回调前后端会拒绝微信/支付宝下单，余额支付仍走真实余额扣减（行锁防超扣）。
- 认证接口 `throttle:20,1`，AI 推荐 `throttle:30,1`；所有写操作校验登录与 `user_id` 归属；Blade/JS 输出统一转义防 XSS。

## 七、接口概览

**页面路由**：`/`、`/login`、`/register`、`/home`（`/home-a`、`/home-b`、`/home-c`）、`/menu`、`/product/{id?}`（`/product-large`、`/spec-modal`、`/favorite-toast`）、`/cart`、`/checkout`、`/payment-success/{order}`、`/profile`、`/orders`、`/member`、`/search`、`/launch-icon`。

**API（均为 JSON，带 CSRF Token 与 Cookie 会话）**

| 模块 | 方法与路径 | 说明 |
| --- | --- | --- |
| 认证 | POST `/api/auth/code` · `/login` · `/register` · `/reset-password` · `/demo-login`；POST `/api/auth/logout`；GET `/api/auth/me` | 验证码、登录、注册、重置密码、演示登录、退出、当前用户 |
| 公开目录 | GET `/api/home` `/api/menu` `/api/products/{id}` | 首页/菜单/详情（匿名可读） |
| 购物车 | GET `/api/cart`；POST `/api/cart/items`；POST/PUT/PATCH `/api/cart/items/{item}`；DELETE `/api/cart/items/{item}`；POST `/api/cart/coupon` `/note` `/invoice` | 读取、加购、改数量/删除、选券、备注、发票 |
| 订单 | GET `/api/orders`；POST `/api/orders`；GET `/api/orders/{order}`；POST `/api/orders/{order}/confirm` `/reorder` `/after-sale` | 列表、下单、详情、确认取餐、再来一单、售后申请 |
| 我的 | GET `/api/me` `/api/me/favorites` `/api/me/coupons` `/api/me/addresses` `/api/me/rewards` `/api/me/search`（`/api/search` 同）；POST `/api/products/{product}/favorite` `/api/me/coupons/claim` `/api/me/rewards/{reward}/redeem`；DELETE `/api/me/search-history` `/api/me/search-history/{history}` | 资料统计、收藏、券包与领券、地址、积分兑换、搜索历史 |
| AI | POST `/api/ai/recommend` | AI 咖啡顾问推荐（需登录，限流 30 次/分钟） |

## 八、测试与质量

| 测试 | 结果 | 说明 |
| --- | --- | --- |
| PHPUnit Feature/Unit | **37 passed / 430 assertions**（约 3.1s，2026-12-29 实测） | 覆盖认证、验证码、注册、找回密码、全部页面渲染、访客公开目录与登录后收藏态、搜索模糊匹配、收藏、购物车合并/改删/券/备注/发票、下单/清券/积分成长、余额支付与不足、订单生命周期/取餐/售后/再来一单、越权访问、会员等级与积分兑换、领券、地址、订单排序、AI 规则推荐/大模型白名单/回退、demo 安全阀、验证码错误锁定、优惠券过期停用等 |
| 浏览器 E2E（Playwright Core 驱动本机 Chrome） | **93 / 93 PASS，FAILED 0，JS ERRORS 0** | 真实 Chrome 会话访问 `http://127.0.0.1:8001`，覆盖从启动页到注册、登录、首页轮播、菜单、商品、规格、购物车、优惠券、结算、支付成功、订单状态流转、会员、搜索、AI 顾问全链路；2 个预期 422（错误密码、重复注册）。售后用例已改为确认提交后断言「售后处理中」 |
| 宽屏适配复测 | 1440×900、1366×768、1280×720、1180×800、1179×800、1024×768、390×844 均无脚本错误或横向溢出 | 只有 ≥1180px 显示左侧品牌；≥1280px 同时显示右侧亮点；手机视口只显示原型 |
| 独立交叉审查 | 12 项发现：已修复/加固 10 项，保留并记录 2 项演示边界 | 见 [交叉验证记录](docs/交叉验证记录.md) |
| 视觉比对 | 19 屏 + 2 个叠加态 + AI 弹层截图与 XD 拼图逐屏对比；新增宽屏品牌外壳截图 | 见 [测试与验收报告](docs/测试与验收报告.md)、[交付修复与复验记录](docs/交付修复与复验记录-2026-12-29.md) |

复跑命令：

```powershell
# 0) 以下在项目根目录执行；php 可替换为 .\.runtime\php83\php.exe
# 1) PHPUnit（内存 SQLite，自动迁移+灌种子，不影响演示库）
php artisan test

# 2) 浏览器 E2E（先安装一次 playwright-core，再启动服务 + 重置演示数据）
npm install --no-audit --no-fund   # 使用本机 Chrome/Edge，不下载浏览器内核
php artisan migrate:fresh --seed --force
# 另一个终端启动服务：双击「启动拾光咖啡.bat」；或在 ASCII 路径下 php artisan serve --host=127.0.0.1 --port=8001
node tools/shiguang-e2e.js         # 另一个终端执行；截图/结果在 shiguang-e2e-shots/e2e
```

## 九、交付文档

| 文档 | 内容 |
| --- | --- |
| [UI评审与设计稿问题.md](docs/UI评审与设计稿问题.md) | 对 UI 原型的合理性审核、发现的矛盾/遗漏及我们的处理方式（1:1 与真实交互的取舍） |
| [数据库与测试数据说明.md](docs/数据库与测试数据说明.md) | 22 张表结构、关系、状态与金额约定、种子数据逐项说明、重置与备份恢复 |
| [测试与验收报告.md](docs/测试与验收报告.md) | 测试环境、PHPUnit 与 E2E 覆盖明细、视觉比对、缺陷与修复清单、手动验收路径 |
| [交付修复与复验记录-2026-12-29.md](docs/交付修复与复验记录-2026-12-29.md) | 本轮真实缺陷（配置 BOM、访客公开接口 500、启动环境硬编码）、宽屏展示外壳、测试驱动修复与 37/430 + 93/93 复验证据 |
| [提交信息-地址账号与原型.md](提交信息-地址账号与原型.md) | 可直接填到作业里的前端地址、后端地址、测试账号密码、UI 原型图地址 |
| [交叉验证记录.md](docs/交叉验证记录.md) | 独立审查原话摘要、逐项处理结果、保留项与理由 |
| [项目经验总结.md](docs/项目经验总结.md) | 项目过程与遇到的全部问题、解决经过与可复用经验（≥3 条，汇报可直接讲） |
| [AI协作与加分说明.md](docs/AI协作与加分说明.md) | AI 咖啡顾问功能设计/配置/演示步骤，以及本项目如何用 AI 协作与交叉验证 |
| `docs/screenshots/` | 19 屏成品截图、3 张联系表、30+ 张 E2E 流程截图、AI 顾问截图 |
| `docs/design/` | 原始 XD 文件、UI 设计稿 19 屏总览拼图、图片资源表 |
| `docs/database/shiguang_coffee.sql` | 演示数据库完整 SQL 备份（结构 + 种子数据，可导入还原） |
| `docs/e2e-final.log` | 2026-12-29 修复后最终一次 E2E 完整日志（93/93，含真实提交售后） |

## 十、演示路径建议（汇报 3 分钟版）

1. 双击启动脚本 → 打开 `http://127.0.0.1:8001`，展示 splash 自动进入登录页；
2. 用演示账号 `13800138000 / coffee888` 登录 → 首页（**鼠标悬停/点击不同 banner 指示点**展示三种设计稿状态，或依次访问 `/home-a`、`/home-b`、`/home-c`）；
3. 菜单 → 燕麦拿铁 → 大杯 ¥36 → 加入购物车（规格弹层）→ 购物车 ¥72 → 去结算 → 提交订单 → 支付成功页取餐码「A 2 9」→ 查看订单；
4. 我的订单：把「制作中」等待 3 分钟/刷新变为「待取餐」→ 确认取餐；再来一单回到购物车；展示售后按钮；
5. 我的：会员中心（1,280 积分 → 兑换 800 分券，积分变 480，券包多一张）→ 我的优惠券 → 我的地址 → 设置 → 品牌图标（对应 19 屏）→ 设置 → **AI 咖啡顾问**：点「想喝点提神的」→ 推荐冰美式/桂花冷萃 → 点卡片直达详情；
6. 搜索页：无结果时唤起 AI 顾问；或点首单立减 ¥8 领取；
7. 打开 `docs/` 展示评审、测试、交叉验证、经验总结文档与截图。

## 十一、已知限制与演示声明

- **无真实支付网关**：微信/支付宝为课程演示模拟支付，下单即视为支付成功；仅余额支付走真实余额扣减。`SHIGUANG_PAYMENT_MODE=gateway` 时微信/支付宝会被后端拒绝，防止生产误用。
- **短信验证码**：演示模式固定 `123456` 并自动回填，不发送真实短信；生产关闭 `SHIGUANG_DEMO_MODE` 后为随机码（需自行接入短信服务商发送）。
- **取餐时间**：固定三个设计稿时段 10:30/10:45/11:00，超过 11 点仍下单会选择已过时段（演示时间窗）；真实业务需按当前时间动态生成。
- **售后**：仅登记申请状态，不含退款/返券/后台审核界面（二期）。
- **AI 顾问在线大模型**：默认离线规则引擎即可完整演示；配置 `SHIGUANG_AI_API_URL/KEY/MODEL` 后启用 DeepSeek 等在线模型，失败自动回退，不影响主流程。
- 项目为课程综合实训演示项目，非生产级电商；生产上线前需按交叉验证记录补齐支付网关、短信服务、并发压测与后台管理。

---

**项目名称**：拾光咖啡 SHIGUANG COFFEE　**完成日期**：2026-12-28　**原型作者**：25计应8班 黄志勇
