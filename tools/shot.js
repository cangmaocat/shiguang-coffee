/* 拾光咖啡 · E2E 浏览器驱动
 *
 * 用 Playwright Core 驱动本机已安装的 Chrome / Edge（不额外下载浏览器）。
 * 对上层脚本暴露与原生 CDP 相同的 ws/send/eval/goto/shot 接口。
 * 依赖：npm install（根目录 devDependencies 中的 playwright-core）。
 * 可用环境变量 SHIGUANG_CHROME 指定浏览器可执行文件路径。
 */
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright-core');

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

function findChrome() {
    const candidates = [
        process.env.SHIGUANG_CHROME,
        process.env.PROGRAMFILES && path.join(process.env.PROGRAMFILES, 'Google/Chrome/Application/chrome.exe'),
        process.env['PROGRAMFILES(X86)'] && path.join(process.env['PROGRAMFILES(X86)'], 'Google/Chrome/Application/chrome.exe'),
        process.env['PROGRAMFILES(X86)'] && path.join(process.env['PROGRAMFILES(X86)'], 'Microsoft/Edge/Application/msedge.exe'),
        process.env.PROGRAMFILES && path.join(process.env.PROGRAMFILES, 'Microsoft/Edge/Application/msedge.exe'),
        '/usr/bin/google-chrome',
        '/usr/bin/chromium',
        '/usr/bin/chromium-browser',
        '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
    ].filter(Boolean);
    const found = candidates.find((p) => fs.existsSync(p));
    if (!found) throw new Error('未找到 Chrome/Edge，请设置 SHIGUANG_CHROME 为浏览器可执行文件路径');
    return found;
}

async function launch() {
    const browser = await chromium.launch({
        executablePath: process.env.SHIGUANG_CHROME || findChrome(),
        headless: true,
        args: ['--no-sandbox', '--disable-gpu', '--hide-scrollbars', '--disable-dev-shm-usage'],
    });
    const context = await browser.newContext({
        viewport: { width: 375, height: 812 },
        deviceScaleFactor: 1,
        locale: 'zh-CN',
        timezoneId: 'Asia/Shanghai',
    });
    const page = await context.newPage();
    const cdp = await context.newCDPSession(page);
    const forwarded = ['Runtime.exceptionThrown', 'Runtime.consoleAPICalled', 'Network.responseReceived', 'Log.entryAdded'];
    const ws = {
        addEventListener(_type, handler) {
            for (const event of forwarded) {
                cdp.on(event, (params) => handler({ data: JSON.stringify({ method: event, params }) }));
            }
        },
    };
    return {
        ws,
        send: (method, params = {}) => cdp.send(method, params),
        viewport: (width, height) => page.setViewportSize({ width, height }),
        eval: (expression) => page.evaluate(expression),
        async goto(url, delay = 300) {
            await page.goto(url, { waitUntil: 'load', timeout: 30000 });
            if (delay) await sleep(delay);
        },
        async shot(file) {
            fs.mkdirSync(path.dirname(file), { recursive: true });
            await page.screenshot({ path: file });
        },
        close: () => browser.close(),
    };
}

module.exports = { launch, sleep };
