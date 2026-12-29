/* 确认订单：取餐时间、商品清单、备注、优惠券、发票、支付方式、提交订单 */
(function () {
    var boot = SG.boot || {};
    var cart = boot.cart;
    var store = boot.store || {};
    if (!cart) return;
    if (!(cart.items || []).length) { SG.go('/cart'); return; }
    var root = SG.root;
    var state = {
        pickup: cart.default_pickup_slot || (cart.pickup_slots || [])[0] || '10:45',
        payment: (cart.payment_methods || [])[0] ? cart.payment_methods[0].key : 'wechat'
    };
    var busy = false;

    function rightAlign(el, right, width, top) {
        if (!el) return;
        el.style.left = (right - width) + 'px';
        el.style.width = width + 'px';
        el.style.top = (top != null ? top : parseFloat(el.style.top)) + 'px';
        el.style.textAlign = 'right';
        el.style.whiteSpace = 'nowrap';
        el.style.overflow = 'hidden';
        el.style.textOverflow = 'ellipsis';
    }

    /* 门店卡片 */
    SG.set('store-name', store.name || '拾光咖啡 · 万象城店');
    SG.set('store-addr', store.address || '湖滨路 88 号 L1-12');
    SG.set('store-meta', [store.distance_text, store.hours_text].filter(Boolean).join(' · '));
    var storePhoto = SG.one('store-photo');
    if (storePhoto && store.image) { storePhoto.style.backgroundImage = 'url("' + store.image + '")'; storePhoto.style.backgroundSize = 'cover'; storePhoto.style.backgroundPosition = 'center'; }

    /* 隐藏静态商品行，改用真实购物车数据 */
    SG.qa('[data-name^="line-"]', root).forEach(function (el) { el.style.display = 'none'; });
    var list = document.createElement('div');
    list.className = 'sg-checkout-list';
    root.appendChild(list);

    function renderList() {
        var items = cart.items || [];
        SG.set('list-count', '共 ' + (cart.item_count || 0) + ' 件');
        list.innerHTML = items.map(function (it) {
            return '<div class="sg-checkout-line" data-id="' + Number(it.id) + '">' +
                '<div class="sg-checkout-name"><span>' + SG.esc(it.name) + '</span><span class="sg-checkout-qty">×' + Number(it.qty) + '</span></div>' +
                '<div class="sg-checkout-opts">' + SG.esc(it.spec_text || '') + '</div>' +
                '<div class="sg-checkout-price">¥' + SG.money(it.subtotal) + '</div>' +
                '</div>';
        }).join('');
    }

    /* 取餐时间 chips */
    var slots = (cart.pickup_slots || []).slice(0, 3);
    var chipKs = [17, 19, 21], labelKs = [18, 20, 22];
    if (slots.indexOf(state.pickup) < 0) state.pickup = slots[0] || state.pickup;
    function paintSlots() {
        chipKs.forEach(function (ck, i) {
            var chip = SG.byK(ck, root), label = SG.byK(labelKs[i], root);
            var slot = slots[i];
            if (!chip) return;
            if (!slot) { chip.style.display = 'none'; if (label) label.style.display = 'none'; return; }
            var active = slot === state.pickup;
            SG.styleChip(chip, label, active);
            if (label) label.textContent = slot;
            var pick = function () { if (busy) return; state.pickup = slot; paintSlots(); };
            SG.tap(chip, pick); SG.tap(label, pick);
        });
    }
    paintSlots();

    /* 支付方式 */
    var methodNodes = [
        { key: 'wechat', label: '微信支付', labelK: 45, radioK: 46 },
        { key: 'alipay', label: '支付宝', labelK: 49, radioK: 50 },
        { key: 'balance', label: '余额支付', labelK: 52, radioK: 53 }
    ];
    var checkEl = SG.byK(47, root);
    var checkHtml = checkEl ? checkEl.outerHTML : '';
    (function extraChecks() {
        // 设计稿只给了微信支付的勾；为其他支付方式复制一份，位置在 paintPayment 中同步
        if (!checkHtml) return;
        methodNodes.forEach(function (m) {
            if (m.key === 'wechat') return;
            var tmp = document.createElement('div');
            tmp.innerHTML = checkHtml;
            var svg = tmp.firstElementChild;
            if (svg) { svg.setAttribute('data-k', 'sg-check-' + m.key); root.appendChild(svg); }
        });
    })();

    function paintPayment() {
        methodNodes.forEach(function (m) {
            var labelEl = SG.byK(m.labelK, root), radio = SG.byK(m.radioK, root);
            var active = state.payment === m.key;
            if (radio) {
                radio.style.background = active ? 'rgba(192,118,60,1)' : 'transparent';
                radio.style.border = active ? 'none' : '1.2px solid rgba(216,200,182,1)';
                radio.style.boxSizing = 'border-box';
            }
            if (labelEl) {
                labelEl.style.color = active ? 'rgba(36,22,17,1)' : 'rgba(140,122,107,1)';
                labelEl.style.fontWeight = active ? '600' : '400';
            }
            var check = m.key === 'wechat' ? checkEl : root.querySelector('[data-k="sg-check-' + m.key + '"]');
            if (check) {
                check.style.display = active ? '' : 'none';
                if (radio) {
                    check.style.left = (parseFloat(radio.style.left) + 4.25) + 'px';
                    check.style.top = (parseFloat(radio.style.top) + 5.295) + 'px';
                    check.style.pointerEvents = 'none';
                }
            }
            var pick = function () { if (busy) return; state.payment = m.key; paintPayment(); };
            SG.tap(labelEl, pick);
            SG.tap(radio, pick);
        });
    }
    paintPayment();

    /* 同步显示金额 */
    function paintSummary() {
        SG.set('price-val', SG.money(cart.total));
        SG.set('list-count', '共 ' + (cart.item_count || 0) + ' 件');
        var cv = SG.one('coupon-val');
        if (cv) {
            rightAlign(cv, 331, 150, 462.1);
            if (cart.discount > 0) { cv.textContent = '已减 ¥' + SG.money(cart.discount); cv.style.color = 'rgba(192,118,60,1)'; }
            else if (cart.coupon_mode === 'none') { cv.textContent = '未使用'; cv.style.color = 'rgba(140,122,107,1)'; }
            else { cv.textContent = '暂无可用'; cv.style.color = 'rgba(140,122,107,1)'; }
        }
        var nv = SG.one('note-val');
        if (nv) {
            rightAlign(nv, 331, 175, 418.1);
            nv.textContent = cart.note || '添加备注';
            nv.style.color = cart.note ? 'rgba(140,122,107,1)' : 'rgba(181,164,150,1)';
        }
        var iv = SG.one('invoice-val');
        if (iv) {
            rightAlign(iv, 326, 160, 512.1);
            iv.textContent = cart.invoice_title || '不开发票';
            iv.style.color = 'rgba(140,122,107,1)';
        }
        renderList();
    }

    function refresh() {
        return SG.api('GET', '/api/cart').then(function (fresh) {
            if (!(fresh.items || []).length) { SG.go('/cart'); return; }
            cart = fresh; SG.boot.cart = fresh;
            if ((cart.pickup_slots || []).indexOf(state.pickup) < 0) state.pickup = cart.default_pickup_slot || '';
            paintSlots(); paintSummary();
        });
    }

    paintSummary();

    /* 头部 */
    SG.tap(SG.one('back'), function () { SG.go('/cart'); });

    /* 备注 */
    SG.tap([SG.one('note-label'), SG.one('note-val')], function () {
        SG.prompt('订单备注', cart.note || '', { placeholder: '口味偏好、餐具需求等（最多 60 字）', maxlength: 60, ok: '保存' }).then(function (val) {
            if (val === null) return;
            SG.api('POST', '/api/cart/note', { note: val }).then(refresh)
                .catch(function (err) { SG.toast(err.message || '保存失败', 'error'); });
        });
    });

    /* 优惠券 */
    function openCoupon() {
        SG.api('GET', '/api/cart').then(function (fresh) {
            cart = fresh;
            SG.couponSheet(fresh, function () { refresh(); });
        }).catch(function (err) { SG.toast(err.message || '券包加载失败', 'error'); });
    }
    ['coupon-label', 'coupon-val', 'coupon-chev'].forEach(function (n) { SG.tap(SG.one(n), openCoupon); });

    /* 发票 */
    SG.tap([SG.one('invoice-label'), SG.one('invoice-val'), SG.one('invoice-chev')], function () {
        SG.prompt('发票抬头', cart.invoice_title || '', { placeholder: '个人或公司名称，留空表示不开发票', maxlength: 40, ok: '保存' }).then(function (val) {
            if (val === null) return;
            SG.api('POST', '/api/cart/invoice', { invoice_title: val }).then(function () { SG.toast('发票信息已保存'); return refresh(); })
                .catch(function (err) { SG.toast(err.message || '保存失败', 'error'); });
        });
    });

    /* 提交订单 */
    SG.tap([SG.one('submit'), SG.one('submit-label')], function () {
        if (busy) return;
        if (!(cart.items || []).length) { SG.toast('购物车是空的，请重新选择商品', 'error'); return; }
        if (!state.pickup) { SG.toast('请选择取餐时间', 'error'); return; }
        busy = true;
        var btn = SG.one('submit');
        if (btn) btn.classList.add('sg-busy');
        SG.api('POST', '/api/orders', { pickup_time: state.pickup, payment_method: state.payment }).then(function (data) {
            SG.go(data.redirect || ('/payment-success/' + data.order.id));
        }).catch(function (err) {
            busy = false;
            if (btn) btn.classList.remove('sg-busy');
            SG.toast(err.message || '提交订单失败，请稍后再试', 'error');
            refresh().catch(function () {});
        });
    });
})();
