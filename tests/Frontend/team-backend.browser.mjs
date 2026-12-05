// Real HTTP/CSRF/session/DB flow against a dedicated SQLite database, not a mock server.
import { execFileSync, spawn } from 'node:child_process';
import { mkdir, writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';
import assert from 'node:assert/strict';
import { setTimeout as delay } from 'node:timers/promises';
import { browserHarness } from './browser-harness.mjs';

const root = resolve(import.meta.dirname, '../..'), output = resolve(root, 'storage/app/team-e2e');
await mkdir(output, { recursive: true });
const database = resolve(output, 'database.sqlite');
await writeFile(database, '');
const env = { ...process.env, APP_ENV: 'testing', APP_NAME: 'WevsnapTeamE2E', APP_DEBUG: 'false', APP_URL: 'http://127.0.0.1:4186', DB_CONNECTION: 'sqlite', DB_DATABASE: database, DB_URL: '', SESSION_DRIVER: 'file', CACHE_STORE: 'array', QUEUE_CONNECTION: 'sync', WEVSNAP_WHATSAPP: '6281234567890' };
const fixture = JSON.parse(execFileSync('php', ['tests/Fixtures/prepare-team-e2e.php'], { cwd: root, env, encoding: 'utf8' }));
const server = spawn('php', ['-S', '127.0.0.1:4186', resolve(root, 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')], { cwd: resolve(root, 'public'), env, windowsHide: true, stdio: 'ignore' });
let browser;
try {
    let ready = false;
    for (let i = 0; i < 60; i++) {
        try { if ((await fetch('http://127.0.0.1:4186/up')).ok) { ready = true; break; } } catch {}
        await delay(100);
    }
    assert.ok(ready, 'isolated Laravel server available');
    browser = await browserHarness(output, 9241);
    const { cdp, evaluate, until, screenshot, errors } = browser;
    await cdp('Network.clearBrowserCookies');
    const go = async path => {
        await cdp('Page.navigate', { url: 'http://127.0.0.1:4186' + path });
        await until(`location.pathname + location.search === ${JSON.stringify(path)} && document.readyState === "complete" && window.Alpine && document.querySelector("[x-data]")?._x_dataStack`);
    };
    const fill = async (selector, value) => evaluate(`(() => { const e=document.querySelector(${JSON.stringify(selector)}); if(!e)throw new Error('Missing input'); e.value=${JSON.stringify(value)};e.dispatchEvent(new Event('input',{bubbles:true}));e.dispatchEvent(new Event('change',{bubbles:true})); })()`);
    const click = async selector => evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);
    const logout = async () => { await evaluate(`document.querySelector('form[action$="/tim/logout"]').requestSubmit()`); await until('location.pathname === "/tim/login" && document.readyState === "complete" && window.Alpine'); };
    const login = async role => {
        await go('/tim/login'); await click(`.team-login-roles button[x-ref="${role}"]`);
        await fill('#team-identifier', fixture.users[role].email); await fill('#team-password', fixture.users[role].password);
        await click('.team-login-submit');
        await until('location.pathname === "/tim" && document.querySelector(".team-content h1")');
        assert.match(await evaluate('document.querySelector(".team-content h1").textContent'), new RegExp(role, 'i'));
    };
    const checkWidths = async name => {
        for (const width of [390, 768, 1024, 1440]) {
            await cdp('Emulation.setDeviceMetricsOverride', { width, height: 1000, deviceScaleFactor: 1, mobile: false });
            await delay(80);
            assert.ok(await evaluate('document.documentElement.scrollWidth <= innerWidth + 1'), `${name}: no overflow at ${width}`);
            if (width === 390 || width === 1440) await screenshot(`${name}-${width}`);
        }
    };

    await go('/booking');
    assert.equal(await evaluate('document.querySelector("a.floating-whatsapp").getAttribute("href")'), 'https://wa.me/6281234567890');
    for (const [field, value] of Object.entries({ nama: '[SIMULASI] Pelanggan E2E', nomor_whatsapp: '081234567890', jenis_acara: '[SIMULASI] Acara', lokasi: '[SIMULASI] Lokasi' })) await fill(`[name="${field}"]`, value);
    await evaluate(`document.querySelector('[x-data^="bookingForm"]')._x_dataStack[0].date = ${JSON.stringify(fixture.date)};document.querySelector('[name="paket_layanan_id"]').checked=true`);
    await click('.booking-main-actions button'); await until('document.querySelector(".booking-dialog").open');
    await click('.booking-dialog .booking-primary'); await until('document.querySelector("#booking-dialog-title").textContent === "Permintaan berhasil dikirim"');
    assert.equal(await evaluate('document.body.textContent.includes("WVS-")'), false);
    await checkWidths('customer-success-popup');

    await login('admin'); await checkWidths('admin-dashboard');
    await go('/tim/booking');
    const bookingPath = await evaluate('new URL(document.querySelector(".ops-booking-card[href]").href).pathname');
    await go(bookingPath); await checkWidths('booking-detail');
    assert.equal(await evaluate('document.querySelector("#admin-booking-code")'), null);
    await click('.ops-decision > .team-primary');
    await click('[name="konfirmasi_manual"]'); await click('.ops-dialog [type="submit"]');
    await until('document.querySelector("#ops-reason-error").textContent.includes("wajib")');
    await fill('#decision-start', '09:00'); await fill('#decision-end', '12:00');
    await click('.ops-dialog [type="submit"]'); await until('document.querySelector("#ops-dialog-title").textContent === "Booking diterima"');
    await go(bookingPath);
    const bookingCode = await evaluate('document.querySelector("#admin-booking-code").value');
    assert.match(bookingCode, /^WVS-[A-Z2-9]{4}-[A-Z2-9]{4}$/);
    assert.ok(await evaluate(`document.querySelector('a[href*="wa.me"]') !== null`));
    await checkWidths('approved-booking-code');
    await cdp('Browser.grantPermissions', { origin: 'http://127.0.0.1:4186', permissions: ['clipboardReadWrite', 'clipboardSanitizedWrite'] });
    await cdp('Page.bringToFront');
    await evaluate(`document.querySelector('[aria-labelledby="booking-code-title"] button').scrollIntoView({block:'center'})`);
    const copyButton = await evaluate(`(() => { const r=document.querySelector('[aria-labelledby="booking-code-title"] button').getBoundingClientRect(); return {x:r.x+r.width/2,y:r.y+r.height/2}; })()`);
    await cdp('Input.dispatchMouseEvent', { type: 'mousePressed', ...copyButton, button: 'left', clickCount: 1 });
    await cdp('Input.dispatchMouseEvent', { type: 'mouseReleased', ...copyButton, button: 'left', clickCount: 1 });
    await until('document.querySelector("[aria-labelledby=booking-code-title]")._x_dataStack[0].copied === true');
    assert.equal(await evaluate('navigator.clipboard.readText()'), await evaluate('document.querySelector("#admin-booking-code").value'));
    const createPath = await evaluate(`(() => { const u=new URL(document.querySelector('a[href*="/proyek/tambah"]').href);return u.pathname+u.search; })()`);
    await go(createPath); await checkWidths('project-create');
    await fill('[name="nama_proyek"]', '[SIMULASI] Proyek E2E'); await fill('[name="brief"]', 'Brief E2E tersimpan');
    await click('.team-operation-form button'); await until(`location.pathname.match(/proyek\\/\\d+$/) && document.querySelector('form[action$="/penugasan"]')`);
    const projectPath = await evaluate('location.pathname');
    await fill('[name="pengguna_id"]', String(fixture.users.editor.id)); await fill('[name="nama_tugas"]', '[SIMULASI] Editing E2E');
    await fill('[name="tahap_publik"]', 'editing'); await fill('[name="deadline"]', fixture.deadline); await fill('[name="checklist"]', 'Periksa audio');
    await click('form[action$="/penugasan"] button'); await until('Array.from(document.querySelectorAll(".team-notice")).some(e => e.textContent.includes("Penugasan"))');
    await checkWidths('project-assignment'); await logout();

    await login('editor'); await checkWidths('editor-dashboard'); await go('/tim/tugas');
    const taskPath = await evaluate('new URL(document.querySelector(".work-task-card[href]").href).pathname');
    await go(taskPath + '/progres'); await checkWidths('editor-progress');
    await click('.team-checklist-action button'); await until('Array.from(document.querySelectorAll(".team-notice")).some(e => e.textContent.includes("Checklist"))');
    await until('document.readyState === "complete" && document.querySelector(".work-form")?._x_dataStack?.some(state => state.kind === "progress")');
    await fill('#work-status', 'selesai'); await fill('#work-percent', '100'); await fill('#work-note', 'Pekerjaan simulasi selesai');
    await click('.work-submit'); await until('document.querySelector(".work-message")?.textContent.includes("dikonfirmasi")');
    await go(taskPath + '/hasil'); await fill('#work-link', 'https://example.test/hasil-simulasi'); await click('[name="izin_diperiksa"]');
    await click('.work-submit'); await until('document.querySelector(".work-message")?.textContent.includes("dikonfirmasi")');
    await go(taskPath + '/hasil'); assert.ok(await evaluate('document.body.textContent.includes("Siap dikirim")'));
    await checkWidths('editor-results'); await logout();

    await login('owner'); await checkWidths('owner-dashboard'); await go(projectPath);
    await click('[name="konfirmasi_manual"]'); await click('form[action$="/terkirim"] button');
    await until('Array.from(document.querySelectorAll(".team-notice")).some(e => e.textContent.includes("Pengiriman"))');
    await go(projectPath + '/ubah'); await fill('[name="status_proyek"]', 'selesai'); await click('.team-operation-form button');
    await until('document.querySelector(".ops-project-detail > .ops-status")?.textContent === "Selesai"');
    await go('/cek-progres'); await fill('#kode_booking', bookingCode); await click('.customer-progress-primary');
    await until('Boolean(document.querySelector("[data-booking-summary]"))');
    const customerStages = await evaluate(`Array.from(document.querySelectorAll(".customer-progress-stage"))
        .map(stage => stage.innerText.replace(/\\s+/g, " ").trim())`);
    assert.equal(customerStages.length, 4);
    assert.match(customerStages[0], /Booking diterima.*Selesai/);
    assert.match(customerStages[1], /Sesi foto\/video.*Belum dikerjakan/);
    assert.match(customerStages[2], /Editing.*Selesai/);
    assert.match(customerStages[3], /Penyerahan hasil.*Selesai/);
    const customerHtml = await evaluate('document.querySelector(".customer-progress-output").textContent');
    assert.equal(customerHtml.includes('[SIMULASI] Editing E2E'), false);
    assert.equal(customerHtml.includes('Editor'), false);
    const customerResultLink = await evaluate(`(() => {
        const link = document.querySelector('.customer-progress-result-links a');
        return link ? { href: link.href, target: link.target, rel: link.rel, text: link.textContent.trim() } : null;
    })()`);
    assert.deepEqual(customerResultLink, {
        href: 'https://example.test/hasil-simulasi',
        target: '_blank',
        rel: 'noopener noreferrer',
        text: 'Buka tautan hasil 1 ↗',
    });
    await checkWidths('customer-progress-connected');
    await go('/tim/kru/tambah'); await checkWidths('crew-create'); await logout();
    assert.deepEqual(errors, []);
    await writeFile(resolve(output, 'browser-results.json'), JSON.stringify({ result: 'passed', realLaravel: true, isolatedDatabase: true, viewports: [390, 768, 1024, 1440], flow: 'public booking > admin schedule/project/stage assignment > editor checklist/progress/result > owner manual delivery/completion > customer progress lookup', browserErrors: errors }, null, 2));
    console.log('PASS real Laravel booking, login for all roles, schedule, project, assignment, checklist, progress, result, manual delivery, completion, and four viewports.');
} catch (error) {
    if (browser) {
        await browser.screenshot('failure');
        console.error(await browser.evaluate('({path:location.pathname,notices:Array.from(document.querySelectorAll(".team-notice")).map(e=>e.textContent)})'));
    }
    throw error;
} finally { browser?.close(); server.kill(); }
