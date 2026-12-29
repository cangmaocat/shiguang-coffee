/* 我的订单：筛选标签、订单卡片、确认取餐 / 再来一单 / 申请售后 */
(function () {
    var boot = SG.boot || {};
    var orders = boot.orders || [];
    var tab = boot.tab || 'all';
    var root = SG.root;
    var busy = false;

    /* 隐藏设计稿里的静态订单卡 */
    for (var k = 16; k <= 39; k++) { var el = SG.byK(k, root); if (el) el.style.display = 'none'; }
    var endEl = SG.one('orders-end');
    if (endEl) endEl.style.bottom = '30px';

    /* 标签样式模板与下划线 */
    var tabs = { '全部': SG.byName('tab-全部')[0], '进行中': SG.byName('tab-进行中')[0], '已完成': SG.byName('tab-已完成')[0] };
    var underline = SG.one('tab-underline');
    var activeLabel = { all: '全部', active: '进行中', pending: '进行中', done: '已完成', after: '已完成' }[tab] || '全部';
    Object.keys(tabs).forEach(function (label) {
        var t = tabs[label];
        if (!t) return;
        var on = label === activeLabel;
        t.style.color = on ? 'rgba(36,22,17,1)' : 'rgba(140,122,107,1)';
        t.style.fontWeight = on ? '700' : '400';
        t.style.cursor = 'pointer';
        SG.tap(t, function () {
            var map = { '全部': 'all', '进行中': 'active', '已完成': 'done' };
            SG.go('/orders?tab=' + map[label]);
        });
    });
    if (underline && tabs[activeLabel]) {
        var tw = tabs[activeLabel].offsetWidth || 22;
        underline.style.left = (tabs[activeLabel].offsetLeft + tw / 2 - 11) + 'px';
        underline.style.width = '22px';
    }

    /* 列表容器 */
    var list = document.createElement('div');
    list.className = 'sg-orders-list';
    root.appendChild(list);

    var emptyBox = document.createElement('div');
    emptyBox.className = 'sg-orders-empty';
    root.appendChild(emptyBox);

    var PILL = {
        making: { color: '#9A5526', bg: '#F7E7D6' },
        ready: { color: '#2F6B4F', bg: '#E3F0E6' },
        completed: { color: '#5C8065', bg: '#E7F0E4' },
        cancelled: { color: '#8C7A6B', bg: '#EFE9E2' },
        pending_payment: { color: '#9A5526', bg: '#F7E7D6' }
    };

    function extraText(o) {
        if (o.status === 'making' || o.status === 'ready') return '取餐码 ' + o.pickup_code;
        if (o.status === 'completed') {
            if (o.after_sale_status === 'requested') return '售后处理中';
            return o.is_reviewed ? '已评价' : '已完成';
        }
        return (o.status_label || '');
    }

    function render() {
        if (!orders.length) {
            list.innerHTML = '';
            if (endEl) endEl.style.display = 'none';
            emptyBox.style.display = '';
            emptyBox.innerHTML = '<div class="sg-empty"><strong>还没有相关订单</strong>去点一杯喜欢的咖啡吧' +
                '<div style="margin-top:16px"><button type="button" class="sg-btn" id="sg-orders-go">去点单</button></div></div>';
            var go = document.getElementById('sg-orders-go');
            if (go) go.addEventListener('click', function () { SG.go('/menu'); });
            return;
        }
        emptyBox.style.display = 'none';
        if (endEl) endEl.style.display = '';
        list.innerHTML = orders.map(function (o) {
            var st = PILL[o.status] || PILL.cancelled;
            var thumbs = (o.items || []).slice(0, 2).map(function (it) {
                return '<div class="sg-order-thumb" style="background-image:url(\'' + SG.esc(it.image) + '\')"></div>';
            }).join('');
            var more = (o.items || []).length > 2 ? '<span class="sg-order-more">+' + ((o.items || []).length - 2) + '</span>' : '';
            var actions = '';
            if (o.status === 'ready') actions += '<button type="button" class="sg-order-btn sg-order-btn-primary" data-act="confirm">确认取餐</button>';
            if (o.can_reorder) actions += '<button type="button" class="sg-order-btn" data-act="reorder">再来一单</button>';
            var afterBtn = '';
            if (o.status === 'completed' && o.after_sale_status !== 'requested') {
                afterBtn = '<button type="button" class="sg-order-after" data-act="after">申请售后</button>';
            }
            return '<div class="sg-order-card" data-id="' + Number(o.id) + '">' +
                '<div class="sg-order-top"><div><div class="sg-order-store">' + SG.esc(o.store_name || '') + '</div>' +
                '<div class="sg-order-time">' + SG.esc(o.created_label || '') + '</div></div>' +
                '<span class="sg-order-pill" style="color:' + st.color + ';background:' + st.bg + '">' + SG.esc(o.status_label || '') + '</span></div>' +
                '<div class="sg-order-thumbs">' + thumbs + more + '</div>' +
                '<div class="sg-order-bottom"><div class="sg-order-extra">' + SG.esc(extraText(o)) + afterBtn + '</div>' +
                '<div class="sg-order-total"><span>合计</span><b>¥' + SG.money(o.total) + '</b></div></div>' +
                (actions ? '<div class="sg-order-actions">' + actions + '</div>' : '') +
                '</div>';
        }).join('');
    }

    list.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-act]');
        if (!btn) return;
        var card = btn.closest('.sg-order-card');
        if (!card) return;
        var id = Number(card.getAttribute('data-id'));
        var order = orders.filter(function (o) { return Number(o.id) === id; })[0];
        if (!order || busy) return;
        var act = btn.getAttribute('data-act');
        if (act === 'confirm') {
            busy = true; btn.classList.add('sg-busy');
            SG.api('POST', '/api/orders/' + id + '/confirm', {}).then(function (data) {
                busy = false;
                if (data && data.order) {
                    orders = orders.map(function (o) { return Number(o.id) === id ? data.order : o; });
                    if (tab === 'active' && ['making', 'ready'].indexOf(data.order.status) < 0) {
                        orders = orders.filter(function (o) { return Number(o.id) !== id; });
                    }
                    render();
                }
                SG.toast((data && data.message) || '已确认取餐');
            }).catch(function (err) { busy = false; btn.classList.remove('sg-busy'); SG.toast(err.message || '操作失败', 'error'); });
        } else if (act === 'reorder') {
            busy = true; btn.classList.add('sg-busy');
            SG.api('POST', '/api/orders/' + id + '/reorder', {}).then(function (data) {
                busy = false;
                SG.go((data && data.redirect) || '/cart');
            }).catch(function (err) { busy = false; btn.classList.remove('sg-busy'); SG.toast(err.message || '操作失败', 'error'); });
        } else if (act === 'after') {
            SG.confirm('申请售后', '确定要对这笔订单申请售后吗？门店会在 1 个工作日内处理。', { ok: '提交申请' }).then(function (yes) {
                if (!yes) return;
                busy = true; btn.classList.add('sg-busy');
                SG.api('POST', '/api/orders/' + id + '/after-sale', {}).then(function (data) {
                    busy = false;
                    if (data && data.order) {
                        orders = orders.map(function (o) { return Number(o.id) === id ? data.order : o; });
                    } else {
                        order.after_sale_status = 'requested';
                        orders = orders.map(function (o) { return Number(o.id) === id ? order : o; });
                    }
                    render();
                    SG.toast((data && data.message) || '售后申请已提交');
                }).catch(function (err) { busy = false; btn.classList.remove('sg-busy'); SG.toast(err.message || '提交失败', 'error'); });
            });
        }
    });

    /* 头部 */
    SG.tap(SG.one('back'), function () { SG.go('/profile'); });
    SG.tap(SG.one('filter'), function () {
        var opts = [
            { key: 'all', label: '全部订单', desc: '查看所有历史订单' },
            { key: 'pending', label: '待付款', desc: '待支付的订单' },
            { key: 'active', label: '进行中', desc: '制作中 / 待取餐' },
            { key: 'done', label: '已完成', desc: '已取餐的历史订单' },
            { key: 'after', label: '售后', desc: '已申请售后的订单' }
        ];
        var html = '<div class="sg-list">' + opts.map(function (o) {
            return '<div class="sg-item' + (o.key === tab ? ' sg-item-active' : '') + '" data-tab="' + o.key + '">' +
                '<div class="sg-item-main"><div class="sg-item-title">' + o.label + '</div><div class="sg-item-sub">' + o.desc + '</div></div>' +
                '<div class="sg-item-right">' + (o.key === tab ? '当前' : '') + '</div></div>';
        }).join('') + '</div>';
        SG.openSheet({
            title: '筛选订单',
            html: html,
            mount: function (body) {
                SG.qa('.sg-item', body).forEach(function (item) {
                    item.style.cursor = 'pointer';
                    item.addEventListener('click', function () {
                        SG.closeSheet();
                        SG.go('/orders?tab=' + item.getAttribute('data-tab'));
                    });
                });
            }
        });
    });

    render();
})();
