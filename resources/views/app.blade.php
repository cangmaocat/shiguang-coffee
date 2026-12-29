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
    <link rel="stylesheet" href="/assets/css/app.css?v=2">
</head>
<body class="sg-body" data-page="{{ $page }}">
    <div class="sg-stage" id="sg-stage">
        {!! $xd !!}
    </div>

    @foreach ($templates as $tplKey => $tplHtml)
        <template id="sg-tpl-{{ $tplKey }}">{!! $tplHtml !!}</template>
    @endforeach

    <script>
        window.__SG__ = {!! json_encode($bootstrap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
    </script>
    <script src="/assets/js/app.js?v=2"></script>
    <script src="/assets/js/pages/{{ $page }}.js?v=2"></script>
</body>
</html>
