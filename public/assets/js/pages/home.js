/* 首页：问候语 + 搜索入口 + 三张主视觉轮播 + 分类 + 推荐 + 底部导航 */
(function () {
    var boot = SG.boot || {};
    var me = boot.me || {};
    var banners = boot.banners || [];
    var featured = boot.featured || [];

    /* 问候语按时段 + 真实昵称 */
    var h = new Date().getHours();
    var period = h < 11 ? '早上好' : (h < 13 ? '中午好' : (h < 18 ? '下午好' : '晚上好'));
    SG.set('greet', period + '，' + (me.nickname || '朋友'));

    /* 头像 → 我的 */
    var avatar = SG.one('avatar');
    if (avatar) {
        if (me.avatar) {
            avatar.style.backgroundImage = 'url("' + me.avatar + '")';
            avatar.style.backgroundSize = 'cover';
            avatar.style.backgroundPosition = 'center';
        }
        SG.tap(avatar, function () { SG.go('/profile'); });
    }

    /* 搜索入口 */
    ['search', 'search-icon', 'search-hint', 'search-tag', 'search-tag-label'].forEach(function (n) {
        SG.tap(SG.byName(n), function () { SG.go('/search'); });
    });

    /* 主视觉轮播 */
    var root = SG.root;
    var bannerEl = SG.one('banner');
    var kicker = SG.one('banner-kicker');
    var title = SG.one('banner-title');
    var sub = SG.one('banner-sub');
    var current = Math.max(0, Number(boot.initial_slide) || 0);
    var dots = [0, 1, 2, 3, 4].map(function (i) { return SG.one('dot' + i); });
    var activeCss = dots[0] ? dots[0].style.cssText : '';
    var idleCss = dots[1] ? dots[1].style.cssText : '';
    var timer = null;

    // 预加载三帧主视觉：轮播切到第 2/3 帧时不出现占位底色闪烁（弱网/公网访问尤其明显）。
    banners.forEach(function (b) {
        if (b && b.image) { var preload = new Image(); preload.src = b.image; }
    });

    function paintDots() {
        var cx0 = 175.5, step = 12.75;
        dots.forEach(function (dot, i) {
            if (!dot) return;
            if (i >= banners.length) { dot.style.display = 'none'; return; }
            dot.style.display = '';
            dot.style.cssText = (i === current ? activeCss : idleCss);
            var cx = cx0 + i * step;
            dot.style.left = (i === current ? cx - 8 : cx - 2.5) + 'px';
            dot.style.top = '368px';
        });
    }

    function paintSlide() {
        if (!banners.length) return;
        current = (current + banners.length) % banners.length;
        var b = banners[current];
        if (bannerEl && b.image) {
            bannerEl.style.backgroundImage = 'url("' + b.image + '")';
            bannerEl.style.backgroundSize = 'cover';
            bannerEl.style.backgroundPosition = 'center';
        }
        if (kicker) kicker.textContent = b.kicker || '';
        if (title) title.textContent = b.title || '';
        if (sub) sub.textContent = b.subtitle || '';
        paintDots();
    }

    function restart() {
        if (timer) clearInterval(timer);
        if (banners.length > 1) {
            timer = setInterval(function () { current += 1; paintSlide(); }, 4200);
        }
    }

    paintSlide();
    restart();

    dots.forEach(function (dot, i) {
        if (!dot) return;
        SG.tap(dot, function () {
            if (i >= banners.length) return;
            current = i;
            paintSlide();
            restart();
        });
    });
    SG.tap([bannerEl, SG.one('banner-btn'), SG.one('banner-btn-label')], function () {
        var b = banners[current];
        if (b && b.product_id) SG.go('/product/' + b.product_id);
    });

    /* 分类入口 */
    var cats = {
        '拿铁': '/menu?cat=coffee&series=' + encodeURIComponent('拿铁'),
        '美式': '/menu?cat=coffee&series=' + encodeURIComponent('美式'),
        '特调': '/menu?cat=coffee&series=' + encodeURIComponent('特调'),
        '甜点': '/menu?cat=dessert'
    };
    Object.keys(cats).forEach(function (label) {
        var nodes = ['cat-bg-' + label, 'cat-icon-' + label, 'cat-' + label].map(function (n) { return SG.one(n); });
        SG.tap(nodes, function () { SG.go(cats[label]); });
    });
    SG.tap(SG.one('more'), function () { SG.go('/menu'); });

    /* 推荐位（燕麦拿铁 / 黄油可颂） */
    var priceVals = SG.qa(':scope > [data-name="price-val"]', root);
    featured.slice(0, 2).forEach(function (p, idx) {
        if (!p) return;
        var photo = SG.one('prod-photo-' + p.name);
        var name = SG.one('prod-name-' + p.name);
        var desc = SG.one('prod-desc-' + p.name);
        var add = SG.one('prod-add-' + p.name);
        var plusH = SG.one('plus-h-' + p.name);
        var plusV = SG.one('plus-v-' + p.name);
        if (photo && p.image) {
            photo.style.backgroundImage = 'url("' + p.image + '")';
            photo.style.backgroundSize = 'cover';
            photo.style.backgroundPosition = 'center';
        }
        if (name) name.textContent = p.name;
        if (desc) desc.textContent = p.short_desc || '';
        if (priceVals[idx]) priceVals[idx].textContent = SG.money(p.price);

        var toProduct = function () { SG.go('/product/' + p.id); };
        SG.tap([photo, name, desc], toProduct);
        SG.tap([add, plusH, plusV], function (e) {
            e.stopPropagation();
            SG.specSheet(p, { qty: 1, goCart: false });
        });
    });

    SG.tabbar();
})();
