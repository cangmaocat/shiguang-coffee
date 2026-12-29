/* 登录页：密码登录（演示账号已预填）+ 忘记密码 + 演示第三方登录占位 */
(function () {
    var DEMO_PHONE = '13800138000';
    var DEMO_PASSWORD = 'coffee888';

    function addInput(left, top, width, height, fs, type) {
        var input = document.createElement('input');
        input.className = 'sg-input';
        input.type = type || 'text';
        input.style.left = left + 'px';
        input.style.top = top + 'px';
        input.style.width = width + 'px';
        input.style.height = height + 'px';
        input.style.fontSize = fs + 'px';
        if (type === 'password') input.style.letterSpacing = '2px';
        input.setAttribute('autocomplete', 'off');
        SG.root.appendChild(input);
        return input;
    }

    ['field-value-请输入手机号', 'field-value-请输入密码'].forEach(function (n) {
        SG.byName(n).forEach(function (el) { el.style.visibility = 'hidden'; });
    });

    var phone = addInput(70, 255.785, 210, 22, 13.5, 'tel');
    phone.value = DEMO_PHONE;
    phone.placeholder = '请输入手机号';
    phone.setAttribute('inputmode', 'numeric');
    phone.setAttribute('maxlength', '11');

    var pwd = addInput(70, 321.785, 210, 22, 13.5, 'password');
    pwd.value = DEMO_PASSWORD;
    pwd.placeholder = '请输入密码';
    pwd.setAttribute('maxlength', '16');

    var btn = SG.one('login-btn');
    var submitting = false;

    function submit() {
        if (submitting) return;
        var p = phone.value.trim();
        var pw = pwd.value;
        if (!/^1[3-9]\d{9}$/.test(p)) { SG.toast('请输入正确的 11 位手机号', 'error'); phone.focus(); return; }
        if (!pw) { SG.toast('请输入密码', 'error'); pwd.focus(); return; }
        submitting = true;
        btn.classList.add('sg-busy');
        SG.api('POST', '/api/auth/login', { phone: p, password: pw }).then(function (data) {
            SG.go((data && data.redirect) || '/home');
        }).catch(function (err) {
            submitting = false;
            btn.classList.remove('sg-busy');
            SG.toast(err.message, 'error');
        });
    }
    SG.tap(btn, submit);
    pwd.addEventListener('keydown', function (e) { if (e.key === 'Enter') submit(); });
    phone.addEventListener('keydown', function (e) { if (e.key === 'Enter') pwd.focus(); });

    // 眼睛：显示 / 隐藏密码
    var eye = SG.byK(19);
    var eyeOn = false;
    SG.tap(eye, function () {
        eyeOn = !eyeOn;
        pwd.type = eyeOn ? 'text' : 'password';
        eye.style.opacity = eyeOn ? '0.45' : '1';
        pwd.style.letterSpacing = eyeOn ? '0' : '2px';
    });

    SG.tap(SG.one('to-register'), function () { SG.go('/register'); });

    // 微信 / Apple：演示占位，直接登录演示账号
    function demoThird() {
        if (submitting) return;
        submitting = true;
        SG.api('POST', '/api/auth/demo-login', {}).then(function (data) {
            SG.go((data && data.redirect) || '/home');
        }).catch(function (err) {
            submitting = false;
            SG.toast(err.message, 'error');
        });
    }
    SG.tap(SG.byName('wechat-btn').concat(SG.byName('apple-btn')), demoThird);

    // 忘记密码：手机号 + 验证码 + 新密码
    SG.tap(SG.one('forgot'), function () {
        SG.openSheet({
            title: '找回密码',
            html: '' +
                '<label class="sg-field-label">手机号</label>' +
                '<input class="sg-field" id="fp-phone" type="tel" maxlength="11" value="' + SG.esc(phone.value) + '" placeholder="请输入手机号">' +
                '<label class="sg-field-label">验证码</label>' +
                '<div style="display:flex;gap:10px;align-items:flex-start">' +
                '<input class="sg-field" id="fp-code" type="text" maxlength="6" placeholder="请输入验证码" style="flex:1;min-width:0">' +
                '<button type="button" class="sg-btn sg-btn-sm" id="fp-send" style="flex:none;margin-top:4px;height:46px;border-radius:14px">获取验证码</button>' +
                '</div>' +
                '<label class="sg-field-label">新密码</label>' +
                '<input class="sg-field" id="fp-pwd" type="password" maxlength="16" placeholder="设置新密码（8-16 位）">' +
                '<div class="sg-sheet-actions">' +
                '<button type="button" class="sg-btn sg-btn-line" data-act="cancel">取消</button>' +
                '<button type="button" class="sg-btn" data-act="ok">重置密码</button>' +
                '</div>',
            mount: function (body, handle) {
                var p = body.querySelector('#fp-phone');
                var c = body.querySelector('#fp-code');
                var n = body.querySelector('#fp-pwd');
                var send = body.querySelector('#fp-send');
                var timer = null;
                body.querySelector('[data-act="cancel"]').addEventListener('click', function () { SG.closeSheet(); });
                send.addEventListener('click', function () {
                    if (timer) return;
                    if (!/^1[3-9]\d{9}$/.test(p.value.trim())) { SG.toast('请输入正确的 11 位手机号', 'error'); return; }
                    send.classList.add('sg-busy');
                    SG.api('POST', '/api/auth/code', { phone: p.value.trim() }).then(function (data) {
                        send.classList.remove('sg-busy');
                        if (data.debug_code) c.value = data.debug_code;
                        SG.toast(data.message || '验证码已发送');
                        var left = 60;
                        send.classList.add('sg-busy');
                        send.textContent = left + 's';
                        timer = setInterval(function () {
                            left -= 1;
                            if (left <= 0) {
                                clearInterval(timer); timer = null;
                                send.classList.remove('sg-busy');
                                send.textContent = '获取验证码';
                            } else {
                                send.textContent = left + 's';
                            }
                        }, 1000);
                    }).catch(function (err) {
                        send.classList.remove('sg-busy');
                        SG.toast(err.message, 'error');
                    });
                });
                body.querySelector('[data-act="ok"]').addEventListener('click', function (ev) {
                    var b = ev.currentTarget;
                    var payload = { phone: p.value.trim(), code: c.value.trim(), password: n.value };
                    if (!/^1[3-9]\d{9}$/.test(payload.phone)) { SG.toast('请输入正确的 11 位手机号', 'error'); return; }
                    if (!payload.code) { SG.toast('请输入验证码', 'error'); return; }
                    if (payload.password.length < 8 || payload.password.length > 16) { SG.toast('密码长度需为 8-16 位', 'error'); return; }
                    b.classList.add('sg-busy');
                    SG.api('POST', '/api/auth/reset-password', payload).then(function (data) {
                        SG.closeSheet();
                        phone.value = payload.phone;
                        pwd.value = '';
                        SG.toast(data.message || '密码已重置');
                        setTimeout(function () { try { pwd.focus(); } catch (e) {} }, 300);
                    }).catch(function (err) {
                        b.classList.remove('sg-busy');
                        SG.toast(err.message, 'error');
                    });
                });
            }
        });
    });
})();
