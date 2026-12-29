/* 拾光咖啡 · 端到端功能自测（CDP，无第三方依赖）
 * 前提：php artisan serve --port=8001 已运行；数据库已 migrate:fresh --seed。
 */
const path = require('path');
const fs = require('fs');
const { DatabaseSync } = require('node:sqlite');
const { launch, sleep } = require('./shot.js');

const BASE = 'http://127.0.0.1:8001';
const OUT = path.join(__dirname, '..', 'shiguang-e2e-shots', 'e2e');
const DB_FILE = process.env.SHIGUANG_DB || path.join(__dirname, '..', 'database', 'database.sqlite');
fs.mkdirSync(OUT, { recursive: true });

const results = [];
function ok(name, cond, extra) {
    results.push({ name, pass: !!cond, extra });
    console.log((cond ? 'PASS ' : 'FAIL ') + name + (extra !== undefined ? '  | ' + (typeof extra === 'string' ? extra : JSON.stringify(extra)) : ''));
}
function sql(q) {
    // E2E 针对本机 SQLite 演示库；只用于回拨订单时间，避免真的等待 3 分钟。
    const db = new DatabaseSync(DB_FILE);
    try {
        const query = q.trim();
        if (/^UPDATE\s+orders\s+SET\s+paid_at\s*=\s*DATE_SUB\(NOW\(\),\s*INTERVAL\s+(\d+)\s+MINUTE\)\s+WHERE\s+id\s*=\s*(\d+)/i.test(query)) {
            const [, minutes, id] = query.match(/INTERVAL\s+(\d+)\s+MINUTE\)\s+WHERE\s+id\s*=\s*(\d+)/i);
            const dt = new Date(Date.now() - Number(minutes) * 60 * 1000);
            const pad = (n) => String(n).padStart(2, '0');
            const local = `${dt.getFullYear()}-${pad(dt.getMonth() + 1)}-${pad(dt.getDate())} ${pad(dt.getHours())}:${pad(dt.getMinutes())}:${pad(dt.getSeconds())}`;
            db.prepare('UPDATE orders SET paid_at = ? WHERE id = ?').run(local, Number(id));
            return '';
        }
        const stmt = db.prepare(query);
        if (/^(SELECT|PRAGMA|WITH)\b/i.test(query)) {
            return stmt.all().map((row) => Object.values(row).join('|')).join('\n') + '\n';
        }
        stmt.run();
        return '';
    } finally {
        db.close();
    }
}

(async () => {
    const b = await launch();
    const jsErrors = [];
    const badReqs = [];
    let current = 'boot';
    b.ws.addEventListener('message', ev => {
        const m = JSON.parse(ev.data);
        if (m.method === 'Runtime.exceptionThrown') {
            const d = m.params.exceptionDetails;
            jsErrors.push(current + ' EXCEPTION ' + (d.text || '') + ' ' + (d.exception && d.exception.description ? d.exception.description.split('\n')[0] : ''));
        }
        if (m.method === 'Runtime.consoleAPICalled' && m.params.type === 'error') {
            jsErrors.push(current + ' CONSOLE ' + m.params.args.map(a => a.value || a.description || '').join(' '));
        }
        if (m.method === 'Network.responseReceived' && m.params.response.status >= 400) {
            badReqs.push(current + ' HTTP ' + m.params.response.status + ' ' + m.params.response.url);
        }
    });
    await b.send('Network.enable');
    await b.viewport(375, 812);

    const ev = (expr, ap = false) => b.eval(expr, ap);
    const q = (sel) => JSON.stringify(sel);
    async function waitFor(expr, timeout = 8000) {
        const t0 = Date.now();
        while (Date.now() - t0 < timeout) {
            try { if (await ev(expr)) return true; } catch (e) {}
            await sleep(120);
        }
        return false;
    }
    async function waitPath(part, timeout = 8000) {
        return waitFor(`(location.pathname + location.search).indexOf(${JSON.stringify(part)}) >= 0`, timeout);
    }
    async function click(sel) {
        return ev(`(function(){var el=document.querySelector(${q(sel)}); if(!el) return false; el.dispatchEvent(new MouseEvent('click',{bubbles:true,cancelable:true,view:window})); return true;})()`);
    }
    async function clickName(name) { return click('[data-name="' + name + '"]'); }
    async function txt(sel) { return ev(`(function(){var el=document.querySelector(${q(sel)}); return el ? (el.textContent || '') : null;})()`); }
    async function inputValues() { return ev(`[...document.querySelectorAll('.sg-input')].map(function(e){return e.value})`); }
    async function fill(values) {
        return ev(`(function(){var els=[...document.querySelectorAll('.sg-input')];var vs=${JSON.stringify(values)};els.forEach(function(el,i){if(vs[i]==null)return;el.focus();el.value=vs[i];el.dispatchEvent(new Event('input',{bubbles:true}));el.dispatchEvent(new Event('change',{bubbles:true}));el.blur();});return els.length;})()`);
    }
    async function toast() {
        await sleep(180);
        return ev(`[...document.querySelectorAll('.sg-toast')].map(function(e){return e.textContent}).join('|')`);
    }
    async function api(method, url, body) {
        return ev(`(async function(){ var opt={method:${JSON.stringify(method)},headers:{'Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},credentials:'same-origin'}; if(${body !== undefined ? 'true' : 'false'}){opt.headers['Content-Type']='application/json';opt.body=JSON.stringify(${JSON.stringify(body === undefined ? null : body)});} var r=await fetch(${JSON.stringify(url)},opt); var j=null; try{j=await r.json()}catch(e){} return {status:r.status,body:j}; })()`, true);
    }
    async function waitCart(pred, timeout = 8000) {
        const t0 = Date.now();
        let body = null;
        while (Date.now() - t0 < timeout) {
            try { const r = await api('GET', '/api/cart'); body = r.body; if (pred(body)) return body; } catch (e) {}
            await sleep(150);
        }
        return body || (await api('GET', '/api/cart')).body;
    }
    async function waitSheet(text, timeout = 6000) {
        return waitFor(`(function(){var s=document.querySelector('.sg-sheet'); return !!s && s.textContent.indexOf(${JSON.stringify(text)})>=0})()`, timeout);
    }
    async function shot(name) { await b.shot(path.join(OUT, name + '.png')); }
    async function closeSheet() {
        await ev(`[...document.querySelectorAll('.sg-sheet-close')].forEach(function(e){e.dispatchEvent(new MouseEvent('click',{bubbles:true,cancelable:true,view:window}))}); 1`);
        await sleep(450);
    }

    async function loginDemo() {
        await b.goto(BASE + '/login', 450);
        await fill(['13800138000', 'coffee888']);
        await click('[data-name="login-btn"]');
        await waitPath('/home');
    }

    /* ================= 1. 匿名态：splash / 登录校验 ================= */
    current = 'splash';
    await b.goto(BASE + '/', 250);
    ok('启动页 splash 渲染', await ev(`!!document.querySelector('.xd[data-page="splash"]')`));
    await shot('01-splash');
    await waitPath('/login', 5000);
    ok('启动页自动进入登录页', (await ev('location.pathname')) === '/login');
    await sleep(300);
    await shot('02-login');

    current = 'login';
    await b.goto(BASE + '/home', 300);
    ok('未登录访问 /home 被重定向到 /login', (await ev('location.pathname')) === '/login');

    current = 'login-empty';
    await fill(['', '']);
    await click('[data-name="login-btn"]');
    const emptyToast = await toast();
    ok('空手机号登录被拦截并提示', /手机号|请输入/.test(emptyToast || ''), emptyToast);
    await sleep(2100);

    current = 'login-wrong';
    await fill(['13800138000', 'wrongpass1']);
    await click('[data-name="login-btn"]');
    await waitFor(`(function(){var t=document.querySelector('.sg-toast'); return !!t && /密码|错误|不正确/.test(t.textContent)})()`, 5000);
    ok('错误密码登录失败且停留在登录页', (await ev('location.pathname')) === '/login');
    const wrongToast = await toast();
    ok('错误密码有错误提示', /密码|错误|不正确/.test(wrongToast || ''), wrongToast);
    await sleep(2100);

    current = 'login-ok';
    await fill(['13800138000', 'coffee888']);
    await click('[data-name="login-btn"]');
    const logged = await waitPath('/home');
    ok('演示账号登录成功进入首页', logged);
    await sleep(400);
    await shot('03-home-after-login');
    ok('首页问候语为当前时段且显示昵称', /，晚风$/.test((await txt('[data-name="greet"]')) || ''), await txt('[data-name="greet"]'));

    /* ================= 2. 首页轮播 / 分类 / 快捷加购 ================= */
    current = 'home';
    await b.goto(BASE + '/home-a', 300);
    const t0 = await txt('[data-name="banner-title"]');
    await clickName('dot1');
    await sleep(300);
    const t1 = await txt('[data-name="banner-title"]');
    ok('首页轮播指示点切换 banner 文案', t0 === '桂花燕麦拿铁' && t1 === '黑巧燕麦摩卡', [t0, t1]);
    await shot('04-home-slide-b');
    await click('[data-name="banner-btn"]');
    await waitPath('/product/');
    const bannerPid = await ev('location.pathname');
    ok('banner 按钮跳转到对应商品详情', /^\/product\/\d+$/.test(bannerPid), bannerPid);
    await sleep(200);
    ok('banner B 对应黑巧燕麦摩卡详情', (await txt('[data-name="title"]')) === '黑巧燕麦摩卡', await txt('[data-name="title"]'));

    current = 'home-cat';
    await b.goto(BASE + '/home', 500);
    await click('[data-name="cat-bg-拿铁"]');
    await sleep(600);
    const catUrl = await ev('location.pathname + location.search');
    ok('首页分类「拿铁」跳转菜单并带筛选参数', catUrl.indexOf('/menu') === 0 && decodeURIComponent(catUrl).indexOf('拿铁') >= 0, decodeURIComponent(catUrl));
    const latteNames = await ev(`[...document.querySelectorAll('.sg-menu-name')].map(function(e){return e.textContent})`);
    ok('拿铁分类只显示拿铁系列商品', Array.isArray(latteNames) && latteNames.length >= 2 && latteNames.every(n => n.indexOf('拿铁') >= 0), latteNames);

    current = 'home-add';
    await b.goto(BASE + '/home', 500);
    await click('[data-name="prod-add-燕麦拿铁"]');
    await sleep(350);
    ok('首页推荐位 + 打开规格弹层', await ev(`!!document.querySelector('[data-overlay="spec"]')`));
    const specText = await ev(`document.querySelector('[data-overlay="spec"]').querySelector('[data-k="7"]').textContent`);
    const specPrice = await ev(`document.querySelector('[data-overlay="spec"]').querySelector('[data-k="9"]').textContent`);
    ok('规格弹层默认 中杯·热饮·半糖 ¥32', specText === '中杯 · 热饮 · 半糖' && specPrice === '32', [specText, specPrice]);
    await sleep(200);
    await shot('05-spec-sheet');
    await click('[data-overlay="spec"] [data-k="13"]');
    await sleep(200);
    const specPrice2 = await ev(`document.querySelector('[data-overlay="spec"]').querySelector('[data-k="9"]').textContent`);
    const specBtn2 = await ev(`document.querySelector('[data-overlay="spec"]').querySelector('[data-k="30"]').textContent`);
    ok('弹层选择大杯实时改价 ¥36', specPrice2 === '36' && specBtn2 === '加入购物车 · ¥36', [specPrice2, specBtn2]);
    await click('[data-overlay="spec"] [data-k="29"]');
    await waitFor(`!document.querySelector('[data-overlay="spec"]')`, 6000);
    await waitFor(`!!document.querySelector('.sg-toast')`, 3000);
    const addedToast = await toast();
    let cart = await waitCart(b => b.items[0] && b.items[0].qty === 2, 6000);
    ok('弹层加入购物车成功并关闭', !(await ev(`!!document.querySelector('[data-overlay="spec"]')`)) && /已加入/.test(addedToast || ''), { addedToast, qty: cart.items[0] && cart.items[0].qty });
    ok('加购后购物车燕麦拿铁(大杯热饮半糖)数量为 2', cart.items[0].name === '燕麦拿铁' && cart.items[0].qty === 2 && cart.items[0].spec_text === '大杯 · 热饮 · 半糖', cart.items[0]);

    /* ================= 3. 菜单页 ================= */
    current = 'menu';
    await b.goto(BASE + '/menu', 550);
    const menuRows = await ev(`[...document.querySelectorAll('.sg-menu-row')].map(function(e){return e.querySelector('.sg-menu-name').textContent})`);
    ok('菜单渲染 8 款商品', Array.isArray(menuRows) && menuRows.length === 8, menuRows);
    const scrollable = await ev(`(function(){var l=document.querySelector('.sg-menu-list'); return l ? {sh:l.scrollHeight, ch:l.clientHeight, oy:getComputedStyle(l).overflowY} : null})()`);
    ok('菜单列表可滚动查看剩余商品', scrollable && scrollable.sh > scrollable.ch && scrollable.oy === 'auto', scrollable);
    await ev(`(function(){var l=document.querySelector('.sg-menu-list'); if(l) l.scrollTop = l.scrollHeight; return 1})()`);
    await sleep(250);
    await shot('06-menu-scrolled');
    const chipAll = await ev(`(function(){var es=[...document.querySelectorAll('[data-name="chip-label"]')];var e=es.find(function(x){return x.textContent==='甜点'});if(e){e.dispatchEvent(new MouseEvent('click',{bubbles:true,cancelable:true,view:window}));return true}return false})()`);
    await sleep(650);
    ok('菜单分类「甜点」筛选（2 款）', chipAll && (await ev('location.search')).indexOf('cat=dessert') >= 0 && (await ev(`[...document.querySelectorAll('.sg-menu-row')].length`)) === 2, await ev(`[...document.querySelectorAll('.sg-menu-name')].map(function(e){return e.textContent})`));

    /* ================= 4. 商品详情 ================= */
    current = 'product';
    await b.goto(BASE + '/product/1', 550);
    ok('详情页标题/价格/初始规格正确', (await txt('[data-name="title"]')) === '燕麦拿铁' && (await txt('[data-name="price-val"]')) === '32' && (await txt('[data-name="title-cn"]')).indexOf('热饮') >= 0);
    await click('[data-k="29"]');
    await sleep(220);
    ok('详情页选大杯价格变 ¥36', (await txt('[data-name="price-val"]')) === '36');
    await click('[data-k="36"]');
    await sleep(220);
    ok('详情页选冰饮，标题同步「· 冰饮」', (await txt('[data-name="title-cn"]')) === '· 冰饮');
    await click('[data-k="34"]');
    await sleep(150);
    await click('[data-name="qty-plus"]');
    await sleep(120);
    ok('数量 +1 生效', (await txt('[data-name="qty-num"]')) === '2');
    await click('[data-name="qty-minus"]');
    await sleep(120);
    ok('数量 -1 生效', (await txt('[data-name="qty-num"]')) === '1');
    await click('[data-name="qty-minus"]');
    ok('数量最少为 1 并提示', (await txt('[data-name="qty-num"]')) === '1' && /最少/.test(await toast() || ''));
    await sleep(2100);
    /* 收藏 */
    await clickName('fav');
    await sleep(500);
    let tFav = await toast();
    ok('取消收藏提示', /已取消收藏/.test(tFav || ''), tFav);
    await sleep(2100);
    await clickName('fav');
    await waitFor(`!!document.querySelector('[data-overlay="fav"]')`, 4000);
    const favOverlay = await ev(`(function(){var o=document.querySelector('[data-overlay="fav"]'); return o ? o.textContent : null})()`);
    ok('再次收藏出现「已加入收藏」提示层', typeof favOverlay === 'string' && favOverlay.indexOf('已加入收藏') >= 0, favOverlay);
    await sleep(250);
    await shot('07-favorite-toast');
    await sleep(1700);
    /* 加入购物车 → 跳转购物车 */
    await clickName('add-cart');
    await waitPath('/cart');
    await sleep(500);
    cart = (await api('GET', '/api/cart')).body;
    ok('详情页大杯热饮半糖加购成功（同规格合并 qty=3）', cart.items[0].qty === 3 && cart.subtotal === 150, { qty: cart.items[0].qty, subtotal: cart.subtotal, discount: cart.discount, total: cart.total });
    await shot('08-cart-after-add');

    /* ================= 5. 购物车 ================= */
    current = 'cart';
    const rows0 = await ev(`[...document.querySelectorAll('.sg-cart-item')].map(function(r){return r.querySelector('.sg-cart-name').textContent+'|'+r.querySelector('.sg-step-num').textContent})`);
    ok('购物车渲染 3 行且顺序为 燕麦拿铁/黄油可颂/冰美式', rows0.length === 3 && rows0[0] === '燕麦拿铁|3' && rows0[1] === '黄油可颂|1' && rows0[2] === '冰美式|1', rows0);
    await click('.sg-cart-item .sg-step-minus');
    await waitFor(`(document.querySelector('.sg-cart-item .sg-step-num')||{}).textContent === '2'`);
    await sleep(300);
    await click('.sg-cart-item .sg-step-minus');
    await waitFor(`(document.querySelector('.sg-cart-item .sg-step-num')||{}).textContent === '1'`);
    cart = await waitCart(b => b.items[0] && b.items[0].qty === 1 && b.total === 72);
    await sleep(350);
    ok('购物车减数量到 1 后 小计78 优惠6 合计72', cart.items[0].qty === 1 && cart.subtotal === 78 && cart.discount === 6 && cart.total === 72, { subtotal: cart.subtotal, discount: cart.discount, total: cart.total });
    const totalDom = await ev(`[...document.querySelectorAll('[data-name="price-val"]')].pop().textContent`);
    ok('购物车底部合计显示 72', totalDom === '72', totalDom);
    await clickName('edit');
    await sleep(250);
    ok('编辑模式显示删除按钮', (await ev(`document.querySelectorAll('.sg-cart-del').length`)) === 3);
    await shot('09-cart-edit');
    await clickName('edit');
    await sleep(200);
    /* 加购推荐 芝士蛋糕 */
    await clickName('addon-plus-芝士蛋糕');
    await waitFor(`document.querySelectorAll('.sg-cart-item').length === 4`);
    cart = await waitCart(b => b.items.length === 4 && b.total === 80);
    await sleep(300);
    ok('加购推荐 + 芝士蛋糕（¥22）后 小计100 优惠20 合计80', cart.items.length === 4 && cart.items[3].name === '芝士蛋糕' && cart.subtotal === 100 && cart.discount === 20 && cart.total === 80, { n: cart.items.length, subtotal: cart.subtotal, discount: cart.discount, total: cart.total });
    await shot('10-cart-with-addon');
    /* 删除芝士蛋糕 */
    await clickName('edit');
    await sleep(250);
    await ev(`(function(){var r=[...document.querySelectorAll('.sg-cart-item')].find(function(x){return x.querySelector('.sg-cart-name').textContent==='芝士蛋糕'}); if(r){r.querySelector('.sg-cart-del').dispatchEvent(new MouseEvent('click',{bubbles:true,cancelable:true,view:window})); return true} return false})()`);
    await waitSheet('移出购物车');
    await click('.sg-sheet [data-act="ok"]');
    await waitFor(`document.querySelectorAll('.sg-cart-item').length === 3`);
    cart = await waitCart(b => b.items.length === 3 && b.total === 72);
    await sleep(300);
    ok('编辑模式删除芝士蛋糕后恢复 3 件 ¥72', cart.items.length === 3 && cart.discount === 6 && cart.total === 72, { n: cart.items.length, total: cart.total });
    await clickName('edit');
    await sleep(200);
    /* 优惠券：不使用 / 自动 */
    await clickName('coupon-val');
    await waitSheet('不使用优惠券');
    ok('优惠券弹层列出可用券与「不使用」', await ev(`(function(){var s=document.querySelector('.sg-sheet'); if(!s) return false; var t=s.textContent; return t.indexOf('不使用优惠券')>=0 && t.indexOf('咖啡时光券')>=0 && t.indexOf('双杯分享券')>=0})()`));
    await shot('11-coupon-sheet');
    await click('.sg-sheet .sg-item[data-mode="none"]');
    cart = await waitCart(b => b.coupon_mode === 'none' && b.total === 78);
    await sleep(300);
    ok('选择不使用优惠券后 合计78', cart.coupon_mode === 'none' && cart.discount === 0 && cart.total === 78, { mode: cart.coupon_mode, total: cart.total });
    await clickName('coupon-val');
    await waitSheet('不使用优惠券');
    await click('.sg-sheet .sg-item[data-mode="auto"]');
    cart = await waitCart(b => b.coupon_mode === 'auto' && b.total === 72);
    await sleep(300);
    ok('恢复自动选券后 优惠6 合计72', cart.coupon_mode === 'auto' && cart.discount === 6 && cart.total === 72, { mode: cart.coupon_mode, total: cart.total });
    /* 优惠券弹层选择手动指定 */
    await clickName('coupon-val');
    await waitSheet('不使用优惠券');
    const manualClicked = await ev(`(function(){var s=document.querySelector('.sg-sheet'); var it=[...s.querySelectorAll('.sg-item[data-uc]')].find(function(x){return x.getAttribute('data-eligible')==='1'}); if(it){it.dispatchEvent(new MouseEvent('click',{bubbles:true,cancelable:true,view:window})); return it.textContent} return null})()`);
    cart = await waitCart(b => b.coupon_mode === 'manual' && !!b.selected_user_coupon_id);
    await sleep(300);
    ok('可手动指定一张可用券', cart.coupon_mode === 'manual' && !!cart.selected_user_coupon_id, { clicked: manualClicked, mode: cart.coupon_mode, discount: cart.discount, total: cart.total });
    await clickName('coupon-val');
    await waitSheet('不使用优惠券');
    await click('.sg-sheet .sg-item[data-mode="auto"]');
    await waitCart(b => b.coupon_mode === 'auto' && b.discount === 6);
    await sleep(300);
    /* 备注 */
    await clickName('note-label');
    await waitFor(`!!document.querySelector('.sg-sheet-input')`);
    await ev(`(function(){var i=document.querySelector('.sg-sheet-input'); if(!i) return 0; i.value='少冰，谢谢，不要吸管'; i.dispatchEvent(new Event('input',{bubbles:true})); return 1})()`);
    await click('.sg-sheet [data-act="ok"]');
    cart = await waitCart(b => b.note === '少冰，谢谢，不要吸管');
    await waitFor(`(document.querySelector('[data-name="note-val"]')||{}).textContent === '少冰，谢谢，不要吸管'`);
    await sleep(200);
    ok('购物车备注保存成功', cart.note === '少冰，谢谢，不要吸管' && (await txt('[data-name="note-val"]')) === '少冰，谢谢，不要吸管', cart.note);
    await shot('12-cart-final');

    /* ================= 6. 结算 & 提交订单 ================= */
    current = 'checkout';
    await clickName('checkout');
    await waitPath('/checkout');
    await sleep(450);
    const ckLines = await ev(`[...document.querySelectorAll('.sg-checkout-line')].map(function(r){return r.querySelector('.sg-checkout-name').textContent.replace(/\\s+/g,'')+'|'+r.querySelector('.sg-checkout-price').textContent})`);
    ok('结算页清单 3 行顺序/价格正确', ckLines.length === 3 && ckLines[0] === '燕麦拿铁×1|¥36' && ckLines[1] === '黄油可颂×1|¥18' && ckLines[2] === '冰美式×1|¥24', ckLines);
    await click('[data-k="21"]');  /* 11:00 */
    await sleep(200);
    await click('[data-k="49"]');  /* 支付宝 */
    await sleep(200);
    const payState = await ev(`(function(){var k=document.querySelector('[data-k="sg-check-alipay"]'); return k ? getComputedStyle(k).display : 'missing'})()`);
    ok('结算页切换支付方式为支付宝，勾选标记跟随', payState !== 'none' && payState !== 'missing', payState);
    await shot('13-checkout');
    await click('[data-k="52"]');  /* 余额支付 */
    await sleep(200);
    await click('[data-k="45"]');  /* 微信支付 */
    await sleep(200);
    await click('[data-k="21"]');  /* 确保 11:00 选中 */
    await sleep(200);
    /* 发票 */
    await clickName('invoice-label');
    await waitFor(`!!document.querySelector('.sg-sheet-input')`);
    await ev(`(function(){var i=document.querySelector('.sg-sheet-input'); if(!i) return 0; i.value='个人'; i.dispatchEvent(new Event('input',{bubbles:true})); return 1})()`);
    await click('.sg-sheet [data-act="ok"]');
    cart = await waitCart(b => b.invoice_title === '个人');
    await waitFor(`(document.querySelector('[data-name="invoice-val"]')||{}).textContent === '个人'`);
    await sleep(200);
    ok('结算页发票抬头保存成功', cart.invoice_title === '个人' && (await txt('[data-name="invoice-val"]')) === '个人', cart.invoice_title);
    await clickName('submit');
    const paid = await waitPath('/payment-success/', 9000);
    ok('提交订单成功跳转支付成功页', paid, await ev('location.pathname'));
    await sleep(700);
    await shot('14-payment-success');
    const orderId = Number((await ev('location.pathname')).split('/').pop());
    const orderRes = (await api('GET', '/api/orders/' + orderId)).body;
    const od = orderRes.order || orderRes;
    ok('新订单：制作中/取餐码 A29/¥72/取餐时间 11:00/微信/发票个人', od.status === 'making' && od.pickup_code === 'A29' && Number(od.total) === 72 && od.pickup_time === '11:00' && od.payment_method === 'wechat' && od.invoice_title === '个人', { id: od.id, status: od.status, pickup_code: od.pickup_code, total: od.total, pickup_time: od.pickup_time, method: od.payment_method, invoice: od.invoice_title, no: od.order_no });
    ok('支付成功页取餐码显示「A 2 9」', (await txt('[data-name="code"]')) === 'A 2 9', await txt('[data-name="code"]'));
    const codeMeta = await ev(`[...document.querySelectorAll('[data-name="code-meta"]')].map(function(e){return e.textContent}).join('')`);
    ok('支付成功页取餐提示含 11:00 与万象城店', /11:00/.test(codeMeta) && /万象城店/.test(codeMeta), codeMeta);
    cart = (await api('GET', '/api/cart')).body;
    ok('下单后购物车清空且优惠券已核销', cart.items.length === 0 && cart.subtotal === 0, { items: cart.items.length, total: cart.total });
    const used = sql('SELECT status FROM user_coupons WHERE used_at IS NOT NULL ORDER BY used_at DESC LIMIT 1;');
    ok('订单使用了优惠券并置为已用', /used/.test(used), used.trim());

    /* ================= 7. 订单：制作中 → 待取餐 → 确认取餐 → 售后 ================= */
    current = 'orders';
    await b.goto(BASE + '/orders', 550);
    let card0 = await ev(`(function(){var c=document.querySelector('.sg-order-card'); return c ? {pill:c.querySelector('.sg-order-pill').textContent, extra:c.querySelector('.sg-order-extra').textContent, actions:[...c.querySelectorAll('[data-act]')].map(function(b){return b.textContent})} : null})()`);
    ok('订单页首个卡片为刚下的制作中订单且显示取餐码 A29', card0 && card0.pill === '制作中' && /A29/.test(card0.extra), card0);
    const tabCount = await ev(`[...document.querySelectorAll('[data-name^="tab-"]')].map(function(e){return e.textContent})`);
    ok('订单页有 全部/进行中/已完成 tab', tabCount.length >= 3, tabCount);
    await shot('15-orders-after-pay');
    /* 把新订单 paid_at 调到 10 分钟前，制作中→待取餐 */
    sql(`UPDATE orders SET paid_at = DATE_SUB(NOW(), INTERVAL 10 MINUTE) WHERE id = ${orderId};`);
    await b.goto(BASE + '/orders', 700);
    card0 = await ev(`(function(){var c=document.querySelector('.sg-order-card'); return c ? {pill:c.querySelector('.sg-order-pill').textContent, extra:c.querySelector('.sg-order-extra').textContent, actions:[...c.querySelectorAll('[data-act]')].map(function(b){return b.textContent})} : null})()`);
    ok('制作满 3 分钟后订单自动变「待取餐」并出现「确认取餐」', card0 && card0.pill === '待取餐' && card0.actions.indexOf('确认取餐') >= 0, card0);
    await shot('16-orders-ready');
    await click('.sg-order-card [data-act="confirm"]');
    await sleep(900);
    card0 = await ev(`(function(){var c=document.querySelector('.sg-order-card'); return c ? {pill:c.querySelector('.sg-order-pill').textContent, acts:[...c.querySelectorAll('[data-act]')].map(function(b){return b.textContent})} : null})()`);
    ok('确认取餐后订单变「已完成」并出现售后入口', card0 && card0.pill === '已完成' && card0.acts.indexOf('申请售后') >= 0, card0);
    await click('.sg-order-card [data-act="after"]');
    await waitFor(`!!document.querySelector('.sg-sheet [data-act="ok"]')`, 4000);
    await click('.sg-sheet [data-act="ok"]');
    await waitFor(`(function(){var c=document.querySelector('.sg-order-card'); return !!c && /售后处理中/.test(c.querySelector('.sg-order-extra').textContent) && !c.querySelector('[data-act="after"]')})()`, 6000);
    const afterText = await ev(`(function(){var c=document.querySelector('.sg-order-card'); return c ? c.querySelector('.sg-order-extra').textContent : null})()`);
    const afterApi = (await api('GET', '/api/orders/' + orderId)).body;
    const afterOrder = afterApi.order || afterApi;
    ok('确认提交售后后卡片显示「售后处理中」且不可重复申请', afterText === '售后处理中' && afterOrder.after_sale_status === 'requested', { afterText, status: afterOrder.after_sale_status });
    await shot('17-orders-after-sale');
    /* 已完成订单再来一单 */
    const reordered = await ev(`(function(){var cs=[...document.querySelectorAll('.sg-order-card')]; var c=cs.find(function(x){return x.querySelector('.sg-order-pill').textContent==='已完成'}); if(!c) return false; var b=c.querySelector('[data-act="reorder"]'); if(!b) return false; b.dispatchEvent(new MouseEvent('click',{bubbles:true,cancelable:true,view:window})); return true})()`);
    await waitPath('/cart', 8000);
    await sleep(600);
    cart = (await api('GET', '/api/cart')).body;
    ok('再来一单把订单的 3 件商品加入购物车', reordered && cart.items.length === 3 && cart.items.every(function (i) { return i.qty === 1; }), cart.items.map(function (i) { return i.name + '×' + i.qty; }));
    await shot('18-reorder-cart');

    /* ================= 8. 会员中心：积分兑换 ================= */
    current = 'member';
    await b.goto(BASE + '/member', 600);
    const pts0 = await txt('[data-name="points"]');
    ok('会员中心积分 = 种子 1,280 + 下单 72 = 1,352 分，金卡身份不变', pts0 === '1,352' && (await txt('[data-name="card-name"]')) === '拾光金卡', pts0);
    await clickName('redeem-btn-黄油可颂兑换券');
    await sleep(500);
    ok('积分兑换弹出确认弹层', /积分兑换/.test(await ev(`(document.querySelector('.sg-sheet')||{}).textContent||''`)));
    await shot('19-member-redeem-confirm');
    await click('.sg-sheet [data-act="ok"]');
    await sleep(900);
    const pts1 = await txt('[data-name="points"]');
    let me = (await api('GET', '/api/me')).body;
    const meU = me.user || me.me || me;
    ok('兑换黄油可颂券（500 分）后积分 1,352 → 852', pts1 === '852' && Number(meU.points) === 852, { pts1, points: meU.points });
    const wallet = (await api('GET', '/api/me/coupons')).body;
    const walletList = wallet.wallet || wallet.coupons || [];
    ok('积分兑换得到一张黄油可颂兑换券', walletList.some(function (w) { return /黄油可颂兑换券/.test(w.title || '') && (w.status === 'unused' || w.status == null); }), walletList.length);
    await shot('20-member-after-redeem');

    /* ================= 9. 搜索 / 领券 / 历史 ================= */
    current = 'search';
    const profileBefore = (await api('GET', '/api/me')).body;
    const meBefore = profileBefore.user || profileBefore.me || profileBefore;
    await b.goto(BASE + '/search', 600);
    await clickName('promo-btn-label');
    await sleep(800);
    const promoLabel = await txt('[data-name="promo-btn-label"]');
    const profileAfter = (await api('GET', '/api/me')).body;
    const meAfter = profileAfter.user || profileAfter.me || profileAfter;
    ok('搜索页领取首单立减券成功，按钮变「已领取」', promoLabel === '已领取', promoLabel);
    ok('领取后优惠券数量 +1', Number(meAfter.coupon_count) === Number(meBefore.coupon_count) + 1, [meBefore.coupon_count, meAfter.coupon_count]);
    await clickName('promo-btn-label');
    await sleep(300);
    ok('重复领取给出提示', /已经领取/.test(await toast() || ''));
    await sleep(2100);
    await b.goto(BASE + '/search?q=' + encodeURIComponent('燕麦'), 650);
    await waitFor(`document.querySelectorAll('.sg-result-name').length >= 3`, 5000);
    const resNames = await ev(`[...document.querySelectorAll('.sg-result-name')].map(function(e){return e.textContent})`);
    ok('搜索「燕麦」命中 3 款', resNames.length === 3 && resNames.indexOf('燕麦拿铁') >= 0 && resNames.indexOf('桂花燕麦拿铁') >= 0 && resNames.indexOf('黑巧燕麦摩卡') >= 0, resNames);
    await shot('21-search-results');
    /* 输入框实时搜索 */
    await ev(`(function(){var i=document.querySelector('.sg-search-input'); i.value='桂花拿铁'; i.dispatchEvent(new Event('input',{bubbles:true})); return 1})()`);
    await waitFor(`(function(){var e=document.querySelector('.sg-result-name'); return !!e && e.textContent==='桂花燕麦拿铁'})()`, 5000);
    const res2 = await ev(`[...document.querySelectorAll('.sg-result-name')].map(function(e){return e.textContent})`);
    ok('输入「桂花拿铁」2-gram 模糊匹配到桂花燕麦拿铁', res2.length >= 1 && res2[0] === '桂花燕麦拿铁', res2);
    await ev(`(function(){var i=document.querySelector('.sg-search-input'); i.dispatchEvent(new KeyboardEvent('keydown',{key:'Enter',bubbles:true})); return 1})()`);
    await sleep(800);
    await click('.sg-result');
    await waitPath('/product/', 6000);
    ok('点击搜索结果进入商品详情并记录历史', /^\/product\/\d+$/.test(await ev('location.pathname')) && (await txt('[data-name="title"]')) === '桂花燕麦拿铁', await ev('location.pathname'));
    await b.goto(BASE + '/search', 600);
    const hist0 = await ev(`[...document.querySelectorAll('.sg-hist-text')].map(function(e){return e.textContent})`);
    ok('搜索历史记录最新关键词在最前且含种子历史', hist0.length >= 2 && hist0[0] === '桂花拿铁' && hist0.indexOf('燕麦拿铁') >= 0, hist0);
    await shot('22-search-history');
    await ev(`document.querySelector('.sg-hist-del').dispatchEvent(new MouseEvent('click',{bubbles:true,cancelable:true,view:window})); 1`);
    await sleep(650);
    const hist1 = await ev(`[...document.querySelectorAll('.sg-hist-text')].map(function(e){return e.textContent})`);
    ok('删除单条搜索历史', hist1.indexOf('桂花拿铁') < 0 && hist1.length === hist0.length - 1, hist1);
    await clickName('history-clear');
    await sleep(450);
    await click('.sg-sheet [data-act="ok"]');
    await sleep(750);
    ok('清空搜索历史', (await ev(`document.querySelectorAll('.sg-hist-item').length`)) === 0 && await ev(`getComputedStyle(document.querySelector('[data-name="history-title"]')).display==='none'`));
    /* 热门词点击 */
    await clickName('hot-label-黄油可颂');
    await waitFor(`(function(){var es=[...document.querySelectorAll('.sg-result-name')]; return es.length===1 && es[0].textContent==='黄油可颂'})()`, 5000);
    const resHot = await ev(`[...document.querySelectorAll('.sg-result-name')].map(function(e){return e.textContent})`);
    ok('点击热门词「黄油可颂」直接搜索', resHot.length === 1 && resHot[0] === '黄油可颂', resHot);
    /* 无结果 */
    await ev(`(function(){var i=document.querySelector('.sg-search-input'); i.value='zzzz不存在'; i.dispatchEvent(new Event('input',{bubbles:true})); return 1})()`);
    await waitFor(`(function(){var e=document.querySelector('.sg-search-results'); return !!e && /没有找到/.test(e.textContent)})()`, 5000);
    ok('无结果时显示空态提示', /没有找到/.test((await ev(`document.querySelector('.sg-search-results').textContent`)) || ''));
    await shot('23-search-empty');

    /* ================= 10. 我的：统计 / 地址 / 券包 / 设置 ================= */
    current = 'profile';
    await b.goto(BASE + '/profile', 650);
    const prof = await ev(`({name:document.querySelector('[data-name="name"]').textContent, points:document.querySelector('[data-name="stat-积分"]').textContent, coupons:document.querySelector('[data-name="stat-优惠券"]').textContent, favs:document.querySelector('[data-name="stat-收藏"]').textContent, meta:[...document.querySelectorAll('[data-name^="svc-meta-"]')].map(function(e){return e.textContent})})`);
    ok('我的页显示真实昵称/积分 852/券数/收藏数', prof.name === '晚风' && prof.points === '852' && Number(prof.coupons) >= 7 && prof.favs === '12', prof);
    await shot('24-profile');
    await clickName('svc-meta-我的地址');
    await waitSheet('我的地址');
    const addrSheet = await ev(`(document.querySelector('.sg-sheet')||{}).textContent||''`);
    ok('我的地址弹层显示 2 个收货地址', /公司/.test(addrSheet) && /家/.test(addrSheet) && /滨江互联网产业园/.test(addrSheet) && /万象城 A 座/.test(addrSheet), addrSheet.slice(0, 140));
    await closeSheet();
    await clickName('svc-meta-优惠券');
    await sleep(600);
    const couponSheet = await ev(`(document.querySelector('.sg-sheet')||{}).textContent||''`);
    ok('我的优惠券弹层列出卡包（含新领与积分兑换券）', /首单立减券/.test(couponSheet) && /黄油可颂兑换券/.test(couponSheet), couponSheet.slice(0, 120));
    await shot('25-profile-coupons');
    await closeSheet();
    /* 设置 → 品牌图标 → 返回；退出登录 */
    await clickName('settings');
    await sleep(500);
    await click('.sg-sheet [data-act="brand"]');
    await waitPath('/launch-icon');
    ok('设置 → 品牌图标进入 App Icon 设计页', (await ev('location.pathname')) === '/launch-icon');
    await sleep(300);
    await shot('26-launch-icon-from-settings');
    await b.goto(BASE + '/profile', 600);
    await clickName('settings');
    await sleep(500);
    await click('.sg-sheet [data-act="logout"]');
    await sleep(500);
    ok('退出登录弹出确认框', /退出登录/.test(await ev(`(document.querySelector('.sg-sheet')||{}).textContent||''`)));
    await click('.sg-sheet [data-act="ok"]');
    const out = await waitPath('/login', 8000);
    ok('确认退出后回到登录页', out);
    const protectedCheck = await b.goto(BASE + '/profile', 400).then(() => b.eval('location.pathname'));
    ok('退出后访问 /profile 被重定向到 /login', protectedCheck === '/login');

    /* ================= 11. 注册新用户 ================= */
    current = 'register';
    await b.goto(BASE + '/register', 550);
    await shot('27-register');
    await fill(['测试小光', '13900000001', '', 'coffee789']);
    let vals = await inputValues();
    ok('注册页注入 4 个输入框并显示获取验证码', vals.length === 4, vals);
    await clickName('field-right-请输入验证码');
    await waitFor(`(function(){var e=document.querySelectorAll('.sg-input')[2]; return e && /^\\d{6}$/.test(e.value)})()`);
    vals = await inputValues();
    ok('验证码发送后自动回填 6 位', /^\d{6}$/.test(vals[2] || ''), vals[2]);
    await click('[data-name="register-btn"]');
    await waitFor(`(function(){var t=document.querySelector('.sg-toast'); return !!t && /协议/.test(t.textContent)})()`);
    ok('未勾选协议不能注册', (await ev('location.pathname')) === '/register' && /协议/.test(await toast() || ''), await ev(`(document.querySelector('.sg-toast')||{}).textContent||''`));
    await sleep(2100);
    await clickName('agree-box');
    await sleep(150);
    await clickName('register-btn');
    const regOk = await waitPath('/home', 8000);
    ok('注册成功进入首页', regOk, await ev(`(document.querySelector('.sg-toast')||{}).textContent||''`) + ' @ ' + await ev('location.pathname'));
    if (regOk) {
        await b.goto(BASE + '/profile', 550);
        const nameNew = await txt('[data-name="name"]');
        const newOrders = (await api('GET', '/api/orders')).body;
        ok('新用户昵称显示「测试小光」，含新人礼 100 积分、无订单', nameNew === '测试小光' && (await txt('[data-name="stat-积分"]')) === '100' && (newOrders.orders || []).length === 0 && (await txt('[data-name="stat-优惠券"]')) === '0', { nameNew, pts: await txt('[data-name="stat-积分"]'), coupons: await txt('[data-name="stat-优惠券"]'), orders: (newOrders.orders || []).length });
        await shot('28-new-user-profile');
        /* 新用户购物车为空 */
        await b.goto(BASE + '/cart', 600);
        ok('新用户购物车为空态', await ev(`!!document.getElementById('sg-cart-go')`));
        await shot('29-empty-cart');
    } else {
        await shot('27b-register-failed');
    }
    /* 注册重名/重复手机号（切换匿名会话验证后端校验） */
    await b.goto(BASE + '/profile', 500);
    await clickName('settings');
    await sleep(450);
    await click('.sg-sheet [data-act="logout"]');
    await sleep(450);
    await click('.sg-sheet [data-act="ok"]');
    await waitPath('/login', 8000);
    await b.goto(BASE + '/register', 550);
    await fill(['重复手机号', '13900000001', '', 'coffee789']);
    await clickName('field-right-请输入验证码');
    await waitFor(`(function(){var e=document.querySelectorAll('.sg-input')[2]; return e && /^\\d{6}$/.test(e.value)})()`);
    vals = await inputValues();
    await fill(['重复手机号', '13900000001', vals[2] || '123456', 'coffee789']);
    await clickName('agree-box');
    await sleep(150);
    await clickName('register-btn');
    await sleep(800);
    const dupToast = await toast();
    ok('已注册手机号不能重复注册', (await ev('location.pathname')) === '/register' && /已注册|已存在|已被/.test(dupToast || ''), dupToast);

    /* ================= 12. 登录页找回密码（演示） ================= */
    current = 'forgot';
    await b.goto(BASE + '/login', 500);
    await clickName('forgot');
    await sleep(500);
    ok('忘记密码弹层包含手机号/验证码/新密码', await ev(`(function(){var s=document.querySelector('.sg-sheet'); if(!s) return false; return !!document.querySelector('#fp-phone') && !!document.querySelector('#fp-code') && !!document.querySelector('#fp-pwd')})()`));
    await shot('30-forgot-password');
    await closeSheet();

    /* ================= 13. AI 咖啡顾问（加分项） ================= */
    current = 'ai-advisor';
    await loginDemo();
    await b.goto(BASE + '/profile', 600);
    await clickName('settings');
    await waitSheet('设置');
    await click('.sg-sheet [data-act="ai"]');
    await waitFor(`!!document.querySelector('.sg-ai')`);
    await sleep(500);
    ok('设置 → AI 咖啡顾问弹层打开', /AI 咖啡顾问/.test((await ev(`(document.querySelector('.sg-sheet')||{}).textContent||''`)) || ''));
    const quickCount = await ev(`document.querySelectorAll('.sg-ai-quick .sg-ai-chip').length`);
    ok('AI 顾问提供 5 个快捷问题', quickCount === 5, quickCount);
    await click('.sg-ai-quick .sg-ai-chip');
    await waitFor(`document.querySelectorAll('.sg-ai-recs .sg-ai-rec').length > 0`, 8000);
    const aiInfo = await ev(`({names:[...document.querySelectorAll('.sg-ai-rec-name')].map(e=>e.textContent), msgs:[...document.querySelectorAll('.sg-ai-msg.bot')].map(e=>e.textContent), source:(document.querySelector('.sg-ai-source')||{}).textContent||''})`);
    ok('AI 顾问按「提神」意图推荐冰美式等真实在售商品', aiInfo.names.indexOf('冰美式') >= 0 && /提神醒脑/.test(aiInfo.msgs.join('')), aiInfo.names);
    ok('AI 顾问回复标明离线推荐引擎来源', /内置 AI 推荐引擎/.test(aiInfo.source || ''), aiInfo.source);
    await shot('31-ai-advisor');
    await click('.sg-ai-recs .sg-ai-rec');
    const aiGo = await waitPath('/product/');
    ok('点击 AI 推荐卡片直达商品详情', aiGo && (await txt('[data-name="title"]')) === '冰美式', await ev('location.pathname') + ' ' + await txt('[data-name="title"]'));

    current = 'ai-search-empty';
    await b.goto(BASE + '/search?q=zzzz', 700);
    await waitFor(`!!document.querySelector('[data-ai-open]')`, 6000);
    ok('搜索无结果时出现 AI 顾问入口', /让 AI 咖啡顾问帮你选/.test((await txt('[data-ai-open]')) || ''));
    await click('[data-ai-open]');
    await waitFor(`document.querySelectorAll('.sg-ai-recs .sg-ai-rec').length > 0`, 8000);
    const aiSearchNames = await ev(`[...document.querySelectorAll('.sg-ai-rec-name')].map(e=>e.textContent)`);
    ok('搜索空态唤起 AI 顾问并给出推荐', aiSearchNames.length > 0, aiSearchNames);
    await shot('32-ai-from-search');
    await closeSheet();
    await b.goto(BASE + '/profile', 400);

    /* ================= 汇总 ================= */
    console.log('\n================ E2E SUMMARY ================');
    const passed = results.filter(r => r.pass).length;
    console.log('PASSED ' + passed + ' / ' + results.length);
    const failed = results.filter(r => !r.pass);
    console.log('FAILED ' + failed.length);
    failed.forEach(f => console.log('  - ' + f.name + ' | ' + JSON.stringify(f.extra)));
    console.log('JS ERRORS ' + jsErrors.length);
    [...new Set(jsErrors)].forEach(e => console.log('  ' + e));
    console.log('BAD REQUESTS ' + badReqs.length);
    [...new Set(badReqs)].forEach(e => console.log('  ' + e));
    fs.writeFileSync(path.join(OUT, 'result.json'), JSON.stringify({ at: new Date().toISOString(), passed, total: results.length, failed, jsErrors, badReqs }, null, 2));
    await b.close();
    process.exit(failed.length || jsErrors.length ? 2 : 0);
})().catch(e => { console.error('E2E CRASH', e); process.exit(1); });
