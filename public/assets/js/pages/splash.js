/* 启动页：轻触或 2.6s 后进入登录 / 首页。?stay=1 仅用于截图对比，不自动跳转 */
(function () {
    var boot = SG.boot || {};
    var target = boot.auth ? '/home' : '/login';
    var stay = /[?&]stay=1(&|$)/.test(window.location.search);
    var entered = false;
    function enter() {
        if (entered) return;
        entered = true;
        SG.go(target);
    }
    SG.stage.addEventListener('click', enter);
    SG.stage.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') enter(); });
    SG.stage.setAttribute('tabindex', '0');
    document.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') enter(); });
    if (!stay) setTimeout(enter, 2600);
})();
