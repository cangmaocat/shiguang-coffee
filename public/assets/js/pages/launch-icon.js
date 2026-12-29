/* 品牌图标页：展示 App Icon 设计规范；点击图标或品牌名返回「我的」 */
(function () {
    function leave() {
        if (window.history.length > 1) window.history.back(); else SG.go('/profile');
    }
    ['title', 'name', 'name-en', 'icon-big', 'icon-96', 'icon-72', 'icon-48'].forEach(function (n) {
        SG.tap(SG.one(n), leave);
    });
    var sizes = { '96': '96 × 96 px · 桌面图标', '72': '72 × 72 px · 快捷入口', '48': '48 × 48 px · 小尺寸角标' };
    ['96', '72', '48'].forEach(function (s) {
        SG.tap(SG.one('icon-' + s), function (e) {
            e.stopPropagation();
            SG.toast(sizes[s]);
        });
    });
})();
