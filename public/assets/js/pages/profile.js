/* 我的：会员信息、订单快捷入口、服务入口（地址/优惠券/设置） */
(function () {
    var boot = SG.boot || {};
    var me = boot.me || {};

    function paint() {
        SG.set('name', me.nickname || '咖啡爱好者');
        var badge = SG.one('badge-text');
        if (badge) {
            var tierName = (me.tier && me.tier.name) || '金卡';
            badge.textContent = tierName + '会员';
        }
        var avatar = SG.one('avatar');
        if (avatar && me.avatar) {
            avatar.style.backgroundImage = 'url("' + me.avatar + '")';
            avatar.style.backgroundSize = 'cover';
            avatar.style.backgroundPosition = 'center';
        }
        SG.set('stat-积分', me.points_fmt != null ? String(me.points_fmt) : String(me.points || 0));
        SG.set('stat-优惠券', String(me.coupon_count != null ? me.coupon_count : 0));
        SG.set('stat-收藏', String(me.favorites_count != null ? me.favorites_count : 0));
        SG.set('svc-meta-会员中心', ((me.tier && me.tier.name) || '金卡') + ' · ' + (me.points_fmt != null ? me.points_fmt : me.points || 0) + ' 积分');
        SG.set('svc-meta-我的地址', (me.address_count != null ? me.address_count : 0) + ' 个收货地址');
        SG.set('svc-meta-优惠券', (me.coupon_count != null ? me.coupon_count : 0) + ' 张可用');
    }
    paint();

    function refreshMe() {
        return SG.api('GET', '/api/auth/me').then(function (data) {
            if (data && data.user) { me = data.user; SG.boot.me = me; paint(); }
            return data;
        }).catch(function () {});
    }

    /* 头部头像 → 刷新 / 管理员无需设置 */
    SG.tap(SG.one('avatar'), function () { refreshMe(); });

    /* 订单入口 */
    function tapOrderTitle() { SG.go('/orders?tab=all'); }
    ['orders-title', 'orders-all', 'orders-chev'].forEach(function (n) { SG.tap(SG.one(n), tapOrderTitle); });
    var quick = { '待付款': 'pending', '待取餐': 'active', '已完成': 'done', '售后': 'after' };
    Object.keys(quick).forEach(function (label) {
        SG.tap([SG.one('order-ic-' + label), SG.one('order-label-' + label)], function () { SG.go('/orders?tab=' + quick[label]); });
    });

    /* 会员中心 */
    ['svc-ic-会员中心', 'svc-会员中心', 'svc-meta-会员中心', 'svc-chev-会员中心'].forEach(function (n) { SG.tap(SG.one(n), function () { SG.go('/member'); }); });

    /* 我的地址 */
    function bindService(name, fn) {
        ['svc-ic-' + name, 'svc-' + name, 'svc-meta-' + name, 'svc-chev-' + name].forEach(function (n) { SG.tap(SG.one(n), fn); });
    }

    bindService('我的地址', function () {
        SG.api('GET', '/api/me/addresses').then(function (data) {
            var list = (data && data.addresses) || [];
            var html = '';
            if (!list.length) html = '<div class="sg-empty">还没有收货地址</div>';
            else {
                html = '<div class="sg-list">';
                list.forEach(function (a) {
                    html += '<div class="sg-item' + (a.is_default ? ' sg-item-active' : '') + '"><div class="sg-item-main">' +
                        '<div class="sg-item-title">' + SG.esc(a.label || '地址') + (a.is_default ? ' · 默认' : '') + '</div>' +
                        '<div class="sg-item-sub">' + SG.esc(a.contact || '') + ' ' + SG.esc(a.phone || '') + '<br>' + SG.esc(a.detail || '') + '</div>' +
                        '</div></div>';
                });
                html += '</div><p style="margin-top:10px" class="muted">到店自提订单无需配送，可在这里维护常用收货信息。</p>';
            }
            SG.openSheet({ title: '我的地址', html: html });
        }).catch(function (err) { SG.toast(err.message || '地址加载失败', 'error'); });
    });

    /* 优惠券（券包） */
    bindService('优惠券', function () {
        SG.api('GET', '/api/me/coupons').then(function (data) {
            var wallet = (data && data.wallet) || [];
            var html = '';
            if (!wallet.length) html = '<div class="sg-empty">卡包里还没有优惠券</div>';
            else {
                html = '<div class="sg-list">';
                wallet.forEach(function (w) {
                    html += '<div class="sg-item' + (w.eligible ? '' : ' sg-item-off') + '"><div class="sg-item-main">' +
                        '<div class="sg-item-title">' + SG.esc(w.title) + '</div>' +
                        '<div class="sg-item-sub">' + SG.esc(w.description || '') + (w.min_order_fmt && w.min_order_fmt !== '0' ? ' · 满' + SG.esc(w.min_order_fmt) + '元可用' : ' · 无门槛') + '<br>有效期至 ' + SG.esc(w.valid_until || '') + '</div>' +
                        '</div><div class="sg-item-right">' + (w.eligible ? '−¥' + SG.esc(w.discount_fmt) + '<small>本单可减</small>' : '本单暂不可用') + '</div></div>';
                });
                html += '</div>';
            }
            SG.openSheet({ title: '优惠券', html: html });
        }).catch(function (err) { SG.toast(err.message || '券包加载失败', 'error'); });
    });

    /* 设置 */
    function openSettings() {
        var html = '<div class="sg-list">' +
            '<div class="sg-item" data-act="brand"><div class="sg-item-main"><div class="sg-item-title">品牌图标与设计规范</div><div class="sg-item-sub">拾光咖啡 App Icon 展示</div></div><div class="sg-item-right">查看 ›</div></div>' +
            '<div class="sg-item" data-act="ai"><div class="sg-item-main"><div class="sg-item-title">✦ AI 咖啡顾问</div><div class="sg-item-sub">一句话，帮你挑今天这杯</div></div><div class="sg-item-right">体验 ›</div></div>' +
            '<div class="sg-item" data-act="about"><div class="sg-item-main"><div class="sg-item-title">关于拾光咖啡</div><div class="sg-item-sub">一盎咖啡 · 一段拾光</div></div><div class="sg-item-right">›</div></div>' +
            '<div class="sg-item" data-act="logout"><div class="sg-item-main"><div class="sg-item-title" style="color:#C0763C">退出登录</div><div class="sg-item-sub">当前账号：' + SG.esc(me.nickname || '') + '（' + SG.esc(me.masked_phone || me.phone || '') + '）</div></div></div>' +
            '</div>';
        SG.openSheet({
            title: '设置',
            html: html,
            mount: function (body) {
                SG.qa('.sg-item', body).forEach(function (item) {
                    item.style.cursor = 'pointer';
                    item.addEventListener('click', function () {
                        var act = item.getAttribute('data-act');
                        if (act === 'brand') { SG.closeSheet(); SG.go('/launch-icon'); }
                        else if (act === 'ai') {
                            SG.closeSheet();
                            setTimeout(function () { SG.advisorSheet(); }, 260);
                        }
                        else if (act === 'about') {
                            SG.closeSheet();
                            setTimeout(function () {
                                SG.openSheet({ title: '关于拾光咖啡', html: '<div style="text-align:center;padding:14px 0 6px"><img src="/assets/xd/ca507d31d7a6bef27f3b52056fc55cfc.jpg" alt="" style="display:none"><div class="sg-brand-logo">☕</div><div style="font-size:20px;font-weight:700;margin-top:10px">拾光咖啡</div><div class="muted" style="margin-top:4px">SHIGUANG COFFEE</div><p style="margin-top:14px">一盎咖啡 · 一段拾光</p><p class="muted">到店自提点单演示项目：从 UI 设计稿 1:1 还原前端，再用 Laravel 完成登录、菜单、购物车、优惠券、下单、会员与搜索等全流程。</p></div>' });
                            }, 220);
                        } else if (act === 'logout') {
                            SG.closeSheet();
                            setTimeout(function () {
                                SG.confirm('退出登录', '确定要退出当前账号吗？', { ok: '退出' }).then(function (yes) {
                                    if (!yes) return;
                                    SG.api('POST', '/api/auth/logout', {}).then(function (data) {
                                        SG.go((data && data.redirect) || '/login');
                                    }).catch(function (err) { SG.toast(err.message || '退出失败', 'error'); });
                                });
                            }, 220);
                        }
                    });
                });
            }
        });
    }
    bindService('设置', openSettings);
    SG.tap(SG.one('settings'), openSettings);

    /* 积分/券/收藏数字也可点 */
    SG.tap([SG.one('stat-积分'), SG.one('stat-label-积分')], function () { SG.go('/member'); });
    SG.tap([SG.one('stat-优惠券'), SG.one('stat-label-优惠券')], function () { SG.go('/orders?tab=all'); });

    SG.tabbar();
})();
