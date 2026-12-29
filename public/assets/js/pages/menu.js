/* 菜单页：分类筛选 + 动态商品列表 + 快捷加购 */
(function () {
    var boot = SG.boot || {};
    var products = boot.products || [];
    var root = SG.root;
    var cat = boot.cat || 'all';
    var series = boot.series || '';
    var CAT_NAMES = { all: '全部', coffee: '咖啡', tea: '茶饮', dessert: '甜点' };

    if (boot.missing) SG.toast('分类筛选没有找到结果，已为你展示全部菜单', 'error');

    /* 标题副文案 */
    SG.set('subtitle', series ? (series + '系列 · ' + products.length + ' 款精选')
        : (cat === 'all' ? '今日烘焙 · ' + products.length + ' 款精选' : CAT_NAMES[cat] + ' · ' + products.length + ' 款精选'));

    /* 分类 chips：用原设计稿「全部」的选中样式与「咖啡」的未选样式做模板 */
    var chips = { all: SG.byK(13), coffee: SG.byK(15), tea: SG.byK(17), dessert: SG.byK(19) };
    var labels = { all: SG.byK(14), coffee: SG.byK(16), tea: SG.byK(18), dessert: SG.byK(20) };
    Object.keys(chips).forEach(function (key) {
        var chip = chips[key], label = labels[key];
        if (!chip) return;
        SG.styleChip(chip, label, key === cat);
        var go = function () { SG.go('/menu?cat=' + key); };
        SG.tap(chip, go);
        SG.tap(label, go);
    });

    /* 隐藏静态列表（原设计稿的 5 个示例商品 + 价格/标签/加号），改用真实数据渲染 */
    SG.qa(':scope > *', root).forEach(function (el) {
        var name = el.getAttribute('data-name') || '';
        var top = parseFloat(el.style.top) || 0;
        if (top < 176) return;
        if (/^(menu-photo-|menu-name-|menu-en-|menu-desc-|menu-tag-|menu-tag-label-|menu-add-|plus-h-|plus-v-)/.test(name)
            || (el.getAttribute('data-type') === 'text' && /^(price-sym|price-val|menu-)/.test(name))) {
            el.style.display = 'none';
        }
    });

    var list = document.createElement('div');
    list.className = 'sg-menu-list';
    root.appendChild(list);

    function plus() {
        return '<span class="sg-plus"><i></i><b></b></span>';
    }

    function render() {
        if (!products.length) {
            list.innerHTML = '<div class="sg-empty"><strong>这个分类暂时没有商品</strong>去其他分类看看吧' +
                '<div style="margin-top:14px"><button type="button" class="sg-btn sg-btn-sm" id="sg-menu-all">查看全部菜单</button></div></div>';
            var all = document.getElementById('sg-menu-all');
            if (all) all.addEventListener('click', function () { SG.go('/menu'); });
            return;
        }
        list.innerHTML = products.map(function (p) {
            return '<div class="sg-menu-row" data-id="' + Number(p.id) + '">' +
                '<div class="sg-menu-photo" style="background-image:url(\'' + SG.esc(p.image) + '\')"></div>' +
                '<div class="sg-menu-main">' +
                '<div class="sg-menu-name">' + SG.esc(p.name) + '</div>' +
                '<div class="sg-menu-en">' + SG.esc(p.name_en || '') + '</div>' +
                '<div class="sg-menu-desc">' + SG.esc(p.short_desc || '') + '</div>' +
                '<div class="sg-menu-price"><span class="sg-yen">¥</span>' + SG.money(p.price) + '</div>' +
                '</div>' +
                (p.tag ? '<span class="sg-menu-tag' + (p.tag === '限定' || p.tag === '新品' ? ' sg-menu-tag-hl' : '') + '">' + SG.esc(p.tag) + '</span>' : '') +
                '<button type="button" class="sg-menu-add" aria-label="加入购物车">' + plus() + '</button>' +
                '</div>';
        }).join('');

        SG.qa('.sg-menu-row', list).forEach(function (row) {
            var id = Number(row.getAttribute('data-id'));
            var p = products.filter(function (x) { return Number(x.id) === id; })[0];
            if (!p) return;
            var open = function () { SG.go('/product/' + p.id); };
            row.querySelector('.sg-menu-photo').addEventListener('click', open);
            row.querySelector('.sg-menu-main').addEventListener('click', open);
            row.querySelector('.sg-menu-add').addEventListener('click', function (e) {
                e.stopPropagation();
                SG.specSheet(p, { qty: 1, goCart: false });
            });
        });
    }
    render();

    SG.tap(SG.one('menu-search'), function () { SG.go('/search'); });
    SG.tap(SG.one('menu-scan'), function () {
        SG.openSheet({
            title: '扫码点单',
            html: '<p>到店后扫描桌角二维码即可快速点单。</p><p class="muted">当前为课程演示环境，未接入真实扫码设备，你可以直接在线选择喜欢的咖啡。</p>',
            mount: function (body) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'sg-btn sg-btn-block';
                btn.textContent = '去选一杯';
                btn.addEventListener('click', function () { SG.closeSheet(); SG.go('/menu'); });
                body.appendChild(btn);
            }
        });
    });

    SG.tabbar();
})();
