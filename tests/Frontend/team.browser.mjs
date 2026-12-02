import { execFileSync } from 'node:child_process';
import { createServer } from 'node:http';
import { readFile, writeFile, mkdir } from 'node:fs/promises';
import { resolve, extname, sep } from 'node:path';
import assert from 'node:assert/strict';
import { setTimeout as delay } from 'node:timers/promises';
import { browserHarness } from './browser-harness.mjs';

const root = resolve(import.meta.dirname, '../..'), output = resolve(root, 'storage/app/team-ui');
await mkdir(output, { recursive: true });
execFileSync('php', ['tests/Fixtures/render-team.php'], { cwd: root, stdio: 'inherit' });
let status = 401, posts = 0, disconnect = false;
const server = createServer(async (req, res) => {
    const url = new URL(req.url, 'http://127.0.0.1:4180');
    if (req.method === 'POST') {
        assert.equal(url.pathname, '/fixture-login'); assert.equal(url.search, '');
        const chunks = []; for await (const chunk of req) chunks.push(chunk);
        const body = Buffer.concat(chunks).toString();
        assert.ok(body.includes('name="email"')); assert.ok(body.includes('name="password"')); assert.ok(body.includes('name="_token"'));
        assert.equal(body.includes('name="role"'), false, 'UI role is never an authorization field');
        posts++; await delay(240);
        if (disconnect) { req.socket.destroy(); return; }
        res.writeHead(status, { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' });
        res.end(JSON.stringify(status === 422 ? { errors: { email: ['Akun tidak valid (simulasi).'] } } : {})); return;
    }
    const publicRoot = resolve(root, 'public');
    const file = /\.(css|js|svg|png|woff2?)$/.test(url.pathname) ? resolve(publicRoot, '.' + url.pathname) : resolve(output, (url.pathname.slice(1) || 'login') + '.html');
    if (!file.startsWith(publicRoot + sep) && !file.startsWith(output + sep)) { res.writeHead(403); res.end(); return; }
    try {
        const mime = { '.css': 'text/css', '.js': 'text/javascript', '.svg': 'image/svg+xml', '.png': 'image/png', '.woff2': 'font/woff2', '.woff': 'font/woff' };
        const contents = await readFile(file);
        res.writeHead(200, { 'Content-Type': mime[extname(file)] || 'text/html; charset=utf-8', 'Cache-Control': 'no-store' }); res.end(contents);
    } catch { res.writeHead(404); res.end(); }
});
await new Promise(done => server.listen(4180, '127.0.0.1', done));
let browser;
try {
    browser = await browserHarness(output, 9231);
    const { cdp, evaluate, until, screenshot, errors } = browser;
    const go = async (path, component = 'teamPortal') => {
        await cdp('Page.navigate', { url: 'http://127.0.0.1:4180/' + path });
        await until(`document.readyState === 'complete' && !!document.querySelector('[x-data*=${component}]')?._x_dataStack`);
        await evaluate('document.fonts.ready');
    };
    const click = selector => evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);
    const choose = async role => { await click(`[x-ref=${role}]`); await until('document.activeElement.id === "team-identifier"'); };
    const checkLayout = async label => {
        assert.equal(await evaluate('document.documentElement.scrollWidth <= innerWidth'), true, 'No overflow: ' + label);
        assert.equal(await evaluate('[...document.images].every(image => image.complete && image.naturalWidth > 0)'), true, 'Assets loaded: ' + label);
    };
    for (const width of [390, 768, 1024, 1440]) {
        await cdp('Emulation.setDeviceMetricsOverride', { width, height: width === 390 ? 844 : 1024, deviceScaleFactor: 1, mobile: false });
        await go('login', 'teamLogin'); await checkLayout('login-choice-' + width); await screenshot(`team-login-choice-${width}`);
        await choose('owner'); await checkLayout('login-' + width); await screenshot(`team-login-${width}`);
        await click('.team-login-submit');
        assert.equal(await evaluate('document.querySelector("#team-identifier-error").textContent'), 'Email wajib diisi.');
        assert.equal(await evaluate('document.activeElement.id'), 'team-identifier');
        await evaluate('document.querySelector("#team-identifier").value="ui@example.test"; document.querySelector("#team-password").value="transient-ui-test"');
        await click('.team-password-control button'); assert.equal(await evaluate('document.querySelector("#team-password").type'), 'text');
        await click('.team-login-submit');
        assert.equal(await evaluate('document.querySelector("#team-password").value'), '');
        assert.match(await evaluate('document.querySelector(".team-auth-message").textContent'), /belum tersedia/);
        assert.equal(posts, 0);
        await screenshot(`team-login-unavailable-${width}`);
        for (const role of ['owner', 'admin', 'editor']) {
            await go(role); await checkLayout(role + '-' + width); await screenshot(`team-${role}-${width}`);
            assert.equal(await evaluate('document.querySelectorAll(".team-stat").length'), 4);
            const arrowWidth = await evaluate('document.querySelector(".team-select-wrap img").getBoundingClientRect().width');
            assert.equal(arrowWidth, width >= 1024 ? 22 : 23);
            if (role === 'owner') assert.equal(await evaluate('document.querySelector(".team-new-booking img").getBoundingClientRect().width'), width >= 1024 ? 15 : 13);
            if (width < 1024) {
                await click('.team-menu-toggle'); await until('document.querySelector("#team-mobile-menu").open');
                assert.equal(await evaluate('!!document.activeElement.closest("#team-mobile-menu")'), true);
                if (width === 390) await screenshot(`team-${role}-menu-390`);
                await cdp('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Escape', code: 'Escape', windowsVirtualKeyCode: 27, nativeVirtualKeyCode: 27 });
                await cdp('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Escape', code: 'Escape', windowsVirtualKeyCode: 27, nativeVirtualKeyCode: 27 });
                await until('!document.querySelector("#team-mobile-menu").open && document.documentElement.style.overflow !== "hidden"');
                await until('document.activeElement.getAttribute("aria-label") === "Buka menu tim"');
            } else {
                assert.notEqual(await evaluate('getComputedStyle(document.querySelector(".team-sidebar")).display'), 'none');
                await click('.team-sidebar a[aria-current=page]');
                assert.equal(await evaluate('location.hash'), '#tim-ringkasan');
            }
            await click('.team-profile summary'); assert.equal(await evaluate('document.querySelector(".team-profile").open'), true);
            await click('.team-profile .team-logout');
            await until('document.querySelector(".team-notice").textContent.includes("Sesi belum diakhiri")');
            assert.equal(await evaluate('location.pathname'), '/' + role, 'No fake logout navigation');
            await go(role + '-empty'); await checkLayout(role + '-empty-' + width);
            assert.equal(await evaluate('document.querySelectorAll(".team-new-booking").length'), 0);
            assert.equal(await evaluate('[...document.querySelectorAll(".team-stat dd")].every(el => el.textContent.trim() === "—")'), true);
            if (width === 390 || width === 1440) await screenshot(`team-${role}-empty-${width}`);
        }
        console.log('PASS login, three dashboards, empty states, assets, menu/profile and overflow:', width);
    }
    await go('owner');
    await evaluate('const select=document.querySelector("#team-project-filter"); select.value="selesai"; select.dispatchEvent(new Event("change", {bubbles:true}))');
    await until('[...document.querySelectorAll(".team-project-card")].filter(el => getComputedStyle(el).display !== "none").length === 1');
    await go('admin');
    const month = await evaluate('document.querySelector(".team-calendar-heading p").textContent');
    await click('.team-calendar [aria-label="Bulan berikutnya"]');
    await until(`document.querySelector('.team-calendar-heading p').textContent !== ${JSON.stringify(month)}`);
    await go('editor');
    assert.equal(await evaluate('document.querySelector(".team-navigation").textContent.includes("Permintaan Booking")'), false);
    assert.equal(await evaluate('document.querySelector(".team-task-list").textContent.includes("21 Desember 2026")'), true);
    for (const path of ['guest', 'wrong-role']) {
        await go(path); assert.equal(await evaluate('document.body.textContent.includes("PRIVATE-UI-RECORD")'), false);
        assert.equal(await evaluate('document.querySelectorAll(".team-stat").length'), 0);
    }
    await go('login-connected', 'teamLogin'); await choose('admin');
    const fill = () => evaluate('document.querySelector("#team-identifier").value="ui@example.test"; document.querySelector("#team-password").value="transient-ui-test"');
    const before = posts;
    await fill(); await click('.team-login-submit'); await click('.team-login-submit');
    await until('document.querySelector(".team-login-submit").disabled');
    await screenshot('team-login-loading-1440');
    await until('!document.querySelector(".team-login-submit").disabled');
    assert.equal(posts, before + 1);
    assert.equal(await evaluate('document.querySelector("#team-password").value'), '');
    for (const code of [422, 419, 429, 501, 500, 200]) {
        status = code; await fill(); await click('.team-login-submit');
        await until('!document.querySelector(".team-login-submit").disabled');
        assert.ok(await evaluate('document.querySelector(".team-auth-message").textContent'));
        assert.equal(await evaluate('location.pathname'), '/login-connected');
        assert.equal(await evaluate('document.querySelector("#team-password").value'), '');
    }
    disconnect = true; await fill(); await click('.team-login-submit'); await until('!document.querySelector(".team-login-submit").disabled');
    assert.match(await evaluate('document.querySelector(".team-auth-message").textContent'), /tidak dapat dihubungi/);
    assert.deepEqual(errors, []);
    await writeFile(resolve(output, 'browser-results.json'), JSON.stringify({ result: 'passed', viewports: [390,768,1024,1440], fixturesOnly: true, posts, browserErrors: errors }, null, 2));
    console.log('PASS status filter, calendar, assigned tasks, presentation guards, loading, POST/CSRF and auth failures');
    console.log('Screenshots:', output);
} finally { if (browser) { await browser.cdp('Browser.close').catch(() => {}); browser.close(); } await new Promise(done => server.close(done)); }
