/* 支付成功：取餐码、制作进度、状态轮询（制作中 → 可取餐） */
(function () {
    var boot = SG.boot || {};
    var order = boot.order;
    if (!order) return;

    function paint() {
        SG.set('code', order.pickup_code_spaced || order.pickup_code || '');
        SG.set('code-meta', '预计 ' + (order.pickup_time || '--') + ' 可取餐 · ' + (order.store_short || '门店'));
        var steps = order.steps || [];
        var doneCount = 0;
        steps.forEach(function (st) {
            var dot = SG.one('step-dot-' + st.label);
            var label = SG.one('step-' + st.label);
            var active = st.state === 'done' || st.state === 'current';
            if (st.state === 'done') doneCount++;
            if (dot) dot.style.background = active ? 'rgba(192,118,60,1)' : 'rgba(232,219,204,1)';
            if (label) {
                label.style.color = active ? 'rgba(58,42,33,1)' : 'rgba(181,164,150,1)';
                label.style.fontWeight = st.state === 'current' ? '700' : '400';
            }
        });
        var line = SG.one('step-line-done');
        if (line) {
            var w = Math.min(231, Math.max(0, doneCount * 115.5));
            line.style.width = w + 'px';
            line.style.display = w > 0 ? '' : 'none';
        }
        var hint = SG.one('step-hint');
        if (hint) {
            hint.textContent = order.hint || (order.status === 'making' ? '咖啡师正在为你制作，请稍候'
                : (order.status === 'ready' ? '饮品已备好，请凭取餐码到店取餐' : '订单已完成，期待再次为你服务'));
        }
    }
    paint();

    SG.tap([SG.one('orders-btn'), SG.one('orders-btn-label')], function () { SG.go('/orders'); });
    SG.tap(SG.one('home-link'), function () { SG.go('/home'); });

    /* 制作中时轮询订单状态（门店 3 分钟后自动变为可取餐） */
    var tries = 0;
    var timer = null;
    function poll() {
        if (!order || order.status !== 'making' || tries >= 90) { if (timer) clearInterval(timer); return; }
        tries++;
        SG.api('GET', '/api/orders/' + order.id).then(function (data) {
            if (!data || !data.order) return;
            if (data.order.status !== order.status) {
                order = data.order;
                paint();
                if (order.status === 'ready') {
                    SG.toast('饮品已备好，请凭取餐码到店取餐');
                    if (timer) clearInterval(timer);
                }
            }
        }).catch(function () { /* 网络波动时静默重试 */ });
    }
    if (order.status === 'making') timer = setInterval(poll, 4000);
})();
