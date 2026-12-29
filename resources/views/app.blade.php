<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1D110B">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>拾光咖啡 · SHIGUANG COFFEE</title>
    <link rel="icon" href="/assets/xd/ca507d31d7a6bef27f3b52056fc55cfc.jpg">
    <link rel="stylesheet" href="/assets/css/xd.css?v=2">
    <link rel="stylesheet" href="/assets/css/app.css?v=4">
</head>
<body class="sg-body" data-page="{{ $page }}">
    {{-- 宽屏演示外壳：只在电脑/投影上显示，手机视口与舞台内的 375×812 原型不受影响 --}}
    <aside class="sg-desktop sg-desktop-brand" aria-hidden="true">
        <div class="sg-desktop-eyebrow">
            <svg class="sg-desktop-mark" viewBox="0 0 48 48" fill="none">
                <circle cx="24" cy="24" r="21" stroke="currentColor" stroke-width="1.5"/>
                <path d="M15 20.5h16v7.5a7 7 0 0 1-7 7h-2a7 7 0 0 1-7-7v-7.5Z" fill="currentColor"/>
                <path d="M31 22.5h2.2a4 4 0 0 1 0 8H31" stroke="currentColor" stroke-width="1.8"/>
                <path d="M19.5 14c-1.4 1.8 1.4 3 0 4.8M24.5 13c-1.4 1.8 1.4 3 0 4.8" stroke="#F8F3EC" stroke-width="1.4" stroke-linecap="round"/>
            </svg>
            <span>SHIGUANG COFFEE&nbsp;&nbsp;·&nbsp;&nbsp;课程设计作品</span>
        </div>
        <h1 class="sg-desktop-title"><span>拾光</span>咖啡</h1>
        <div class="sg-desktop-en">A CUP OF COFFEE · A MOMENT OF LIGHT</div>
        <p class="sg-desktop-lead">一盎咖啡，一段拾光。<br>把点单的琐碎交给拾光，<br>把等待的几分钟留给自己。</p>
        <div class="sg-desktop-tags">
            <span>到店自提</span><span>19 屏原型还原</span><span>AI 咖啡顾问</span>
        </div>
        <div class="sg-desktop-foot">
            <span>LARAVEL 12</span><i></i><span>全链路点单</span><i></i><span>2026</span>
        </div>
    </aside>
    <aside class="sg-desktop sg-desktop-notes" aria-hidden="true">
        <div class="sg-desktop-side-label">THE SHIGUANG EXPERIENCE</div>
        <div class="sg-desktop-feature">
            <span class="sg-desktop-num">01</span>
            <div><strong>原型级还原</strong><p>从 19 屏 UI 设计稿出发，保留深棕、奶油与暖金的品牌温度。</p></div>
        </div>
        <div class="sg-desktop-feature">
            <span class="sg-desktop-num">02</span>
            <div><strong>顺畅的点单闭环</strong><p>选规格、用优惠券、到店取餐、积分兑换，每一步都有真实数据响应。</p></div>
        </div>
        <div class="sg-desktop-feature">
            <span class="sg-desktop-num">03</span>
            <div><strong>懂你的 AI 咖啡顾问</strong><p>不知道喝什么？说出心情、口味或预算，让 AI 帮你挑一杯、搭一口。</p></div>
        </div>
        <div class="sg-desktop-demo">
            <span>演示账号已预填</span>
            <strong>138 0013 8000</strong>
            <small>演示验证码 123456 · 支持演示模式一键登录</small>
        </div>
    </aside>
    <div class="sg-stage" id="sg-stage">
        {!! $xd !!}
    </div>

    @foreach ($templates as $tplKey => $tplHtml)
        <template id="sg-tpl-{{ $tplKey }}">{!! $tplHtml !!}</template>
    @endforeach

    <script>
        window.__SG__ = {!! json_encode($bootstrap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
    </script>
    <script src="/assets/js/app.js?v=3"></script>
    <script src="/assets/js/pages/{{ $page }}.js?v=3"></script>
</body>
</html>
