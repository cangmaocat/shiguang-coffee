/* 会员中心：等级进度、积分、权益说明、积分兑换 */
(function () {
    var boot = SG.boot || {};
    var me = boot.me || {};
    var rewards = boot.rewards || [];
    var root = SG.root;
    var busy = false;

    var REWARD_IMAGES = {
        '燕麦拿铁兑换券': '/assets/xd/9c48604b4cf8af5fc69976962f053297.jpg',
        '黄油可颂兑换券': '/assets/xd/bebcdd36e5d1b5b776be2c924a3a50ff.jpg'
    };
    var REWARD_KEYS = ['燕麦拿铁兑换券', '黄油可颂兑换券'];
    var PERKS = {
        '免配送费': { title: '免配送费', desc: '金卡会员自提到店与外送订单均免除配送费用，让每一杯咖啡都更轻松。' },
        '生日礼': { title: '生日礼', desc: '生日当月到店，可凭会员身份领取专属甜品一份，与拾光一起庆祝特别的一天。' },
        '优先取餐': { title: '优先取餐', desc: '高峰期制作队列优先，凭取餐码到店即取，不必久等。' },
        '专属折扣': { title: '专属折扣', desc: '每月自动发放会员专享折扣券，常喝的咖啡更划算。' }
    };

    function paint() {
        var tier = me.tier || {};
        SG.set('card-name', '拾光' + (tier.name || '金卡'));
        SG.set('points', me.points_fmt != null ? String(me.points_fmt) : String(me.points || 0));
        var p = SG.one('progress');
        if (p) {
            p.style.width = Math.max(0, Math.min(295, Number(tier.progress_width) || 0)) + 'px';
        }
        var nt = SG.one('next-tier');
        var nt2 = SG.one('next-tier2');
        if (tier.next_name) {
            if (nt) nt.textContent = '再消费 ¥' + (tier.remaining != null ? tier.remaining : 0);
            if (nt2) nt2.textContent = '升级' + tier.next_name;
        } else {
            if (nt) nt.textContent = '已达最高等级';
            if (nt2) nt2.textContent = '尊享全部权益';
        }
        var badge = SG.one('badge-text');

        /* 积分兑换卡片 */
        REWARD_KEYS.forEach(function (name, idx) {
            var r = rewards[idx];
            var photo = SG.one('redeem-photo-' + name);
            var title = SG.one('redeem-name-' + name);
            var cost = SG.one('redeem-cost-' + name);
            var btn = SG.one('redeem-btn-' + name);
            /* 整体卡片：card 在 photo 前面两位？通过名称节点向上找静态卡片不方便，逐个节点显隐即可 */
            [photo, title, cost, btn].forEach(function (el, i) {
                if (!el) return;
                if (!r) { el.style.display = 'none'; return; }
                el.style.display = '';
                if (i === 1) el.textContent = r.title;
                if (i === 2) el.textContent = Number(r.points_cost) + ' 积分';
                if (i === 3) { btn.textContent = r.can_redeem ? '兑换' : '不足'; btn.style.color = r.can_redeem ? 'rgba(36,22,17,1)' : 'rgba(181,164,150,1)'; }
            });
            if (photo && r) {
                var img = REWARD_IMAGES[r.title] || REWARD_IMAGES[name];
                if (img) { photo.style.backgroundImage = 'url("' + img + '")'; photo.style.backgroundSize = 'cover'; photo.style.backgroundPosition = 'center'; }
            }
            if (r) {
                var redeem = function (e) { if (e) e.stopPropagation(); doRedeem(r); };
                SG.tap(title, redeem); SG.tap(cost, redeem); SG.tap(btn, redeem);
                SG.tap(photo, function () {
                    SG.openSheet({
                        title: r.title,
                        html: '<p>' + SG.esc(r.description || '') + '</p><p class="muted">兑换所需积分：' + Number(r.points_cost) + ' 积分</p>'
                    });
                });
            }
        });
        if (badge) badge.textContent = (tier.name || '金卡') + '会员';
    }

    function updateMe(data) {
        if (data && data.me) { me = data.me; SG.boot.me = me; }
        if (data && data.rewards) { rewards = data.rewards; SG.boot.rewards = rewards; }
        paint();
    }

    function doRedeem(r) {
        if (busy) return;
        SG.confirm('积分兑换', '使用 ' + Number(r.points_cost) + ' 积分兑换「' + r.title + '」？兑换后的优惠券会放入卡包。', { ok: '确认兑换' }).then(function (yes) {
            if (!yes) return;
            busy = true;
            SG.api('POST', '/api/me/rewards/' + r.id + '/redeem', {}).then(function (data) {
                busy = false;
                updateMe(data);
                SG.toast((data && data.message) || '兑换成功');
            }).catch(function (err) { busy = false; SG.toast(err.message || '兑换失败', 'error'); });
        });
    }

    /* 权益卡片 → 说明 */
    Object.keys(PERKS).forEach(function (name) {
        ['perk-bg-' + name, 'perk-' + name, 'perk-name-' + name, 'perk-desc-' + name].forEach(function (n) {
            SG.tap(SG.one(n), function () {
                SG.openSheet({ title: PERKS[name].title, html: '<p>' + PERKS[name].desc + '</p>' });
            });
        });
    });

    /* 积分规则 */
    SG.tap([SG.one('points'), SG.one('points-label')], function () {
        SG.openSheet({
            title: '积分说明',
            html: '<p>每笔订单支付成功后，按实付金额（取整）累计积分与成长值。</p><p class="muted">成长值达到 300 升级金卡，达到 880 升级黑卡；积分可在本页兑换饮品优惠券。</p>'
        });
    });

    /* 更多兑换：完整列表 */
    SG.tap(SG.one('redeem-more'), function () {
        var html = '<div class="sg-list">' + (rewards.length ? rewards.map(function (r) {
            return '<div class="sg-item"><div class="sg-item-main"><div class="sg-item-title">' + SG.esc(r.title) + '</div>' +
                '<div class="sg-item-sub">' + SG.esc(r.description || '') + '</div></div>' +
                '<div class="sg-item-right">' + Number(r.points_cost) + ' 积分<small>' + (r.can_redeem ? '可兑换' : '积分不足') + '</small></div></div>';
        }).join('') : '<div class="sg-empty">暂无可兑换权益</div>') + '</div>';
        SG.openSheet({ title: '积分兑换', html: html });
    });

    SG.tap(SG.one('back'), function () { SG.go('/profile'); });

    paint();
})();
