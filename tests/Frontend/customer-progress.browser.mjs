import { execFileSync } from 'node:child_process';
import { createServer } from 'node:http';
import { readFile, writeFile, mkdir } from 'node:fs/promises';
import { resolve, extname, sep } from 'node:path';
import assert from 'node:assert/strict';
import { setTimeout as delay } from 'node:timers/promises';
import { browserHarness } from './browser-harness.mjs';

const root = resolve(import.meta.dirname, '../..'), output = resolve(root, 'storage/app/progress-ui');
await mkdir(output, { recursive: true });
execFileSync('php', ['tests/Fixtures/render-progress.php'], { cwd: root, stdio: 'inherit' });
let mode = 'found', posts = 0;
const server = createServer(async (req, res) => {
    const url = new URL(req.url, 'http://127.0.0.1:4178');
    const isPost = req.method === 'POST';
    if (isPost) {
        assert.equal(url.pathname, '/cek-progres'); assert.equal(url.search, '');
        const buffers = []; for await (const chunk of req) buffers.push(chunk);
        const body = Buffer.concat(buffers).toString();
        assert.ok(body.includes('name="kode_booking"')); assert.ok(body.includes('name="_token"'));
        posts++;
        await delay(180);
        if (/^\d+$/.test(mode)) {
            res.writeHead(Number(mode), { 'Content-Type': 'application/json' });
            res.end(mode === '422' ? JSON.stringify({ errors: { kode_booking: ['Kode tidak valid menurut server simulasi.'] } }) : '{}'); return;
        }
        if (mode === 'disconnect') { req.socket.destroy(); return; }
        if (mode === 'malformed') { res.writeHead(200, { 'Content-Type': 'text/html' }); res.end('<html><body>Halaman tanpa hasil</body></html>'); return; }
    }
    const fixture = isPost ? mode : url.pathname.startsWith('/preview/') ? url.pathname.split('/').pop() : 'idle';
    const publicRoot = resolve(root, 'public');
    const file = /\.(css|js|svg|png|woff2?)$/.test(url.pathname) ? resolve(publicRoot, '.' + url.pathname) : resolve(output, fixture + '.html');
    if (!file.startsWith(publicRoot + sep) && !file.startsWith(output + sep)) { res.writeHead(403); res.end(); return; }
    try {
        const mime = { '.css': 'text/css', '.js': 'text/javascript', '.svg': 'image/svg+xml', '.png': 'image/png', '.woff2': 'font/woff2', '.woff': 'font/woff' };
        res.writeHead(200, { 'Content-Type': mime[extname(file)] || 'text/html; charset=utf-8', 'Cache-Control': 'no-store' }); res.end(await readFile(file));
    } catch { res.writeHead(404); res.end(); }
});
await new Promise(done => server.listen(4178, '127.0.0.1', done));
let browser;
try {
    browser = await browserHarness(output, 9229);
    const { cdp, evaluate, until, screenshot, errors } = browser;
    const go = async path => {
        await cdp('Page.navigate', { url: 'http://127.0.0.1:4178' + path });
        await until('document.readyState === "complete" && !!document.querySelector("[x-data*=customerProgress]")?._x_dataStack');
        await evaluate('document.fonts.ready');
    };
    const submit = async () => {
        await evaluate('document.querySelector("#kode_booking").value="UI-SIMULASI"; document.querySelector(".customer-progress-search form").requestSubmit()');
        await until('!Alpine.$data(document.querySelector("[x-data*=customerProgress]")).loading');
    };
    const stateIs = value => until(`Alpine.$data(document.querySelector('[x-data*=customerProgress]')).state === '${value}'`);
    for (const width of [390, 768, 1024, 1440]) {
        await cdp('Emulation.setDeviceMetricsOverride', { width, height: width === 390 ? 844 : 1024, deviceScaleFactor: 1, mobile: false });
        for (const fixture of ['idle', 'found', 'booking-only', 'not-found']) {
            await go(fixture === 'idle' ? '/cek-progres' : '/preview/' + fixture);
            assert.equal(await evaluate('document.documentElement.scrollWidth <= innerWidth'), true, `No overflow: ${width}/${fixture}`);
            assert.equal(await evaluate('[...document.images].every(image => image.complete && image.naturalWidth > 0)'), true);
            assert.equal(await evaluate('!!document.querySelector("nav a.nav-progres[aria-current=page]")'), true);
            if (fixture === 'found') {
                assert.equal(await evaluate('getComputedStyle(document.querySelector(".customer-progress-search")).display === "none"'), width < 1024, 'Mobile result uses the dedicated status layout');
                assert.equal(await evaluate('document.querySelectorAll(".customer-progress-stage").length'), 4);
                assert.equal(await evaluate('document.querySelectorAll(".customer-progress-stage-complete").length'), 1);
                assert.equal(await evaluate('document.body.textContent.includes("ALAMAT-PRIVAT-UJI") || document.body.textContent.includes("CATATAN-INTERNAL-UJI")'), false);
            }
            if (fixture === 'booking-only') assert.equal(await evaluate('document.querySelectorAll(".customer-progress-stage").length'), 0);
            await screenshot(`progress-${fixture}-${width}`);
        }
        // Exercise both outcome and error/loading layouts at each breakpoint.
        await go('/cek-progres');
        await evaluate('document.querySelector(".customer-progress-search form").requestSubmit()');
        assert.equal(await evaluate('document.activeElement.id'), 'kode_booking');
        assert.equal(await evaluate('document.querySelector("#kode-booking-error").textContent'), 'Kode booking wajib diisi.');
        await screenshot(`progress-validation-${width}`);
        mode = '501'; await submit(); await stateIs('unavailable');
        assert.equal(await evaluate('document.documentElement.scrollWidth <= innerWidth'), true);
        await screenshot(`progress-backend-unavailable-${width}`);
        console.log('PASS viewport, found/missing/empty/error, assets and overflow:', width);
    }
    mode = 'found'; await go('/cek-progres');
    const before = posts;
    await evaluate('document.querySelector("#kode_booking").focus()');
    await cdp('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13, nativeVirtualKeyCode: 13 });
    await cdp('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13, nativeVirtualKeyCode: 13 });
    assert.equal(posts, before, 'Empty keyboard submission makes no request');
    await evaluate('document.querySelector("#kode_booking").value="UI-SIMULASI"; document.querySelector(".customer-progress-search form").requestSubmit(); document.querySelector(".customer-progress-search form").requestSubmit()');
    await until('document.querySelector(".customer-progress-primary").disabled');
    assert.equal(await evaluate('document.querySelector(".customer-progress-primary").textContent'), 'Mencari…');
    await stateIs('found'); assert.equal(posts, before + 1, 'Double submissions ignored');
    await until('document.activeElement.id === "hasil-progres"');
    assert.equal(await evaluate('document.querySelectorAll("[data-booking-summary]").length'), 1);
    for (const [responseMode, expected] of [['not-found', 'not-found'], ['404', 'not-found'], ['422', 'invalid'], ['500', 'error'], ['419', 'error'], ['429', 'error'], ['204', 'empty'], ['200', 'empty'], ['malformed', 'empty'], ['disconnect', 'error']]) {
        mode = responseMode; await submit(); await stateIs(expected);
        assert.equal(await evaluate('document.querySelectorAll("[data-booking-summary]").length'), 0, 'No stale result after ' + responseMode);
        assert.equal(await evaluate('document.querySelector("#kode_booking").value'), 'UI-SIMULASI');
    }
    assert.deepEqual(errors, []);
    await writeFile(resolve(output, 'browser-results.json'), JSON.stringify({ result: 'passed', viewports: [390,768,1024,1440], fixturesOnly: true, browserErrors: errors, posts }, null, 2));
    console.log('PASS keyboard, loading, POST/CSRF, no stale data, error statuses, unknown response and network failure');
    console.log('Screenshots:', output);
} finally { browser?.close(); await new Promise(done => server.close(done)); }
