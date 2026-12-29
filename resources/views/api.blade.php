<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $info['name'] }} · 后端服务入口</title>
    <style>
        :root { --ink:#1a100b; --cream:#f8f3ec; --gold:#e2b57b; --orange:#c0763c; --line:rgba(226,181,123,.2); --muted:rgba(248,243,236,.6); }
        * { box-sizing:border-box; }
        html { scroll-behavior:smooth; }
        body { margin:0; min-height:100vh; color:var(--cream); font-family:"Microsoft YaHei","PingFang SC","Segoe UI",sans-serif;
            background:radial-gradient(900px 560px at 8% 0%,rgba(217,165,102,.2),transparent 65%),radial-gradient(760px 560px at 95% 70%,rgba(192,118,60,.15),transparent 68%),linear-gradient(145deg,#130c08,#261710 48%,#180f0b); }
        a { color:inherit; text-decoration:none; }
        .wrap { width:min(1120px,calc(100% - 44px)); margin:0 auto; padding:38px 0 54px; }
        .topbar { display:flex; align-items:center; justify-content:space-between; gap:18px; flex-wrap:wrap; padding-bottom:26px; border-bottom:1px solid var(--line); }
        .brand { display:flex; align-items:center; gap:12px; color:var(--gold); font-size:10.5px; font-weight:600; letter-spacing:2.3px; }
        .brand svg { width:38px; height:38px; flex:none; }
        .top-links { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
        .top-links a { padding:8px 15px; border:1px solid var(--line); border-radius:18px; color:rgba(248,243,236,.82); font-size:12px; transition:.18s; }
        .top-links a:hover { background:rgba(217,165,102,.14); border-color:rgba(226,181,123,.48); color:#fff; }
        .hero { display:grid; grid-template-columns:minmax(0,1.35fr) minmax(280px,.65fr); gap:42px; align-items:end; padding:52px 0 40px; }
        .status { display:inline-flex; align-items:center; gap:9px; padding:7px 14px; border-radius:20px; border:1px solid rgba(128,190,145,.32); background:rgba(86,151,105,.12); color:#b8dfbd; font-size:11.5px; letter-spacing:1px; }
        .status i { width:7px; height:7px; border-radius:50%; background:#7ed58e; box-shadow:0 0 0 4px rgba(126,213,142,.13); animation:pulse 2.2s infinite; }
        @keyframes pulse { 50% { box-shadow:0 0 0 7px rgba(126,213,142,.02); } }
        h1 { margin:22px 0 0; font-family:"STZhongsong","SimSun","Songti SC",serif; font-weight:400; font-size:clamp(40px,6vw,66px); line-height:1.15; letter-spacing:3px; color:#fbf5ea; }
        h1 span { color:var(--gold); }
        .hero p { margin:18px 0 0; max-width:610px; color:var(--muted); font-size:14px; line-height:1.95; letter-spacing:.3px; }
        .hero code { padding:2px 7px; border-radius:6px; background:rgba(248,243,236,.08); color:#f1d2a9; font-family:Consolas,monospace; font-size:12.5px; }
        .demo { padding:22px 24px; border:1px solid var(--line); border-radius:22px; background:linear-gradient(140deg,rgba(248,243,236,.09),rgba(248,243,236,.025)); box-shadow:0 24px 60px rgba(0,0,0,.2); }
        .demo small { display:block; color:var(--gold); font-size:10.5px; letter-spacing:1.8px; }
        .demo b { display:block; margin-top:8px; font:500 25px/1.2 "Segoe UI",Arial,sans-serif; letter-spacing:1.8px; color:#fbf5ea; }
        .demo dl { display:grid; grid-template-columns:auto 1fr; gap:7px 14px; margin:17px 0 0; padding-top:15px; border-top:1px solid rgba(226,181,123,.15); font-size:12px; }
        .demo dt { color:rgba(248,243,236,.42); }
        .demo dd { margin:0; text-align:right; color:rgba(248,243,236,.88); font-family:Consolas,"Segoe UI",monospace; }
        .stats { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin-bottom:36px; }
        .stat { padding:17px 19px; border:1px solid rgba(248,243,236,.085); border-radius:16px; background:rgba(248,243,236,.045); }
        .stat span { display:block; color:rgba(248,243,236,.4); font-size:10px; letter-spacing:1.4px; text-transform:uppercase; }
        .stat strong { display:block; overflow:hidden; margin-top:6px; color:rgba(251,245,234,.94); font-size:14px; font-weight:600; white-space:nowrap; text-overflow:ellipsis; }
        .section-head { display:flex; align-items:center; justify-content:space-between; gap:18px; margin:0 0 15px; }
        .section-head h2 { margin:0; font-family:"STZhongsong","SimSun",serif; font-weight:400; font-size:24px; letter-spacing:1.5px; color:#fbf5ea; }
        .section-head span { color:rgba(248,243,236,.38); font-size:11px; letter-spacing:1.1px; }
        .public-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; margin-bottom:38px; }
        .endpoint { display:block; padding:17px 19px; border:1px solid rgba(248,243,236,.085); border-radius:17px; background:rgba(248,243,236,.047); transition:.18s; }
        a.endpoint:hover { transform:translateY(-2px); background:rgba(248,243,236,.085); border-color:rgba(226,181,123,.4); box-shadow:0 15px 28px rgba(0,0,0,.16); }
        .endpoint-top { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
        .method { display:inline-block; min-width:48px; padding:4px 8px; border-radius:6px; text-align:center; font:700 10px/1.3 Consolas,monospace; letter-spacing:.6px; }
        .get { color:#b8e2bd; background:rgba(90,159,105,.2); }
        .post { color:#ffd69d; background:rgba(203,133,66,.22); }
        .mixed { color:#dcc7ff; background:rgba(136,105,190,.24); }
        .path { color:#fff3e0; font:600 13px/1.5 Consolas,"SFMono-Regular",monospace; word-break:break-word; }
        .endpoint p { margin:8px 0 0; color:var(--muted); font-size:12px; line-height:1.7; }
        .endpoint .try { float:right; color:rgba(226,181,123,.72); font-size:10.5px; }
        .groups { display:grid; gap:28px; }
        .group h3 { display:flex; align-items:center; gap:10px; margin:0 0 10px; color:var(--gold); font-size:13px; font-weight:500; letter-spacing:1px; }
        .group h3:before { content:""; width:16px; height:1px; background:var(--orange); }
        .group-list { border:1px solid rgba(248,243,236,.075); border-radius:18px; overflow:hidden; background:rgba(248,243,236,.03); }
        .row { display:grid; grid-template-columns:84px minmax(200px,.85fr) minmax(0,1.4fr); gap:16px; align-items:center; padding:12px 19px; border-bottom:1px solid rgba(248,243,236,.065); }
        .row:last-child { border-bottom:0; }
        .row .method { justify-self:start; }
        .row .path { font-size:12px; }
        .row p { margin:0; color:rgba(248,243,236,.52); font-size:12px; line-height:1.65; }
        .foot { display:flex; justify-content:space-between; gap:18px; flex-wrap:wrap; margin-top:46px; padding-top:22px; border-top:1px solid var(--line); color:rgba(248,243,236,.36); font-size:11px; line-height:1.8; }
        .foot a { color:rgba(226,181,123,.78); }
        .foot a:hover { text-decoration:underline; }
        @media (max-width:860px) {
            .hero { grid-template-columns:1fr; gap:25px; padding-top:38px; align-items:start; }
            .demo { max-width:420px; }
            .stats { grid-template-columns:repeat(2,1fr); }
            .row { grid-template-columns:72px 1fr; gap:7px 12px; }
            .row p { grid-column:2; }
        }
        @media (max-width:600px) {
            .wrap { width:min(100% - 28px,1120px); padding-top:24px; }
            .public-grid { grid-template-columns:1fr; }
            .section-head { align-items:flex-end; }
            .section-head h2 { font-size:21px; }
            .brand { letter-spacing:1.5px; }
            .topbar { gap:14px; }
        }
    </style>
</head>
<body>
    <main class="wrap">
        <header class="topbar">
            <div class="brand">
                <svg viewBox="0 0 48 48" fill="none" aria-hidden="true"><circle cx="24" cy="24" r="21" stroke="currentColor" stroke-width="1.5"/><path d="M15 20.5h16v7.5a7 7 0 0 1-7 7h-2a7 7 0 0 1-7-7v-7.5Z" fill="currentColor"/><path d="M31 22.5h2.2a4 4 0 0 1 0 8H31" stroke="currentColor" stroke-width="1.8"/><path d="M19.5 14c-1.4 1.8 1.4 3 0 4.8M24.5 13c-1.4 1.8 1.4 3 0 4.8" stroke="#F8F3EC" stroke-width="1.4" stroke-linecap="round"/></svg>
                <span>SHIGUANG COFFEE&nbsp;&nbsp;·&nbsp;&nbsp;BACKEND API</span>
            </div>
            <nav class="top-links" aria-label="快捷入口">
                <a href="/login">打开点单前端</a>
                <a href="/api?format=json">JSON 版目录</a>
                <a href="/up" target="_blank" rel="noopener">健康检查</a>
            </nav>
        </header>

        <section class="hero">
            <div>
                <div class="status"><i></i>{{ $info['message'] }} · {{ $info['framework'] }} · PHP {{ $info['php'] }}</div>
                <h1><span>拾光咖啡</span> API</h1>
                <p>这里是后端服务的总入口。所有业务接口都以 <code>/api</code> 为前缀，返回 JSON，并使用 Laravel Session Cookie 与 CSRF Token 鉴权。接口不是静态演示，商品、购物车、优惠券、订单与积分都读写真实数据库。</p>
            </div>
            <aside class="demo" aria-label="演示账号">
                <small>DEMO ACCOUNT · 前端 / 后端通用</small>
                <b>{{ $info['demo_account']['phone'] }}</b>
                <dl>
                    <dt>登录密码</dt><dd>{{ $info['demo_account']['password'] }}</dd>
                    <dt>演示验证码</dt><dd>{{ $info['demo_account']['otp'] }}</dd>
                    <dt>鉴权方式</dt><dd>{{ $info['auth'] }}</dd>
                </dl>
            </aside>
        </section>

        <section class="stats" aria-label="服务信息">
            <div class="stat"><span>Framework</span><strong>{{ $info['framework'] }}</strong></div>
            <div class="stat"><span>Runtime</span><strong>PHP {{ $info['php'] }}</strong></div>
            <div class="stat"><span>Database</span><strong>{{ $info['database'] }}</strong></div>
            <div class="stat"><span>Endpoints</span><strong>{{ $info['total_endpoints'] }} 个接口 · v{{ $info['version'] }}</strong></div>
        </section>

        <div class="section-head">
            <h2>公开接口 · 可直接点开体验</h2>
            <span>PUBLIC · NO LOGIN REQUIRED</span>
        </div>
        <section class="public-grid" aria-label="公开接口">
            @foreach ($info['public_endpoints'] as $ep)
                <a class="endpoint" href="{{ $ep['path'] }}" target="_blank" rel="noopener">
                    <span class="try">打开 ↗</span>
                    <div class="endpoint-top"><span class="method get">{{ $ep['method'] }}</span><span class="path">{{ $ep['path'] }}</span></div>
                    <p>{{ $ep['desc'] }}</p>
                </a>
            @endforeach
        </section>

        <div class="section-head">
            <h2>需登录的接口目录</h2>
            <span>先在前端登录，再携带 Cookie + CSRF 调用</span>
        </div>
        <div class="groups">
            @foreach ($info['endpoint_groups'] as $group => $rows)
                <section class="group">
                    <h3>{{ $group }}</h3>
                    <div class="group-list">
                        @foreach ($rows as $row)
                            @php
                                $methodClass = str_contains($row[0], '|') ? 'mixed' : (str_starts_with($row[0], 'GET') ? 'get' : 'post');
                            @endphp
                            <div class="row">
                                <span class="method {{ $methodClass }}">{{ $row[0] }}</span>
                                <span class="path">{{ $row[1] }}</span>
                                <p>{{ $row[2] }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        <footer class="foot">
            <span>拾光咖啡 SHIGUANG COFFEE · Laravel 全栈课程设计<br>后端入口：<a href="/api">{{ $info['documentation'] }}</a> · 机器可读：<a href="/api?format=json">{{ $info['json_index'] }}</a></span>
            <span>服务端时间：{{ $info['server_time'] }}<br>时区：{{ $info['timezone'] }} · 演示支付与固定验证码仅用于课程展示</span>
        </footer>
    </main>
</body>
</html>
