/* ------------------------------------------------------------------
   拾光咖啡 · 前端交互内核（window.SG）
   设计稿节点由 Blade 原样输出（resources/xd/*.html），交互一律由 JS 绑定。
------------------------------------------------------------------ */
(function () {
    'use strict';

    var SG = window.SG = {};
    SG.boot = window.__SG__ || {};
    SG.stage = document.getElementById('sg-stage');
    SG.pageEl = SG.stage ? SG.stage.querySelector(':scope > .xd') : null;
    SG.root = SG.pageEl ? SG.pageEl.querySelector('.xd-root') : SG.stage;

    /* ---------- 小工具 ---------- */
    var esc = SG.esc = function (s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    };
    SG.q = function (sel, root) { return (root || document).querySelector(sel); };
    SG.qa = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
    SG.byK = function (k, root) { return (root || SG.root).querySelector('[data-k="' + k + '"]'); };
    SG.byName = function (name, root) {
        var r = root || SG.root;
        return SG.qa(':scope > [data-name]', r).filter(function (el) { return el.getAttribute('data-name') === name; });
    };
    SG.one = function (name, root) { return SG.byName(name, root)[0] || null; };
    SG.set = function (name, text, root) {
        SG.byName(name, root).forEach(function (el) { el.textContent = text == null ? '' : String(text); });
    };
    SG.money = function (n) {
        var v = Math.round((Number(n) || 0) * 100) / 100;
        return v.toFixed(2).replace(/\.?0+$/, '');
    };
    SG.int = function (n) {
        return String(Math.round(Number(n) || 0)).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    };
    SG.go = function (url) { window.location.href = url; };
    SG.raw = function (html) { return html; };

    /* ---------- 等比缩放 375×812 舞台 ---------- */
    function fit() {
        var scale = Math.min(window.innerWidth / 375, window.innerHeight / 812, 1);
        document.documentElement.style.setProperty('--sg-scale', String(scale));
    }
    SG.fit = fit;
    fit();
    window.addEventListener('resize', fit);

    /* ---------- 接口请求 ---------- */
    SG.api = function (method, url, body) {
        var headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        if (body !== undefined) headers['Content-Type'] = 'application/json';
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) headers['X-CSRF-TOKEN'] = meta.getAttribute('content');
        return fetch(url, {
            method: method,
            headers: headers,
            credentials: 'same-origin',
            body: body === undefined ? undefined : JSON.stringify(body)
        }).catch(function () {
            throw new Error('网络开小差了，请检查网络后重试');
        }).then(function (res) {
            var ct = res.headers.get('content-type') || '';
            var parse = ct.indexOf('application/json') !== -1 ? res.json().catch(function () { return null; }) : Promise.resolve(null);
            return parse.then(function (data) {
                if (!res.ok || (data && data.errors)) {
                    var msg = data && data.message;
                    if (data && data.errors) {
                        var k = Object.keys(data.errors)[0];
                        if (k && data.errors[k] && data.errors[k][0]) msg = data.errors[k][0];
                    }
                    if (res.status === 419) msg = '页面已过期，请刷新后重试';
                    if (res.status === 429) msg = '操作太频繁，请稍后再试';
                    if (res.status === 401) {
                        msg = msg || '登录已过期，请重新登录';
                        setTimeout(function () { SG.go('/login'); }, 600);
                    }
                    var err = new Error(msg || '操作失败，请稍后重试');
                    err.status = res.status;
                    err.data = data;
                    throw err;
                }
                return data;
            });
        });
    };

    /* ---------- Toast ---------- */
    SG.toast = function (message, type, ms) {
        if (!SG.stage) return;
        SG.qa('.sg-toast', SG.stage).forEach(function (el) { el.remove(); });
        var el = document.createElement('div');
        el.className = 'sg-toast' + (type === 'error' ? ' sg-toast-err' : '');
        el.setAttribute('role', 'status');
        el.textContent = message == null ? '' : String(message);
        SG.stage.appendChild(el);
        setTimeout(function () {
            el.classList.add('sg-toast-out');
            setTimeout(function () { el.remove(); }, 240);
        }, ms || 1900);
    };

    /* ---------- 底部弹层 ---------- */
    var curSheet = null;
    SG.openSheet = function (opts) {
        opts = opts || {};
        SG.closeSheet();
        var mask = document.createElement('div');
        mask.className = 'sg-mask';
        var sheet = document.createElement('div');
        sheet.className = 'sg-sheet';
        sheet.setAttribute('role', 'dialog');
        sheet.innerHTML =
            '<div class="sg-sheet-handle"></div>' +
            '<div class="sg-sheet-title"><span></span><button type="button" class="sg-sheet-close" aria-label="关闭">✕</button></div>' +
            '<div class="sg-sheet-body"></div>';
        sheet.querySelector('.sg-sheet-title span').textContent = opts.title || '';
        var body = sheet.querySelector('.sg-sheet-body');
        if (opts.html) body.innerHTML = opts.html;
        SG.stage.appendChild(mask);
        SG.stage.appendChild(sheet);
        var handle = {
            mask: mask,
            sheet: sheet,
            body: body,
            close: function () { SG.closeSheet(); }
        };
        curSheet = { mask: mask, sheet: sheet, onClose: opts.onClose || null };
        var onMask = function () { SG.closeSheet(); };
        mask.addEventListener('click', onMask);
        sheet.querySelector('.sg-sheet-close').addEventListener('click', onMask);
        requestAnimationFrame(function () {
            mask.classList.add('sg-show');
            sheet.classList.add('sg-show');
        });
        if (typeof opts.mount === 'function') opts.mount(body, handle);
        return handle;
    };
    SG.closeSheet = function () {
        var c = curSheet;
        if (!c) return;
        curSheet = null;
        c.mask.classList.remove('sg-show');
        c.sheet.classList.remove('sg-show');
        var m = c.mask, s = c.sheet;
        setTimeout(function () { m.remove(); s.remove(); }, 300);
        if (typeof c.onClose === 'function') c.onClose();
    };

    SG.confirm = function (title, text, opts) {
        opts = opts || {};
        return new Promise(function (resolve) {
            var done = false;
            var finish = function (val) {
                if (done) return;
                done = true;
                SG.closeSheet();
                resolve(val);
            };
            SG.openSheet({
                title: title,
                html: '<p>' + esc(text || '') + '</p>' +
                    '<div class="sg-sheet-actions">' +
                    '<button type="button" class="sg-btn sg-btn-line" data-act="cancel">' + esc(opts.cancel || '取消') + '</button>' +
                    '<button type="button" class="sg-btn" data-act="ok">' + esc(opts.ok || '确定') + '</button>' +
                    '</div>',
                onClose: function () { if (!done) { done = true; resolve(false); } },
                mount: function (body) {
                    body.querySelector('[data-act="cancel"]').addEventListener('click', function () { finish(false); });
                    body.querySelector('[data-act="ok"]').addEventListener('click', function () { finish(true); });
                }
            });
        });
    };

    SG.prompt = function (title, value, opts) {
        opts = opts || {};
        return new Promise(function (resolve) {
            var done = false;
            var finish = function (val) {
                if (done) return;
                done = true;
                SG.closeSheet();
                resolve(val);
            };
            SG.openSheet({
                title: title,
                html: '<input class="sg-field sg-sheet-input" type="text" autocomplete="off" ' +
                    (opts.maxlength ? 'maxlength="' + Number(opts.maxlength) + '" ' : '') +
                    'placeholder="' + esc(opts.placeholder || '') + '" value="' + esc(value == null ? '' : value) + '">' +
                    '<div class="sg-sheet-actions">' +
                    '<button type="button" class="sg-btn sg-btn-line" data-act="cancel">取消</button>' +
                    '<button type="button" class="sg-btn" data-act="ok">' + esc(opts.ok || '保存') + '</button>' +
                    '</div>',
                onClose: function () { if (!done) { done = true; resolve(null); } },
                mount: function (body) {
                    var input = body.querySelector('.sg-sheet-input');
                    var ok = function () { finish(input.value.trim()); };
                    body.querySelector('[data-act="cancel"]').addEventListener('click', function () { finish(null); });
                    body.querySelector('[data-act="ok"]').addEventListener('click', ok);
                    input.addEventListener('keydown', function (e) { if (e.key === 'Enter') ok(); });
                    setTimeout(function () { try { input.focus(); input.select(); } catch (e) {} }, 260);
                }
            });
        });
    };

    /* ---------- 通用交互绑定 ---------- */
    SG.tap = function (el, fn, opts) {
        if (!el) return;
        (Array.isArray(el) ? el : [el]).forEach(function (node) {
            if (!node) return;
            node.classList.add('sg-tap');
            node.addEventListener('click', function (e) {
                if (opts && opts.stop) e.stopPropagation();
                if (node.classList.contains('sg-busy')) return;
                fn(e);
            });
        });
    };

    SG.tabbar = function () {
        var map = { '首页': '/home', '菜单': '/menu', '购物车': '/cart', '我的': '/profile' };
        Object.keys(map).forEach(function (label) {
            SG.tap(SG.byName('tab-label-' + label).concat(SG.byName('tab-' + label)), function () {
                SG.go(map[label]);
            });
        });
    };

    /* ---------- 叠层模板（规格弹层 / 收藏提示） ---------- */
    SG.overlayFromTemplate = function (key, extraClass) {
        var tpl = document.getElementById('sg-tpl-' + key);
        if (!tpl) return null;
        var wrap = document.createElement('div');
        wrap.className = 'xd sg-overlay-xd sg-overlay ' + (extraClass || '');
        wrap.setAttribute('data-overlay', key);
        var root = tpl.content.querySelector('.xd-root');
        if (root) {
            wrap.appendChild(root.cloneNode(true));
        } else {
            wrap.appendChild(tpl.content.cloneNode(true));
        }
        SG.stage.appendChild(wrap);
        return wrap;
    };

    var favTimer = null;
    SG.showFavToast = function (text) {
        var old = SG.stage.querySelector('[data-overlay="fav"]');
        if (old) old.remove();
        if (favTimer) clearTimeout(favTimer);
        var wrap = SG.overlayFromTemplate('fav', 'sg-overlay-pass');
        if (!wrap) { SG.toast(text || '已加入收藏'); return; }
        wrap.style.zIndex = '650';
        wrap.querySelectorAll('[data-name="toast-text"]').forEach(function (el) { el.textContent = text || '已加入收藏'; });
        wrap.style.transition = 'opacity .28s ease';
        favTimer = setTimeout(function () {
            wrap.style.opacity = '0';
            setTimeout(function () { wrap.remove(); }, 300);
        }, 1500);
    };

    /* ---------- 规格弹层（共享：首页 / 菜单 / 商品详情 / 搜索 / 加购推荐） ---------- */
    var SPEC_MAP = {
        cup: { chips: [11, 13, 15], labels: [12, 14, 16] },
        temp: { chips: [18, 20], labels: [19, 21] },
        sugar: { chips: [23, 25, 27], labels: [24, 26, 28] }
    };
    var GROUPS = ['cup', 'temp', 'sugar'];

    SG.unitPrice = function (product, state) {
        var price = Number(product.price) || 0;
        var opts = product.options || {};
        GROUPS.forEach(function (g) {
            (opts[g] || []).forEach(function (o) {
                if (state && String(state[g]) === String(o.key)) price += Number(o.delta) || 0;
            });
        });
        return Math.round(price * 100) / 100;
    };

    SG.styleChip = function (chip, label, active) {
        if (!chip) return;
        if (active) {
            chip.style.background = 'rgba(36,22,17,1)';
            chip.style.border = 'none';
        } else {
            chip.style.background = 'rgba(255,255,255,1)';
            chip.style.border = '1px solid rgba(238,227,213,1)';
        }
        chip.style.boxSizing = 'border-box';
        if (label) {
            label.style.color = active ? 'rgba(248,243,236,1)' : 'rgba(58,42,33,1)';
            label.style.fontWeight = active ? '700' : '400';
        }
    };

    SG.specSheet = function (product, opts) {
        opts = opts || {};
        if (!product) return;
        product.options = product.options || {};
        var isDrink = !!product.is_drink;

        var addRemote = function (qty, state, btn) {
            if (btn) btn.classList.add('sg-busy');
            return SG.api('POST', '/api/cart/items', {
                product_id: product.id,
                qty: qty,
                options: isDrink ? state : {}
            }).then(function (data) {
                if (btn) btn.classList.remove('sg-busy');
                var ov = document.querySelector('[data-overlay="spec"]');
                if (ov) ov.remove();
                if (typeof SG.closeSheet === 'function') SG.closeSheet();
                if (opts.goCart) { SG.go('/cart'); return data; }
                SG.toast((data && data.message) || '已加入购物车');
                if (typeof opts.onAdded === 'function') opts.onAdded(data && data.cart, data);
                return data;
            }).catch(function (err) {
                if (btn) btn.classList.remove('sg-busy');
                SG.toast(err.message || '加入购物车失败', 'error');
            });
        };

        if (!isDrink) {
            addRemote(1, null, null);
            return;
        }

        var wrap = SG.overlayFromTemplate('spec');
        if (!wrap) { SG.toast('规格弹层加载失败', 'error'); return; }
        var root = wrap.querySelector('.xd-root') || wrap;
        var defaults = product.defaults || {};
        var state = {};
        GROUPS.forEach(function (g) {
            var group = product.options[g] || [];
            var init = opts.initial || {};
            if (init[g] != null && group.some(function (o) { return String(o.key) === String(init[g]); })) {
                state[g] = init[g];
            } else if (defaults[g] != null && group.some(function (o) { return String(o.key) === String(defaults[g]); })) {
                state[g] = defaults[g];
            } else {
                state[g] = group.length ? group[0].key : null;
            }
        });
        var qty = Math.max(1, Math.min(99, Number(opts.qty) || 1));

        var photo = SG.byK(5, root);
        if (photo) { photo.style.backgroundImage = 'url("' + product.image + '")'; photo.style.backgroundSize = 'cover'; photo.style.backgroundPosition = 'center'; }
        SG.byK(6, root).textContent = product.name || '';

        function selectedLabels() {
            var labels = [];
            GROUPS.forEach(function (g) {
                var group = product.options[g] || [];
                var found = null;
                group.forEach(function (o) { if (String(o.key) === String(state[g])) found = o; });
                if (found) labels.push(found.label);
            });
            return labels;
        }

        function paint() {
            GROUPS.forEach(function (g) {
                var group = product.options[g] || [];
                var m = SPEC_MAP[g];
                m.chips.forEach(function (k, i) {
                    var chip = SG.byK(k, root);
                    var label = SG.byK(m.labels[i], root);
                    var opt = group[i];
                    if (!chip) return;
                    if (!opt) {
                        chip.style.display = 'none';
                        if (label) label.style.display = 'none';
                        return;
                    }
                    chip.style.display = '';
                    if (label) { label.style.display = ''; label.textContent = opt.label; }
                    SG.styleChip(chip, label, String(state[g]) === String(opt.key));
                });
                var titleK = { cup: 10, temp: 17, sugar: 22 }[g];
                var title = SG.byK(titleK, root);
                if (title) title.style.display = group.length ? '' : 'none';
            });
            var labels = selectedLabels();
            SG.byK(7, root).textContent = labels.join(' · ');
            var total = SG.unitPrice(product, state) * qty;
            SG.byK(9, root).textContent = SG.money(total);
            SG.byK(30, root).textContent = '加入购物车 · ¥' + SG.money(total);
        }

        GROUPS.forEach(function (g) {
            var group = product.options[g] || [];
            var m = SPEC_MAP[g];
            m.chips.forEach(function (k, i) {
                var chip = SG.byK(k, root);
                var label = SG.byK(m.labels[i], root);
                if (!chip) return;
                SG.tap(chip, function () {
                    if (!group[i]) return;
                    state[g] = group[i].key;
                    paint();
                });
                SG.tap(label, function () {
                    if (!group[i]) return;
                    state[g] = group[i].key;
                    paint();
                });
            });
        });
        paint();

        var closeEl = SG.byK(4, root);
        if (closeEl) SG.tap(closeEl, function () { wrap.remove(); });

        var addBtn = SG.byK(29, root);
        SG.tap(addBtn, function () {
            addRemote(qty, Object.assign({}, state), addBtn);
        });
    };

    /* ---------- 优惠券选择弹层（购物车 / 确认订单共用） ---------- */
    SG.couponSheet = function (cart, onUpdated) {
        var wallet = (cart && cart.wallet) || [];
        var mode = cart.coupon_mode || 'auto';
        var selectedId = cart.selected_user_coupon_id;

        var html = '';
        html += '<div class="sg-list">';
        html += '<div class="sg-item' + (mode === 'auto' ? ' sg-item-active' : '') + '" data-mode="auto">' +
            '<div class="sg-item-main"><div class="sg-item-title">自动选择最优券</div>' +
            '<div class="sg-item-sub">系统自动匹配本单优惠力度最大的可用券</div></div>' +
            '<div class="sg-item-right">' + (cart.discount > 0 && mode === 'auto' ? '−¥' + esc(cart.discount_fmt) : '') + '</div></div>';
        html += '<div class="sg-item' + (mode === 'none' ? ' sg-item-active' : '') + '" data-mode="none">' +
            '<div class="sg-item-main"><div class="sg-item-title">不使用优惠券</div>' +
            '<div class="sg-item-sub">本单按原价结算</div></div></div>';

        if (!wallet.length) {
            html += '<div class="sg-empty">卡包里还没有可用的优惠券</div>';
        }
        wallet.forEach(function (w) {
            var active = mode === 'manual' && Number(selectedId) === Number(w.user_coupon_id);
            html += '<div class="sg-item' + (active ? ' sg-item-active' : '') + (w.eligible ? '' : ' sg-item-off') + '" data-uc="' + Number(w.user_coupon_id) + '" data-eligible="' + (w.eligible ? '1' : '0') + '" style="' + (w.eligible ? '' : 'opacity:.5') + '">' +
                '<div class="sg-item-main">' +
                '<div class="sg-item-title">' + esc(w.title) + ' <span class="sg-tag">' + esc(w.type_label) + '</span></div>' +
                '<div class="sg-item-sub">' + esc(w.description || '') + ' · 有效期至 ' + esc(w.valid_until || '') + '</div>' +
                '</div>' +
                '<div class="sg-item-right">' + (w.eligible ? '−¥' + esc(w.discount_fmt) + '<small>本单可减</small>' : '未满足条件<small>满' + esc(w.min_order_fmt) + '可用</small>') + '</div>' +
                '</div>';
        });
        html += '</div>';

        SG.openSheet({
            title: '优惠券',
            html: html,
            mount: function (body) {
                SG.qa('.sg-item', body).forEach(function (item) {
                    item.style.cursor = 'pointer';
                    item.addEventListener('click', function () {
                        if (item.classList.contains('sg-busy')) return;
                        var m = item.getAttribute('data-mode');
                        if (!m && item.getAttribute('data-uc')) m = 'manual';
                        var payload;
                        if (m === 'manual') {
                            var uc = item.getAttribute('data-uc');
                            if (item.getAttribute('data-eligible') !== '1') {
                                SG.toast('当前订单还未达到这张券的使用条件', 'error');
                                return;
                            }
                            payload = { mode: 'manual', user_coupon_id: Number(uc) };
                        } else {
                            payload = { mode: m, user_coupon_id: null };
                        }
                        item.classList.add('sg-busy');
                        SG.api('POST', '/api/cart/coupon', payload).then(function (data) {
                            SG.closeSheet();
                            if (typeof onUpdated === 'function') onUpdated(data.cart);
                        }).catch(function (err) {
                            item.classList.remove('sg-busy');
                            SG.toast(err.message, 'error');
                        });
                    });
                });
            }
        });
    };

    /* ---------- AI 咖啡顾问 ---------- */
    SG.advisorSheet = function (presetQuestion) {
        SG.openSheet({
            title: 'AI 咖啡顾问',
            html: '<div class="sg-ai">' +
                '<div class="sg-ai-log" aria-live="polite"></div>' +
                '<div class="sg-ai-quick"></div>' +
                '<div class="sg-ai-form">' +
                '<input class="sg-ai-input" type="text" maxlength="200" placeholder="例如：想喝点提神的、不甜的…" autocomplete="off">' +
                '<button type="button" class="sg-ai-send">发送</button>' +
                '</div>' +
                '<div class="sg-ai-source"></div>' +
                '</div>',
            mount: function (body) {
                var log = body.querySelector('.sg-ai-log');
                var quickEl = body.querySelector('.sg-ai-quick');
                var input = body.querySelector('.sg-ai-input');
                var send = body.querySelector('.sg-ai-send');
                var sourceEl = body.querySelector('.sg-ai-source');
                var quick = ['想喝点提神的', '来杯奶咖', '不甜的有什么推荐', '搭配什么甜点', '预算 30 以内'];
                var busy = false;

                // 对话变长后顶部只露出上一轮气泡的半截边时，用渐隐遮罩收尾，避免出现突兀的色条。
                function syncScrollFade() { log.classList.toggle('sg-scrolled', log.scrollTop > 2); }
                function scrollDown() { log.scrollTop = log.scrollHeight; syncScrollFade(); }
                log.addEventListener('scroll', syncScrollFade);
                function bubble(text, who) {
                    var el = document.createElement('div');
                    el.className = 'sg-ai-msg ' + who;
                    el.textContent = text;
                    log.appendChild(el);
                    scrollDown();
                    return el;
                }
                function paintQuick(list) {
                    if (Array.isArray(list) && list.length) quick = list.slice(0, 6);
                    quickEl.innerHTML = '';
                    quick.forEach(function (q) {
                        var chip = document.createElement('button');
                        chip.type = 'button';
                        chip.className = 'sg-ai-chip';
                        chip.textContent = q;
                        chip.addEventListener('click', function () { ask(q); });
                        quickEl.appendChild(chip);
                    });
                }
                function appendRecommendations(list) {
                    if (!Array.isArray(list) || !list.length) return;
                    var wrap = document.createElement('div');
                    wrap.className = 'sg-ai-recs';
                    list.forEach(function (p) {
                        var card = document.createElement('div');
                        card.className = 'sg-ai-rec';
                        card.setAttribute('role', 'button');
                        card.setAttribute('tabindex', '0');
                        card.innerHTML = '<img src="' + esc(p.image) + '" alt="' + esc(p.name) + '">' +
                            '<div class="sg-ai-rec-main"><div class="sg-ai-rec-name">' + esc(p.name) + '</div>' +
                            '<div class="sg-ai-rec-why">' + esc(p.reason || p.short_desc || '') + '</div></div>' +
                            '<div class="sg-ai-rec-price">¥' + SG.money(p.price) + '</div>';
                        var go = function () { SG.closeSheet(); SG.go('/product/' + Number(p.id)); };
                        card.addEventListener('click', go);
                        card.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
                        wrap.appendChild(card);
                    });
                    log.appendChild(wrap);
                    scrollDown();
                }
                function ask(text) {
                    text = String(text == null ? '' : text).trim();
                    if (!text || busy) return;
                    if (text.length > 200) { SG.toast('一次最多输入 200 个字', 'error'); return; }
                    busy = true;
                    send.disabled = true;
                    bubble(text, 'user');
                    input.value = '';
                    var typing = bubble('正在为你挑选…', 'bot typing');
                    SG.api('POST', '/api/ai/recommend', { message: text }).then(function (data) {
                        typing.remove();
                        bubble((data && data.reply) || '我暂时没有找到合适的推荐，换个说法再试试？', 'bot');
                        appendRecommendations(data && data.recommendations);
                        if (data && data.quick_questions) paintQuick(data.quick_questions);
                        sourceEl.textContent = data && data.source === 'llm'
                            ? '由已配置的大模型生成 · 仅从门店在售菜单中挑选'
                            : '内置 AI 推荐引擎（离线可用）· 仅从门店在售菜单中挑选';
                    }).catch(function (err) {
                        typing.remove();
                        bubble(err.message || 'AI 顾问开小差了，请稍后再试', 'err');
                        SG.toast(err.message || 'AI 顾问开小差了', 'error');
                    }).then(function () {
                        busy = false;
                        send.disabled = false;
                        scrollDown();
                    });
                }
                send.addEventListener('click', function () { ask(input.value); });
                input.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); ask(input.value); } });

                bubble('你好，我是拾光 AI 咖啡顾问。告诉我今天的心情、口味或预算，我来帮你挑一杯、搭一口。', 'bot');
                paintQuick(quick);
                if (presetQuestion) {
                    setTimeout(function () { ask(presetQuestion); }, 320);
                } else {
                    setTimeout(function () { try { input.focus(); } catch (e) {} }, 320);
                }
            }
        });
    };

    /* ---------- 供页面读取的初始数据 ---------- */
    SG.boot.me = SG.boot.me || null;
})();
