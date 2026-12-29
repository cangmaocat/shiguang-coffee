/* 购物车：动态商品行、数量增减、编辑删除、优惠券、备注、加购推荐 */
(function () {
    var boot = SG.boot || {};
    var cart = boot.cart;
    if (!cart) return;
    var root = SG.root;
    var editing = false;
    var busy = false;
    var staticRowKs = [];
    for (var k = 12; k <= 38; k++) staticRowKs.push(k);
    var summaryKs = [];
    for (k = 39; k <= 70; k++) summaryKs.push(k);

    /* 隐藏设计稿中的静态商品行，改用真实数据渲染 */
    staticRowKs.forEach(function (kk) { var el = SG.byK(kk, root); if (el) el.style.display = 'none'; });
    SG.qa('[data-name^="cart-"], [data-name^="sum-"], [data-name^="addon-"]', root).forEach(function (el) {
        var n = el.getAttribute('data-name') || '';
        if (/^cart-/.test(n)) el.style.display = 'none';
    });

    /* 优惠券/备注值右对齐，避免长文案溢出 */
    var couponVal = SG.one('coupon-val');
    if (couponVal) { couponVal.style.left = '214px'; couponVal.style.width = '106px'; couponVal.style.textAlign = 'right'; couponVal.style.whiteSpace = 'nowrap'; }
    var noteVal = SG.one('note-val');
    if (noteVal) { noteVal.style.left = '183px'; noteVal.style.width = '147px'; noteVal.style.textAlign = 'right'; noteVal.style.whiteSpace = 'nowrap'; noteVal.style.overflow = 'hidden'; noteVal.style.textOverflow = 'ellipsis'; }

    var list = document.createElement('div');
    list.className = 'sg-cart-list';
    root.appendChild(list);

    var empty = document.createElement('div');
    empty.className = 'sg-cart-emptybox';
    root.appendChild(empty);

    var editEl = SG.one('edit');

    function minusSvg() {
        return '<svg viewBox="5 11 14 2" width="8" height="2" aria-hidden="true"><path d="M19 13H5v-2h14z" fill="rgba(36,22,17,1)"/></svg>';
    }
    function plusSvg() {
        return '<svg viewBox="0 0 20 20" width="9" height="9" aria-hidden="true"><path d="M11 9V4H9v5H4v2h5v5h2v-5h5V9h-5z" fill="rgba(36,22,17,1)"/></svg>';
    }

    function renderList() {
        var items = cart.items || [];
        if (!items.length) { list.innerHTML = ''; return; }
        list.innerHTML = items.map(function (it) {
            return '<div class="sg-cart-item" data-id="' + Number(it.id) + '">' +
                '<div class="sg-cart-photo" style="background-image:url(\'' + SG.esc(it.image) + '\')"></div>' +
                '<div class="sg-cart-main">' +
                '<div class="sg-cart-name">' + SG.esc(it.name) + '</div>' +
                '<div class="sg-cart-opts">' + SG.esc(it.spec_text || '') + '</div>' +
                '<div class="sg-cart-price"><span class="sg-yen">¥</span>' + SG.money(it.unit_price) + '</div>' +
                '</div>' +
                (editing
                    ? '<button type="button" class="sg-cart-del" data-act="del">删除</button>'
                    : '<div class="sg-cart-stepper">' +
                        '<button type="button" class="sg-step sg-step-minus" data-act="minus" aria-label="减少数量">' + minusSvg() + '</button>' +
                        '<span class="sg-step-num">' + Number(it.qty) + '</span>' +
                        '<button type="button" class="sg-step sg-step-plus" data-act="plus" aria-label="增加数量">' + plusSvg() + '</button>' +
                    '</div>') +
                '</div>';
        }).join('');

        SG.qa('.sg-cart-item', list).forEach(function (row) {
            var id = Number(row.getAttribute('data-id'));
            var it = items.filter(function (x) { return Number(x.id) === id; })[0];
            if (!it) return;
            var open = function () { SG.go('/product/' + it.product_id); };
            row.querySelector('.sg-cart-photo').addEventListener('click', open);
            row.querySelector('.sg-cart-name').addEventListener('click', open);
            row.querySelector('.sg-cart-opts').addEventListener('click', open);
            row.querySelectorAll('[data-act]').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    if (busy) return;
                    var act = btn.getAttribute('data-act');
                    if (act === 'plus') changeQty(it, it.qty + 1, btn);
                    else if (act === 'minus') {
                        if (it.qty <= 1) removeItem(it, btn);
                        else changeQty(it, it.qty - 1, btn);
                    } else if (act === 'del') removeItem(it, btn);
                });
            });
        });
    }

    function renderAddons() {
        var addons = cart.addons || [];
        /* 两张加购卡：k54(黄油可颂) k60(芝士蛋糕)，未使用的隐藏 */
        var cards = [54, 60];
        cards.forEach(function (ck, idx) {
            var a = addons[idx];
            var card = SG.byK(ck, root);
            var photo = card ? card.nextElementSibling : null;
            var els = [];
            if (card) {
                var n = card.nextElementSibling;
                while (n && els.length < 6) { els.push(n); n = n.nextElementSibling; }
            }
            if (!a) {
                if (card) card.style.display = 'none';
                els.forEach(function (e) { e.style.display = 'none'; });
                return;
            }
            if (card) card.style.display = (cart.items || []).length ? '' : 'none';
            els.forEach(function (e) { e.style.display = (cart.items || []).length ? '' : 'none'; });
            var addBtn = SG.one('addon-plus-' + a.name);
            var add = function (e) {
                e.stopPropagation();
                if (busy) return;
                busy = true;
                SG.api('POST', '/api/cart/items', { product_id: a.id, qty: 1, options: {} }).then(function () {
                    return SG.api('GET', '/api/cart');
                }).then(function (fresh) {
                    busy = false;
                    apply(fresh);
                    SG.toast('已加入购物车');
                }).catch(function (err) { busy = false; SG.toast(err.message || '加购失败', 'error'); });
            };
            if (photo && a.image) {
                photo.style.backgroundImage = 'url("' + a.image + '")';
                photo.style.backgroundSize = 'cover'; photo.style.backgroundPosition = 'center';
                photo.addEventListener('click', function () { SG.go('/product/' + a.id); });
            }
            var nameEl = SG.one('addon-name-' + a.name);
            if (nameEl) nameEl.addEventListener('click', function () { SG.go('/product/' + a.id); });
            if (addBtn) addBtn.addEventListener('click', add);
        });
    }

    function apply(fresh) {
        if (!fresh) return;
        cart = fresh;
        SG.boot.cart = fresh;
        paint();
    }

    function refresh() {
        return SG.api('GET', '/api/cart').then(function (fresh) { apply(fresh); }).catch(function (err) { SG.toast(err.message || '刷新失败', 'error'); });
    }

    function changeQty(it, qty, btn) {
        if (busy) return;
        busy = true;
        if (btn) btn.classList.add('sg-busy');
        SG.api('POST', '/api/cart/items/' + it.id, { qty: qty }).then(refresh).then(function () { busy = false; })
            .catch(function (err) { busy = false; SG.toast(err.message || '修改失败', 'error'); });
    }

    function removeItem(it, btn) {
        SG.confirm('移出购物车', '确定要把「' + it.name + '」从购物车移除吗？', { ok: '移除' }).then(function (yes) {
            if (!yes || busy) return;
            busy = true;
            SG.api('DELETE', '/api/cart/items/' + it.id).then(function () {
                return SG.api('GET', '/api/cart');
            }).then(function (fresh) { busy = false; apply(fresh); SG.toast('已移除'); })
                .catch(function (err) { busy = false; SG.toast(err.message || '删除失败', 'error'); });
        });
    }

    function paint() {
        var items = cart.items || [];
        var hasItems = items.length > 0;

        /* 空态 */
        staticRowKs.forEach(function (kk) { var el = SG.byK(kk, root); if (el) el.style.display = kk >= 12 && kk <= 38 ? (hasItems ? '' : 'none') : (hasItems ? '' : 'none'); });
        SG.qa('[data-name^="cart-"]', root).forEach(function (el) { el.style.display = 'none'; });
        summaryKs.forEach(function (kk) { var el = SG.byK(kk, root); if (el) el.style.display = hasItems ? '' : 'none'; });
        /* 上面循环里 12..38 已被设为 none，这里再统一修正 */
        [39, 40, 41, 42, 43, 44, 45, 46, 47, 48, 49, 50, 51, 52, 53, 54, 55, 56, 57, 58, 59, 60, 61, 62, 63, 64, 65, 66, 67, 68, 69, 70].forEach(function (kk) {
            var el = SG.byK(kk, root);
            if (el) el.style.display = hasItems ? '' : 'none';
        });

        if (!hasItems) {
            empty.innerHTML = '<div class="sg-empty"><strong>购物车还是空的</strong>去挑一杯今天的咖啡吧' +
                '<div style="margin-top:16px"><button type="button" class="sg-btn" id="sg-cart-go">去逛逛</button></div></div>';
            empty.style.display = '';
            var go = document.getElementById('sg-cart-go');
            if (go) go.addEventListener('click', function () { SG.go('/menu'); });
            if (editEl) editEl.style.display = 'none';
            list.style.display = 'none';
            renderAddons();
            return;
        }
        empty.style.display = 'none';
        empty.innerHTML = '';
        list.style.display = '';
        if (editEl) { editEl.style.display = ''; editEl.textContent = editing ? '完成' : '编辑'; }

        renderList();
        renderAddons();

        /* 汇总 */
        SG.set('sum-v-商品小计', '¥' + SG.money(cart.subtotal));
        SG.set('sum-v-优惠', cart.discount > 0 ? '−¥' + SG.money(cart.discount) : '¥0');
        SG.set('sum-v-打包费', '¥' + SG.money(cart.packing_fee));
        if (couponVal) {
            if (cart.discount > 0) { couponVal.textContent = '已减 ¥' + SG.money(cart.discount); couponVal.style.color = 'rgba(192,118,60,1)'; }
            else if (cart.coupon_mode === 'none') { couponVal.textContent = '未使用'; couponVal.style.color = 'rgba(140,122,107,1)'; }
            else if ((cart.wallet || []).some(function (w) { return w.eligible; })) { couponVal.textContent = '有可用券'; couponVal.style.color = 'rgba(192,118,60,1)'; }
            else { couponVal.textContent = '暂无可用'; couponVal.style.color = 'rgba(140,122,107,1)'; }
        }
        if (noteVal) {
            var note = cart.note || '';
            noteVal.textContent = note || '添加备注';
            noteVal.style.color = note ? 'rgba(140,122,107,1)' : 'rgba(181,164,150,1)';
        }
        if (SG.byK(70, root)) SG.byK(70, root).textContent = SG.money(cart.total);
    }

    /* 头部 */
    SG.tap([SG.one('back')], function () { SG.go('/home'); });
    if (editEl) {
        SG.tap([editEl], function () {
            editing = !editing;
            paint();
        });
    }

    /* 优惠券行（k39..43）与备注行（k44..45）整行可点 */
    ['card', 'coupon-ic', 'coupon-label', 'coupon-val', 'coupon-chev'].forEach(function (n) { SG.tap(SG.one(n), openCoupon); });
    function openCoupon() {
        if (!(cart.items || []).length) return;
        SG.api('GET', '/api/cart').then(function (fresh) {
            apply(fresh);
            SG.couponSheet(fresh, function (updated) {
                if (updated) apply(updated);
                /* 券模式变更后重新拉取钱包，保证再次打开时仍是完整数据 */
                SG.api('GET', '/api/cart').then(apply).catch(function () {});
            });
        }).catch(function (err) { SG.toast(err.message || '券包加载失败', 'error'); });
    }
    SG.tap([SG.one('note-label'), SG.one('note-val')], function () {
        if (!(cart.items || []).length) return;
        SG.prompt('订单备注', cart.note || '', { placeholder: '口味偏好、餐具需求等（最多 60 字）', maxlength: 60, ok: '保存' }).then(function (val) {
            if (val === null) return;
            SG.api('POST', '/api/cart/note', { note: val }).then(function () {
                return SG.api('GET', '/api/cart');
            }).then(function (fresh) { apply(fresh); SG.toast('备注已保存'); })
                .catch(function (err) { SG.toast(err.message || '保存失败', 'error'); });
        });
    });

    /* 去结算 */
    SG.tap([SG.one('checkout'), SG.one('checkout-label')], function () {
        if (!(cart.items || []).length) { SG.toast('购物车是空的，先选点喜欢的吧'); return; }
        SG.go('/checkout');
    });

    paint();
    /* 进入页面后在后台补全券包数据 */
    if (!cart.wallet) refresh();
})();
