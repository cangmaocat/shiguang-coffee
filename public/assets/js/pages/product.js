/* 商品详情：实时规格/温度/甜度选价、数量、加入购物车、收藏 */
(function () {
    var boot = SG.boot || {};
    var p = boot.product;
    if (!p) return;
    var init = boot.init || {};
    var GROUPS = ['cup', 'temp', 'sugar'];
    var state = {
        cup: init.cup || (p.defaults || {}).cup,
        temp: init.temp || (p.defaults || {}).temp,
        sugar: init.sugar || (p.defaults || {}).sugar
    };
    var qty = 1;
    var root = SG.root;

    /* 主图与基础信息 */
    var hero = SG.one('hero');
    if (hero && p.image) {
        hero.style.backgroundImage = 'url("' + p.image + '")';
        hero.style.backgroundSize = 'cover';
        hero.style.backgroundPosition = 'center';
    }
    SG.set('title', p.name);
    SG.set('title-en', p.name_en || '');
    SG.set('desc', p.description || p.short_desc || '');
    SG.set('score', p.rating ? Number(p.rating).toFixed(1) : '4.8');
    SG.set('count', '(' + (p.rating_count || 0) + ')');

    /* 返回 */
    SG.tap([SG.one('back-circle'), SG.one('back')], function () {
        if (window.history.length > 1) window.history.back(); else SG.go('/home');
    });

    /* 规格选项挂载 */
    var OPT_KEYS = {
        cup: { k: [27, 29, 31], l: [28, 30, 32] },
        temp: { k: [34, 36], l: [35, 37] },
        sugar: { k: [39, 41, 43], l: [40, 42, 44] }
    };
    var TITLE_KEYS = { cup: [26], temp: [33], sugar: [38] };
    var selectedCss = {}, idleCss = {}, selectedLabelCss = {}, idleLabelCss = {};

    function isDark(el) {
        if (!el) return false;
        var bg = (el.style.backgroundColor || el.style.background || '').replace(/\s+/g, '');
        return bg.indexOf('36,22,17') >= 0 || bg.indexOf('#241611') >= 0 || bg.indexOf('#1d110b') >= 0;
    }
    function captureChipStyle() {
        // 从当前片段（product 或 product-large）里实际选中的那颗 chip 读取选中/未选两种样式模板
        ['cup', 'temp', 'sugar'].forEach(function (g) {
            var group = p.options[g] || [];
            var ck = OPT_KEYS[g].k, lk = OPT_KEYS[g].l;
            var sel = -1, idle = -1;
            for (var i = 0; i < group.length; i++) {
                var chip = SG.byK(ck[i], root);
                if (isDark(chip)) { if (sel < 0) sel = i; }
                else if (idle < 0) idle = i;
            }
            if (sel < 0) sel = 0;
            if (idle < 0) idle = sel === 0 && group.length > 1 ? 1 : 0;
            var sc = SG.byK(ck[sel], root), ic = SG.byK(ck[idle], root);
            var sl = SG.byK(lk[sel], root), il = SG.byK(lk[idle], root);
            selectedCss[g] = sc ? sc.style.cssText : '';
            idleCss[g] = ic ? ic.style.cssText : '';
            selectedLabelCss[g] = sl ? sl.style.cssText : '';
            idleLabelCss[g] = il ? il.style.cssText : '';
        });
    }
    captureChipStyle();

    function applyGroup(g) {
        var group = p.options[g] || [];
        var title = SG.byK(TITLE_KEYS[g][0], root);
        if (title) title.style.display = group.length ? '' : 'none';
        var ck = OPT_KEYS[g].k, lk = OPT_KEYS[g].l;
        for (var i = 0; i < Math.max(ck.length, 2); i++) {
            var chip = SG.byK(ck[i], root);
            var label = SG.byK(lk[i], root);
            var opt = group[i];
            if (!chip) continue;
            if (!opt) {
                chip.style.display = 'none';
                if (label) label.style.display = 'none';
                continue;
            }
            chip.style.display = '';
            if (label) label.style.display = '';
            var active = String(state[g]) === String(opt.key);
            /* 只切换视觉样式，绝不克隆含 left/top 的 cssText，否则多颗 chip 会叠在模板坐标 */
            SG.styleChip(chip, label, active);
            if (label) {
                label.textContent = opt.label;
            }
            (function (ch, lb, key, groupKey) {
                var pick = function (e) {
                    e.stopPropagation();
                    if (String(state[groupKey]) === String(key)) return;
                    state[groupKey] = key;
                    applyGroup(groupKey);
                    paintPrice();
                };
                SG.tap(ch, pick);
                SG.tap(lb, pick);
            })(chip, label, opt.key, g);
        }
    }
    GROUPS.forEach(applyGroup);

    /* 价格与温度标注 */
    function paintPrice() {
        SG.set('price-val', SG.money(SG.unitPrice(p, state)));
        if (p.is_drink) {
            var tempLabel = '';
            (p.options.temp || []).forEach(function (o) { if (String(o.key) === String(state.temp)) tempLabel = o.label; });
            var cn = SG.one('title-cn');
            if (cn) {
                cn.textContent = '· ' + tempLabel;
                cn.style.display = tempLabel ? '' : 'none';
            }
        } else {
            var cn2 = SG.one('title-cn');
            if (cn2) cn2.style.display = 'none';
        }
    }
    paintPrice();

    /* 数量 */
    function paintQty() {
        SG.set('qty-num', String(qty));
    }
    SG.tap(SG.one('qty-minus'), function (e) {
        e.stopPropagation();
        if (qty > 1) { qty--; paintQty(); }
        else SG.toast('最少 1 件');
    });
    SG.tap(SG.one('qty-plus'), function (e) {
        e.stopPropagation();
        if (qty < 99) { qty++; paintQty(); }
        else SG.toast('单次最多 99 件');
    });
    SG.tap(SG.one('qty'), function (e) { e.stopPropagation(); });

    /* 加入购物车 */
    SG.tap([SG.one('add-cart'), SG.one('add-cart-label')], function () {
        var btn = SG.one('add-cart');
        if (btn && btn.classList.contains('sg-busy')) return;
        if (btn) btn.classList.add('sg-busy');
        var payload = {
            product_id: p.id,
            qty: qty,
            options: p.is_drink ? { cup: state.cup, temp: state.temp, sugar: state.sugar } : {}
        };
        SG.api('POST', '/api/cart/items', payload).then(function () {
            SG.go('/cart');
        }).catch(function (err) {
            if (btn) btn.classList.remove('sg-busy');
            SG.toast(err.message || '加入购物车失败', 'error');
        });
    });

    /* 收藏 */
    var favSvg = SG.one('fav');
    function paintFav() {
        if (!favSvg) return;
        var path = favSvg.querySelector('path');
        if (path) path.setAttribute('fill', p.is_favorite ? '#C0763C' : 'rgba(36,22,17,1)');
    }
    paintFav();
    SG.tap([SG.one('fav')], function (e) {
        if (e) e.stopPropagation();
        if (favSvg && favSvg.classList.contains('sg-busy')) return;
        if (favSvg) favSvg.classList.add('sg-busy');
        SG.api('POST', '/api/products/' + p.id + '/favorite', {}).then(function (data) {
            if (favSvg) favSvg.classList.remove('sg-busy');
            p.is_favorite = !!data.favorite;
            paintFav();
            if (p.is_favorite) SG.showFavToast();
            else SG.toast('已取消收藏');
            if (SG.boot.me) SG.boot.me.favorites_count = data.favorites_count;
        }).catch(function (err) {
            if (favSvg) favSvg.classList.remove('sg-busy');
            SG.toast(err.message || '操作失败', 'error');
        });
    });

    /* 直接打开叠层（用于从旧链接或测试访问 /product/1?overlay=spec|fav） */
    if (boot.overlay === 'spec') {
        setTimeout(function () {
            SG.specSheet(p, { qty: qty, goCart: true, initial: state });
        }, 60);
    } else if (boot.overlay === 'fav') {
        setTimeout(function () { SG.showFavToast(); }, 60);
    }
})();
