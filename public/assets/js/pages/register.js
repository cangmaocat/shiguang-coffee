/* 注册页：昵称 + 手机号 + 验证码（演示环境自动回填）+ 密码 + 协议勾选 */
(function () {
    function addInput(left, top, width, height, fs, type, placeholder, maxlength) {
        var input = document.createElement('input');
        input.className = 'sg-input';
        input.type = type || 'text';
        input.style.left = left + 'px';
        input.style.top = top + 'px';
        input.style.width = width + 'px';
        input.style.height = height + 'px';
        input.style.fontSize = fs + 'px';
        input.placeholder = placeholder || '';
        if (maxlength) input.setAttribute('maxlength', String(maxlength));
        input.setAttribute('autocomplete', 'off');
        SG.root.appendChild(input);
        return input;
    }

    SG.qa('[data-name^="field-ph-"]', SG.root).forEach(function (el) { el.style.visibility = 'hidden'; });

    var nick = addInput(70, 213.33, 250, 22, 13, 'text', '给自己起个昵称', 12);
    var phone = addInput(70, 277.33, 250, 22, 13, 'tel', '请输入手机号', 11);
    phone.setAttribute('inputmode', 'numeric');
    var code = addInput(70, 341.33, 190, 22, 13, 'text', '请输入验证码', 6);
    code.setAttribute('inputmode', 'numeric');
    var pwd = addInput(70, 405.33, 225, 22, 13, 'password', '设置登录密码（8-16 位）', 16);

    var agree = false;
    var check = SG.one('agree-check');
    if (check) check.style.display = 'none';
    function toggleAgree() {
        agree = !agree;
        if (check) check.style.display = agree ? '' : 'none';
    }
    SG.tap([SG.one('agree-box'), SG.one('agree-1'), SG.one('agree-3')], toggleAgree);

    function openDoc(title, text) {
        SG.openSheet({
            title: title,
            html: '<p>' + SG.esc(text) + '</p>',
            mount: function (body) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'sg-btn sg-btn-block';
                btn.textContent = '我知道了';
                btn.addEventListener('click', function () { SG.closeSheet(); });
                body.appendChild(btn);
            }
        });
    }
    SG.tap(SG.one('agree-2'), function () {
        openDoc('用户协议', '欢迎使用拾光咖啡点单服务。本演示项目用于课程实训：下单、支付与积分兑换均在本地模拟环境完成，不产生真实扣款。请妥善保管账号与密码，勿在公共场所泄露验证码。');
    });
    SG.tap(SG.one('agree-4'), function () {
        openDoc('隐私政策', '我们仅收集完成点单所必需的信息（昵称、手机号、取餐记录）。演示环境中的验证码为固定演示码，不会向你发送真实短信；你的数据只保存在本机数据库中，不会用于任何商业用途。');
    });

    SG.tap([SG.one('back-login'), SG.one('to-login')], function () { SG.go('/login'); });

    // 获取验证码
    var send = SG.one('field-right-请输入验证码');
    var timer = null;
    SG.tap(send, function () {
        if (timer) return;
        var p = phone.value.trim();
        if (!/^1[3-9]\d{9}$/.test(p)) { SG.toast('请输入正确的 11 位手机号', 'error'); phone.focus(); return; }
        send.classList.add('sg-busy');
        SG.api('POST', '/api/auth/code', { phone: p }).then(function (data) {
            send.classList.remove('sg-busy');
            if (data.debug_code) code.value = data.debug_code;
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

    var btn = SG.one('register-btn');
    var submitting = false;
    function submit() {
        if (submitting) return;
        var payload = {
            nickname: nick.value.trim(),
            phone: phone.value.trim(),
            code: code.value.trim(),
            password: pwd.value,
            agree: agree
        };
        if (payload.nickname.length < 2 || payload.nickname.length > 12) { SG.toast('昵称需为 2-12 个字', 'error'); nick.focus(); return; }
        if (!/^1[3-9]\d{9}$/.test(payload.phone)) { SG.toast('请输入正确的 11 位手机号', 'error'); phone.focus(); return; }
        if (!payload.code) { SG.toast('请输入验证码', 'error'); code.focus(); return; }
        if (payload.password.length < 8 || payload.password.length > 16) { SG.toast('密码长度需为 8-16 位', 'error'); pwd.focus(); return; }
        if (!agree) { SG.toast('请先阅读并同意用户协议与隐私政策', 'error'); return; }
        submitting = true;
        btn.classList.add('sg-busy');
        SG.api('POST', '/api/auth/register', payload).then(function (data) {
            SG.go((data && data.redirect) || '/home');
        }).catch(function (err) {
            submitting = false;
            btn.classList.remove('sg-busy');
            SG.toast(err.message, 'error');
        });
    }
    SG.tap(btn, submit);
    pwd.addEventListener('keydown', function (e) { if (e.key === 'Enter') submit(); });
    code.addEventListener('keydown', function (e) { if (e.key === 'Enter') pwd.focus(); });
})();
