// Dependency-free Chrome DevTools browser verification. Run after npm run build.
// Uses isolated Blade fixtures, a local test HTTP server and a temporary Chrome profile.
import { spawn, execFileSync } from 'node:child_process';
import { createServer } from 'node:http';
import { readFile, writeFile, mkdir, access } from 'node:fs/promises';
import { resolve, extname } from 'node:path';
import assert from 'node:assert/strict';
import { setTimeout as delay } from 'node:timers/promises';

const root = resolve(import.meta.dirname, '../..');
const output = resolve(root, 'storage/app/booking-ui');
await mkdir(output, { recursive: true });
execFileSync('php', ['tests/Fixtures/render-booking.php'], { cwd: root, stdio: 'inherit' });
let postStatus = 501, posts = 0;
const server = createServer(async (req, res) => {
    const pathname = new URL(req.url, 'http://127.0.0.1').pathname;
    if (req.method === 'POST') {
        posts++;
        req.resume();
        if (postStatus === 303) { res.writeHead(303, { Location: '/booking/terkirim' }); res.end(); return; }
        res.writeHead(postStatus, { 'Content-Type': 'application/json' });
        res.end(JSON.stringify(postStatus === 201 ? { pengajuan_tersimpan: true } : postStatus === 422 ? { errors: { nomor_whatsapp: ['Nomor WhatsApp ditolak server pengujian.'] } } : { message: 'Belum diimplementasikan.' }));
        return;
    }
    const fixture = pathname === '/blocked' ? 'blocked' : pathname === '/empty' ? 'empty' : pathname === '/booking/terkirim' ? 'receipt' : 'default';
    const file = /\.(css|js|svg|png|woff2?)$/.test(pathname) ? resolve(root, 'public', '.' + pathname) : resolve(output, fixture + '.html');
    if (!file.startsWith(resolve(root, 'public') + '\\') && !file.startsWith(output + '\\')) { res.writeHead(403); res.end(); return; }
    try {
        const mime = { '.css': 'text/css', '.js': 'text/javascript', '.svg': 'image/svg+xml', '.png': 'image/png', '.woff2': 'font/woff2', '.woff': 'font/woff' };
        res.writeHead(200, { 'Content-Type': mime[extname(file)] || 'text/html; charset=utf-8' });
        res.end(await readFile(file));
    } catch { res.writeHead(404); res.end(); }
});
await new Promise(done => server.listen(4176, '127.0.0.1', done));
const chromeCandidates = [process.env.CHROME_PATH, 'C:/Program Files/Google/Chrome/Application/chrome.exe', 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe'].filter(Boolean);
let executable;
for (const candidate of chromeCandidates) { try { await access(candidate); executable = candidate; break; } catch {} }
assert.ok(executable, 'Set CHROME_PATH to a Chrome/Edge executable');
const chrome = spawn(executable, ['--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check', '--remote-debugging-port=9227', `--user-data-dir=${resolve(output, 'chrome-profile')}`, 'about:blank'], { windowsHide: true, stdio: 'ignore' });
let ws;
const browserErrors = [];
try {
    let target;
    for (let i = 0; i < 100; i++) {
        try { target = (await (await fetch('http://127.0.0.1:9227/json')).json()).find(item => item.type === 'page'); if (target) break; } catch {}
        await delay(100);
    }
    assert.ok(target, 'Chrome debugging target is available');
    ws = new WebSocket(target.webSocketDebuggerUrl);
    await new Promise(done => ws.addEventListener('open', done, { once: true }));
    let id = 0;
    const pending = new Map();
    ws.addEventListener('message', ({ data }) => {
        const message = JSON.parse(data);
        if (message.id) {
            const request = pending.get(message.id); pending.delete(message.id);
            message.error ? request.reject(message.error) : request.resolve(message.result);
        }
        if (message.method === 'Runtime.exceptionThrown') browserErrors.push(message.params.exceptionDetails.text + ': ' + message.params.exceptionDetails.exception?.description);
    });
    const cdp = (method, params = {}) => new Promise((resolve, reject) => { const key = ++id; pending.set(key, { resolve, reject }); ws.send(JSON.stringify({ id: key, method, params })); });
    const evaluate = async expression => {
        const result = await cdp('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
        if (result.exceptionDetails) throw new Error(result.exceptionDetails.exception?.description || result.exceptionDetails.text);
        return result.result.value;
    };
    const until = async expression => { for (let i = 0; i < 100; i++) { if (await evaluate(expression)) return; await delay(50); } throw new Error('Timed out: ' + expression + '\n' + JSON.stringify(await evaluate('({ active: document.activeElement.outerHTML.slice(-1000), date: document.querySelector("[name=tanggal_diminta]")?.value })')) + '\n' + JSON.stringify(browserErrors)); };
    const go = async path => { await cdp('Page.navigate', { url: 'http://127.0.0.1:4176' + path }); await until('document.readyState === "complete" && !!document.querySelector("[x-data*=bookingForm]")?._x_dataStack'); await evaluate('document.fonts.ready'); };
    const click = selector => evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);
    const screenshot = async name => {
        const { data } = await cdp('Page.captureScreenshot', { format: 'png', captureBeyondViewport: true });
        await writeFile(resolve(output, name + '.png'), Buffer.from(data, 'base64'));
    };
    await cdp('Page.enable'); await cdp('Runtime.enable');
    for (const width of [390, 768, 1024, 1440]) {
        await cdp('Emulation.setDeviceMetricsOverride', { width, height: width === 390 ? 844 : 1024, deviceScaleFactor: 1, mobile: false });
        await go('/booking');
        assert.equal(await evaluate('document.documentElement.scrollWidth <= innerWidth'), true, 'No horizontal overflow: ' + width);
        const widths = await evaluate('[...document.querySelectorAll(".booking-main-actions > *")].map(el => el.getBoundingClientRect().width)');
        assert.ok(Math.abs(widths[0] - widths[1]) < 1, 'Equal action widths: ' + width);
        assert.equal(await evaluate('document.querySelector("[name=paket_layanan_id]:checked").value'), '901');
        assert.equal(await evaluate('[...document.images].every(image => image.complete && image.naturalWidth > 0)'), true, 'Assets loaded: ' + width);
        await screenshot('booking-' + width);
        await click('[aria-label="Buka kalender"]');
        await until('document.querySelector("#booking-calendar").getBoundingClientRect().height > 0 && !!document.activeElement.dataset.date');
        assert.equal(await evaluate('document.documentElement.scrollWidth <= innerWidth'), true, 'Calendar fits: ' + width);
        await screenshot('calendar-' + width);
        await cdp('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Escape', code: 'Escape' });
        await until('document.activeElement.getAttribute("aria-label") === "Buka kalender"');
        console.log('PASS viewport, equal buttons, assets, calendar and Escape:', width);
    }
    await go('/booking'); await click('[type=submit]');
    assert.equal(posts, 0, 'Invalid form never POSTs');
    assert.equal(await evaluate('document.activeElement.id'), 'nama');
    assert.equal(await evaluate('[...document.querySelectorAll(".booking-error")].filter(el => el.textContent.trim()).length'), 5);
    await screenshot('booking-validation');
    const fill = () => evaluate(`(() => { const values = { nama: 'Pelanggan Simulasi UI', nomor_whatsapp: '081234567890', jenis_acara: 'Acara simulasi', lokasi: 'Lokasi simulasi' }; for (const [name,value] of Object.entries(values)) document.querySelector('[name='+name+']').value=value; const state = Alpine.$data(document.querySelector('[x-data*=bookingForm]')); state.date=state.today; })()`);
    await fill(); await click('[type=submit]'); await until('document.querySelector(".booking-dialog").open');
    await screenshot('booking-confirmation');
    // Native dialog keeps Tab navigation within the panel.
    await cdp('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Tab', code: 'Tab' });
    assert.equal(await evaluate('!!document.activeElement.closest(".booking-dialog")'), true);
    await click('.booking-dialog .booking-primary');
    await until('document.querySelector("#booking-dialog-message").textContent.includes("belum tersedia")');
    assert.equal(await evaluate('document.body.textContent.includes("Permintaanmu sudah terkirim")'), false);
    assert.equal(await evaluate('document.querySelector("[name=nama]").value'), 'Pelanggan Simulasi UI');
    await screenshot('booking-backend-unavailable');
    console.log('PASS validation, focus, confirmation, 501 failure and retained input');
    postStatus = 422;
    await go('/booking'); await fill(); await click('[type=submit]'); await click('.booking-dialog .booking-primary');
    await until('document.querySelector("#nomor_whatsapp-error").textContent.includes("ditolak server")');
    assert.equal(await evaluate('document.activeElement.id'), 'nomor_whatsapp');
    console.log('PASS backend 422 field error and focus');
    postStatus = 200;
    await go('/booking'); await fill(); await click('[type=submit]'); await click('.booking-dialog .booking-primary');
    await until('document.querySelector("#booking-dialog-message").textContent.includes("belum dapat dikonfirmasi")');
    assert.equal(await evaluate('location.pathname'), '/booking');
    console.log('PASS unexpected HTTP 200 never displays false success');
    await go('/blocked'); await click('[aria-label="Buka kalender"]');
    await until('!!document.activeElement.dataset.date');
    const blocked = await evaluate('Alpine.$data(document.querySelector("[x-data*=bookingForm]")).unavailable[0]');
    await evaluate(`(() => { const input = document.querySelector('[name=tanggal_diminta]'); input.value = '${blocked}'; input.dispatchEvent(new Event('input', { bubbles: true })); input.dispatchEvent(new Event('change', { bubbles: true })); })()`);
    await until('document.querySelector("[name=tanggal_diminta]").value === "" && document.querySelector("#tanggal_diminta-error").textContent.includes("tidak tersedia")');
    await click(`[data-date="${blocked}"]`);
    assert.equal(await evaluate('document.querySelector("[name=tanggal_diminta]").value'), '');
    assert.equal(await evaluate(`document.querySelector('[data-date="${blocked}"]').getAttribute('aria-disabled')`), 'true');
    await evaluate(`document.querySelector('[data-date="${blocked}"]').focus()`);
    await screenshot('calendar-blocked-fixture');
    await cdp('Input.dispatchKeyEvent', { type: 'keyDown', key: 'ArrowRight', code: 'ArrowRight' });
    await until(`document.activeElement.dataset.date && document.activeElement.dataset.date !== '${blocked}'`);
    await cdp('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13, nativeVirtualKeyCode: 13 });
    await cdp('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13, nativeVirtualKeyCode: 13 });
    await until('document.querySelector("[name=tanggal_diminta]").value !== ""');
    console.log('PASS blocked dates, keyboard arrows/Enter and tooltip');
    await go('/empty'); assert.equal(await evaluate('document.querySelector("[type=submit]").disabled'), true);
    postStatus = 201;
    await go('/booking'); await fill(); await click('[type=submit]'); await click('.booking-dialog .booking-primary');
    await until('document.querySelector("#booking-dialog-title").textContent === "Permintaan berhasil dikirim"');
    assert.equal(await evaluate('location.pathname'), '/booking');
    assert.equal(await evaluate('document.body.textContent.includes("WVS-")'), false);
    assert.equal(await evaluate('document.querySelector(".booking-main-actions button").disabled'), true);
    console.log('PASS empty state and success popup without a booking code or redirect');
    assert.deepEqual(browserErrors, [], 'No JavaScript exceptions');
    await writeFile(resolve(output, 'browser-results.json'), JSON.stringify({ viewports: [390,768,1024,1440], posts, browserErrors, result: 'passed', fixturesOnly: true }, null, 2));
    console.log('Browser checks passed. Screenshots:', output);
} finally { ws?.close(); chrome.kill(); await new Promise(done => server.close(done)); }
