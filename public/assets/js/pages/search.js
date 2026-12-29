/* 搜索：实时搜索、热门/历史、猜你想喝、新客券领取 */
(function () {
    var boot = SG.boot || {};
    var history = (boot.history || []).slice();
    var guess = boot.guess || [];
    var claimable = boot.claimable || null;
    var root = SG.root;
    var seq = 0;
    var timer = null;

    /* ---------- 输入框 ---------- */
    SG.byK(11, root).style.display = 'none'; /* 设计稿预填「燕麦」隐藏，改为 placeholder */
    var clearEl = SG.one('clear');
    if (clearEl) clearEl.style.display = 'none';

    var input = document.createElement('input');
    input.type = 'search';
    input.className = 'sg-search-input';
    input.placeholder = '搜索咖啡、甜点…';
    input.setAttribute('autocomplete', 'off');
    input.setAttribute('enterkeyhint', 'search');
    input.value = boot.q || '';
    root.appendChild(input);

    /* ---------- 结果层 ---------- */
    var resultsEl = document.createElement('div');
    resultsEl.className = 'sg-search-results';
    resultsEl.style.display = 'none';
    root.appendChild(resultsEl);

    /* ---------- 动态历史 ---------- */
    for (var k = 29; k <= 37; k++) { var el = SG.byK(k, root); if (el) el.style.display = 'none'; }
    var histTitle = SG.one('history-title');
    var histClear = SG.one('history-clear');
    var histList = document.createElement('div');
    histList.className = 'sg-history-list';
    root.appendChild(histList);

    function clockSvg() {
        return '<svg viewBox="0 0 24 24" width="12" height="12" aria-hidden="true"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 18a8 8 0 1 1 0-16 8 8 0 0 1 0 16zm.75-13h-1.5v5.25l4.3 2.55.75-1.23-3.55-2.1V7z" fill="rgba(181,164,150,1)"/></svg>';
    }

    function paintHistory() {
        var hasHist = history.length > 0;
        if (histTitle) histTitle.style.display = hasHist ? '' : 'none';
        if (histClear) histClear.style.display = hasHist ? '' : 'none';
        histList.style.display = hasHist ? '' : 'none';
        histList.innerHTML = '';
        history.slice(0, 8).forEach(function (h) {
            var row = document.createElement('div');
            row.className = 'sg-hist-item';
            row.innerHTML = '<span class="sg-hist-ic">' + clockSvg() + '</span>' +
                '<span class="sg-hist-text">' + SG.esc(h.keyword) + '</span>' +
                '<button type="button" class="sg-hist-del" aria-label="删除">' +
                '<svg viewBox="0 0 24 24" width="10" height="10" aria-hidden="true"><path d="M18.3 5.71 12 12l6.3 6.29-1.41 1.42L10.59 13.4 4.3 19.71 2.89 18.3 9.18 12 2.89 5.71 4.3 4.29l6.29 6.3 6.3-6.3z" fill="rgba(181,164,150,1)"/></svg></button>';
            row.querySelector('.sg-hist-ic').addEventListener('click', function () { runSearch(h.keyword, true); });
            row.querySelector('.sg-hist-text').addEventListener('click', function () { runSearch(h.keyword, true); });
            row.querySelector('.sg-hist-del').addEventListener('click', function (e) {
                e.stopPropagation();
                SG.api('DELETE', '/api/me/search-history/' + h.id).then(function (data) {
                    history = (data && data.history) || [];
                    paintHistory();
                }).catch(function (err) { SG.toast(err.message || '删除失败', 'error'); });
            });
            histList.appendChild(row);
        });
    }

    if (histClear) {
        SG.tap(histClear, function () {
            if (!history.length) return;
            SG.confirm('清空历史记录', '确定要清空全部搜索历史吗？', { ok: '清空' }).then(function (yes) {
                if (!yes) return;
                SG.api('DELETE', '/api/me/search-history').then(function (data) {
                    history = (data && data.history) || [];
                    paintHistory();
                    SG.toast('已清空搜索历史');
                }).catch(function (err) { SG.toast(err.message || '清空失败', 'error'); });
            });
        });
    }

    /* ---------- 热门搜索 ---------- */
    var HOTS = ['桂花拿铁', '冰美式', '黄油可颂', '提拉米苏', '冷萃', '燕麦奶'];
    HOTS.forEach(function (word) {
        SG.tap([SG.one('hot-' + word), SG.one('hot-label-' + word)], function () { runSearch(word, true); });
    });

    /* ---------- 猜你想喝 ---------- */
    var guessCards = [39, 45];
    guessCards.forEach(function (ck, idx) {
        var card = SG.byK(ck, root);
        var p = guess[idx];
        if (!card) return;
        var children = Array.prototype.slice.call(card.parentNode.children);
        var start = children.indexOf(card);
        var block = children.slice(start, start + 6);
        if (!p) { block.forEach(function (e) { e.style.display = 'none'; }); return; }
        var photo = block[1], name = block[2], desc = block[3];
        var priceVal = block[5];
        if (photo && p.image) { photo.style.backgroundImage = 'url("' + p.image + '")'; photo.style.backgroundSize = 'cover'; photo.style.backgroundPosition = 'center'; }
        if (name) name.textContent = p.name;
        if (desc) desc.textContent = '到店自提 · 约 5 分钟';
        if (priceVal && priceVal.classList.contains('t')) priceVal.textContent = SG.money(p.price);
        block.forEach(function (e) { e.style.cursor = 'pointer'; e.addEventListener('click', function () { SG.go('/product/' + p.id); }); });
    });

    /* ---------- 新客券领取 ---------- */
    function paintPromo() {
        if (!claimable) return;
        var labels = ['promo-btn-label', 'promo-btn'];
        labels.forEach(function (n) {
            SG.tap(SG.one(n), function () {
                if (claimable.claimed) { SG.toast('已经领取过这张优惠券啦'); return; }
                var btn = SG.one('promo-btn');
                if (btn && btn.classList.contains('sg-busy')) return;
                if (btn) btn.classList.add('sg-busy');
                SG.api('POST', '/api/me/coupons/claim', { coupon_id: claimable.id }).then(function (data) {
                    if (btn) btn.classList.remove('sg-busy');
                    claimable.claimed = true;
                    if (SG.boot.me) SG.boot.me = data.me || SG.boot.me;
                    SG.set('promo-btn-label', '已领取');
                    var b = SG.one('promo-btn');
                    if (b) b.style.opacity = '.65';
                    SG.toast((data && data.message) || '领取成功，已放入卡包');
                }).catch(function (err) {
                    if (btn) btn.classList.remove('sg-busy');
                    SG.toast(err.message || '领取失败', 'error');
                });
            });
        });
        if (claimable.claimed) {
            SG.set('promo-btn-label', '已领取');
            var b = SG.one('promo-btn');
            if (b) b.style.opacity = '.65';
        }
    }
    paintPromo();

    /* ---------- 搜索逻辑 ---------- */
    function highlight(text, q) {
        var safe = SG.esc(text || '');
        if (!q) return safe;
        var needle = SG.esc(q);
        if (!needle) return safe;
        var idx = safe.toLowerCase().indexOf(needle.toLowerCase());
        if (idx < 0) return safe;
        return safe.slice(0, idx) + '<em>' + safe.slice(idx, idx + needle.length) + '</em>' + safe.slice(idx + needle.length);
    }

    function renderResults(data) {
        var q = data.q || '';
        var list = data.results || [];
        var html = '<div class="sg-result-head">' + (list.length ? '找到 ' + list.length + ' 款相关商品' : '没有找到与「' + SG.esc(q) + '」相关的商品') + '</div>';
        if (!list.length) {
            html += '<div class="sg-empty"><strong>换个关键词试试</strong>试试「燕麦拿铁」「冰美式」「可颂」等更短的词' +
                '<div style="margin-top:12px"><button type="button" class="sg-ai-chip" data-ai-open="1">✦ 让 AI 咖啡顾问帮你选</button></div></div>';
        } else {
            list.forEach(function (p, idx) {
                html += '<div class="sg-result" data-idx="' + idx + '">' +
                    '<div class="sg-result-photo" style="background-image:url(\'' + SG.esc(p.image) + '\')"></div>' +
                    '<div class="sg-result-main">' +
                    '<div class="sg-result-name">' + highlight(p.name, q) + '</div>' +
                    '<div class="sg-result-en">' + SG.esc(p.name_en || '') + '</div>' +
                    '<div class="sg-result-desc">' + SG.esc(p.short_desc || '') + '</div>' +
                    '</div>' +
                    '<div class="sg-result-side"><span class="sg-result-price">¥' + SG.money(p.price) + '</span>' +
                    '<button type="button" class="sg-result-add" data-add="' + idx + '" aria-label="加入购物车">+</button></div>' +
                    '</div>';
            });
        }
        resultsEl.innerHTML = html;
        resultsEl.style.display = '';
        resultsEl.scrollTop = 0;

        SG.qa('.sg-result', resultsEl).forEach(function (item) {
            var p = list[Number(item.getAttribute('data-idx'))];
            item.addEventListener('click', function (e) {
                if (e.target.closest('[data-add]')) return;
                rememberAndGo(p);
            });
        });
        SG.qa('.sg-result-add', resultsEl).forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                var p = list[Number(btn.getAttribute('data-add'))];
                SG.specSheet(p, { qty: 1, goCart: false, onAdded: function () { /* 保持搜索结果 */ } });
            });
        });
        SG.qa('[data-ai-open]', resultsEl).forEach(function (btn) {
            btn.addEventListener('click', function () {
                SG.advisorSheet('今天有什么推荐？');
            });
        });
    }

    function rememberAndGo(p) {
        var kw = input.value.trim();
        if (kw) {
            SG.api('GET', '/api/me/search?q=' + encodeURIComponent(kw) + '&save=1').then(function (data) {
                if (data && data.history) history = data.history;
                SG.go('/product/' + p.id);
            }).catch(function () { SG.go('/product/' + p.id); });
        } else SG.go('/product/' + p.id);
    }

    function showDefault() {
        resultsEl.style.display = 'none';
        resultsEl.innerHTML = '';
        if (clearEl) clearEl.style.display = 'none';
        histList.style.display = '';
        paintHistory();
        if (window.history && window.history.replaceState) window.history.replaceState({}, '', '/search');
    }

    function doSearch(kw, save) {
        var mySeq = ++seq;
        if (clearEl) clearEl.style.display = kw ? '' : 'none';
        if (!kw) { showDefault(); return; }
        SG.api('GET', '/api/me/search?q=' + encodeURIComponent(kw) + '&save=' + (save ? 1 : 0)).then(function (data) {
            if (mySeq !== seq) return;
            if (data && data.history) history = data.history;
            renderResults(data || { q: kw, results: [] });
            if (save && window.history && window.history.replaceState) {
                window.history.replaceState({}, '', '/search?q=' + encodeURIComponent(kw));
            }
        }).catch(function (err) {
            if (mySeq !== seq) return;
            resultsEl.innerHTML = '<div class="sg-empty">搜索出了点问题，请稍后再试</div>';
            resultsEl.style.display = '';
            SG.toast(err.message || '搜索失败', 'error');
        });
    }

    function runSearch(kw, save) {
        kw = String(kw || '').trim();
        input.value = kw;
        if (timer) clearTimeout(timer);
        doSearch(kw, save !== false);
    }

    input.addEventListener('input', function () {
        var kw = input.value.trim();
        if (clearEl) clearEl.style.display = kw ? '' : 'none';
        if (timer) clearTimeout(timer);
        if (!kw) { seq++; showDefault(); return; }
        timer = setTimeout(function () { doSearch(kw, false); }, 260);
    });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            if (timer) clearTimeout(timer);
            runSearch(input.value, true);
            input.blur();
        }
    });

    if (clearEl) {
        SG.tap(clearEl, function () {
            input.value = '';
            seq++;
            if (timer) clearTimeout(timer);
            showDefault();
            input.focus();
        });
    }
    SG.tap(SG.one('search-field'), function (e) { if (e && e.target !== input) input.focus(); });
    SG.tap(SG.one('search-ic'), function () { input.focus(); });
    SG.tap(SG.one('cancel'), function () { SG.go('/home'); });

    /* ---------- 初始化 ---------- */
    paintHistory();
    input.value = '';
    if (boot.q) {
        input.value = boot.q;
        doSearch(boot.q.trim(), true);
    } else {
        showDefault();
    }
})();
