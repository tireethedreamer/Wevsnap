import { execFileSync } from 'node:child_process';
import { createServer } from 'node:http';
import { readFile, writeFile, mkdir } from 'node:fs/promises';
import { resolve, extname, sep } from 'node:path';
import assert from 'node:assert/strict';
import { setTimeout as delay } from 'node:timers/promises';
import { browserHarness } from './browser-harness.mjs';

const root = resolve(import.meta.dirname, '../..'), output = resolve(root, 'storage/app/operations-ui');
await mkdir(output, { recursive: true });
execFileSync('php', ['tests/Fixtures/render-operations.php'], { cwd: root, stdio: 'inherit' });
let mode = '501', posts = 0;
const server = createServer(async (req, res) => {
    const url = new URL(req.url, 'http://127.0.0.1:4182');
    if (req.method === 'POST') {
        assert.match(url.pathname, /^\/bookings\/10[12]\/(accept|reject)$/); assert.equal(url.search, '');
        const chunks = []; for await (const chunk of req) chunks.push(chunk);
        const body = Buffer.concat(chunks).toString(); assert.ok(body.includes('name="_token"'));
        assert.equal(body.includes('name="status_booking"'), false);
        if (url.pathname.endsWith('/reject')) assert.ok(body.includes('name="alasan_penolakan"'));
        posts++; await delay(180);
        if (mode === 'disconnect') { req.socket.destroy(); return; }
        if (mode === 'accepted' || mode === 'rejected') {
            res.writeHead(200, { 'Content-Type': 'text/html' }); res.end(await readFile(resolve(output, 'receipt-' + mode + '.html'))); return;
        }
        res.writeHead(Number(mode), { 'Content-Type': 'application/json' });
        res.end(mode === '422' ? JSON.stringify({ errors: { alasan_penolakan: ['Alasan ditolak server simulasi.'] } }) : '{}'); return;
    }
    const publicRoot = resolve(root, 'public');
    let fixture = url.pathname.slice(1) || 'bookings';
    if (/^bookings\/\d+$/.test(fixture)) fixture = 'booking-' + fixture.split('/')[1];
    if (/^projects\/\d+$/.test(fixture)) fixture = 'project-' + fixture.split('/')[1];
    if (fixture === 'dashboard') fixture = 'bookings';
    const file = /\.(css|js|svg|png|woff2?)$/.test(url.pathname) ? resolve(publicRoot, '.' + url.pathname) : resolve(output, fixture + '.html');
    if (!file.startsWith(publicRoot + sep) && !file.startsWith(output + sep)) { res.writeHead(403); res.end(); return; }
    try {
        const contents = await readFile(file), mime = { '.css': 'text/css', '.js': 'text/javascript', '.svg': 'image/svg+xml', '.png': 'image/png', '.woff2': 'font/woff2', '.woff': 'font/woff' };
        res.writeHead(200, { 'Content-Type': mime[extname(file)] || 'text/html; charset=utf-8', 'Cache-Control': 'no-store' }); res.end(contents);
    } catch { res.writeHead(404); res.end(); }
});
await new Promise(done => server.listen(4182, '127.0.0.1', done));
let browser;
try {
    browser = await browserHarness(output, 9233);
    const { cdp, evaluate, until, screenshot, errors } = browser;
    const go = async path => {
        await cdp('Page.navigate', { url: 'http://127.0.0.1:4182/' + path });
        await until('document.readyState === "complete" && !!document.querySelector("[x-data=teamPortal]")?._x_dataStack');
        await evaluate('document.fonts.ready');
    };
    const click = selector => evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);
    const select = (selector, value) => evaluate(`(() => { const select=document.querySelector(${JSON.stringify(selector)}); select.value=${JSON.stringify(value)}; select.dispatchEvent(new Event('change',{bubbles:true})); })()`);
    const checkLayout = async label => {
        assert.equal(await evaluate('document.documentElement.scrollWidth <= innerWidth'), true, 'No overflow: ' + label);
        assert.equal(await evaluate('[...document.images].every(image => image.complete && image.naturalWidth > 0)'), true, 'Assets: ' + label);
    };
    for (const width of [390, 768, 1024, 1440]) {
        await cdp('Emulation.setDeviceMetricsOverride', { width, height: width === 390 ? 844 : 1024, deviceScaleFactor: 1, mobile: false });
        for (const [name, path] of [['bookings','bookings'], ['booking-detail','bookings/101'], ['calendar','calendar'], ['monitoring','projects'], ['project-detail','project-history']]) {
            await go(path); await checkLayout(name + '-' + width); await screenshot(`ops-${name}-${width}`);
            if (name === 'monitoring') {
                const ids = await evaluate('[...document.querySelectorAll("[data-project-card]")].map(node=>node.dataset.projectId)');
                assert.deepEqual(ids, ['202','201','204','203']);
                assert.match(await evaluate(`document.querySelector('[data-project-id="202"] .ops-deadline-warning').textContent`), /mendekat/);
                await select('#ops-project-filter', 'editing');
                await until('[...document.querySelectorAll("[data-project-card]")].filter(node=>getComputedStyle(node).display!=="none").length===1');
                await click('[data-project-id="202"]'); await until('location.pathname === "/projects/202"');
            }
            if (name === 'calendar') {
                for (const stage of ['menunggu_dp','editing','selesai']) {
                    await select('#ops-calendar-filter', stage);
                    await until('document.querySelectorAll(".ops-agenda article").length === 1');
                    assert.match(await evaluate('document.querySelector(".ops-agenda article").textContent'), stage === 'editing' ? /Editing/ : stage === 'selesai' ? /Selesai|selesai/ : /DP/);
                }
                await select('#ops-calendar-filter','');
                const date = await evaluate('Alpine.$data(document.querySelector("[x-data*=opsCalendar]")).events[0].tanggal_final');
                await click(`[data-date="${date}"]`);
                await until('document.querySelectorAll(".ops-agenda article").length === 1');
                assert.match(await evaluate('document.querySelector(".ops-agenda").textContent'), /Catatan jadwal simulasi/);
                assert.equal(await evaluate('document.querySelectorAll(".ops-day-conflict").length'), 1);
                await evaluate(`document.querySelector('[data-date="${date}"]').focus()`);
                await cdp('Input.dispatchKeyEvent', { type: 'keyDown', key: 'ArrowRight', code: 'ArrowRight' });
                await until(`document.activeElement.dataset.date && document.activeElement.dataset.date !== '${date}'`);
                await click('[aria-label="Bulan berikutnya"]'); await until('document.querySelectorAll(".ops-agenda article").length === 0');
                await click('[aria-label="Bulan sebelumnya"]');
            }
            if (name === 'booking-detail') {
                await click('.ops-decision > .team-primary'); await until('document.querySelector(".ops-dialog").open');
                assert.equal(await evaluate('document.querySelector("#ops-dialog-title").textContent'), 'Jadwal bentrok');
                await checkLayout('popup-' + width); await screenshot(`ops-popup-conflict-${width}`);
                assert.equal(await evaluate('!!document.activeElement.closest(".ops-dialog")'), true);
                await cdp('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Escape', code: 'Escape', windowsVirtualKeyCode: 27, nativeVirtualKeyCode: 27 });
                await until('!document.querySelector(".ops-dialog").open');
                await click('.ops-decision > .ops-reject'); await click('.ops-dialog [type=submit]');
                assert.match(await evaluate('document.querySelector("#ops-reason-error").textContent'), /alasan penolakan/);
                await evaluate('const el=document.querySelector("#ops-reason");el.value="Jadwal bentrok (simulasi)";el.dispatchEvent(new Event("input",{bubbles:true}))');
                await click('.ops-dialog [type=submit]');
                assert.match(await evaluate('document.querySelector("#ops-dialog-message").textContent'), /belum tersedia/);
                assert.equal(await evaluate('document.querySelector("[data-booking-status]").textContent'), 'Menunggu Konfirmasi');
                assert.equal(posts,0);
            }
        }
        for (const name of ['bookings','booking','calendar','projects','project']) {
            await go(name + '-empty'); await checkLayout(name + '-empty-' + width);
            assert.match(await evaluate('document.querySelector(".ops-page").textContent'), /belum tersedia/);
            if (width === 390 || width === 1440) await screenshot(`ops-${name}-empty-${width}`);
        }
        console.log('PASS five screens, empty states, filters, deadline order, popup and overflow:',width);
    }
    await go('owner-bookings'); assert.ok(await evaluate('document.querySelector(".ops-booking-card")'));
    await go('editor-bookings'); assert.equal(await evaluate('document.querySelector(".ops-booking-card")'), null);
    await go('connected-102'); await click('.ops-decision > .team-primary');
    await click('.ops-dialog [type=submit]'); assert.match(await evaluate('document.querySelector("#ops-reason-error").textContent'), /manual/);
    await click('.ops-manual-check input'); await click('.ops-dialog [type=submit]');
    await until('!Alpine.$data(document.querySelector("[x-data*=opsDecision]")).sending');
    assert.match(await evaluate('document.querySelector("#ops-dialog-message").textContent'), /belum tersedia/);
    for (const code of ['200','403','409','419','429','500','422']) {
        mode = code; await click('.ops-dialog [type=submit]');
        await until('!Alpine.$data(document.querySelector("[x-data*=opsDecision]")).sending');
        assert.equal(await evaluate('document.querySelector("[data-booking-status]").textContent'), 'Menunggu Konfirmasi');
    }
    mode='accepted'; await click('.ops-dialog [type=submit]');
    await until('document.querySelector("#ops-dialog-title").textContent === "Booking diterima"');
    assert.equal(await evaluate('document.querySelector("[data-booking-status]").textContent'),'Disetujui');
    await screenshot('ops-popup-accepted-1440');
    await cdp('Emulation.setDeviceMetricsOverride', { width:390,height:844,deviceScaleFactor:1,mobile:false });
    await screenshot('ops-popup-accepted-390');
    await cdp('Emulation.setDeviceMetricsOverride', { width:1440,height:1024,deviceScaleFactor:1,mobile:false });
    await go('connected-101'); await click('.ops-decision > .ops-reject');
    await evaluate('const el=document.querySelector("#ops-reason");el.value="Jadwal bentrok (simulasi)";el.dispatchEvent(new Event("input",{bubbles:true}))');
    mode='accepted'; await click('.ops-dialog [type=submit]');
    await until('!Alpine.$data(document.querySelector("[x-data*=opsDecision]")).sending');
    assert.equal(await evaluate('document.querySelector("[data-booking-status]").textContent'),'Menunggu Konfirmasi', 'Receipt for another booking must be ignored');
    mode='rejected'; await click('.ops-dialog [type=submit]');
    await until('document.querySelector("#ops-dialog-title").textContent === "Permintaan ditolak"');
    await screenshot('ops-popup-rejected-1440');
    await cdp('Emulation.setDeviceMetricsOverride', { width:390,height:844,deviceScaleFactor:1,mobile:false });
    await screenshot('ops-popup-rejected-390');
    assert.deepEqual(errors,[]);
    await writeFile(resolve(output,'browser-results.json'),JSON.stringify({result:'passed',viewports:[390,768,1024,1440],fixturesOnly:true,posts,browserErrors:errors},null,2));
    console.log('PASS Owner/Admin presentation, Editor guard, no fake decisions, server failures and matched server receipts');
    console.log('Screenshots:',output);
} finally { if(browser){await browser.cdp('Browser.close').catch(()=>{});browser.close();}await new Promise(done=>server.close(done)); }
