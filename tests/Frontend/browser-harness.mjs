// Local Chrome DevTools helper: no npm dependencies and no application/backend changes.
import { spawn } from 'node:child_process';
import { access, writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';
import assert from 'node:assert/strict';
import { setTimeout as delay } from 'node:timers/promises';

export async function browserHarness(output, port) {
    let executable;
    for (const candidate of [process.env.CHROME_PATH, 'C:/Program Files/Google/Chrome/Application/chrome.exe', 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe'].filter(Boolean)) {
        try { await access(candidate); executable = candidate; break; } catch {}
    }
    assert.ok(executable, 'Set CHROME_PATH to a Chrome/Edge executable');
    const chrome = spawn(executable, ['--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check', `--remote-debugging-port=${port}`, `--user-data-dir=${resolve(output, 'chrome-profile')}`, 'about:blank'], { windowsHide: true, stdio: 'ignore' });
    let ws;
    try {
        let target;
        for (let i = 0; i < 100; i++) {
            try { target = (await (await fetch(`http://127.0.0.1:${port}/json`)).json()).find(item => item.type === 'page'); if (target) break; } catch {}
            await delay(100);
        }
        assert.ok(target, 'Chrome debugging target available');
        ws = new WebSocket(target.webSocketDebuggerUrl);
        await new Promise(done => ws.addEventListener('open', done, { once: true }));
        let id = 0;
        const pending = new Map(), errors = [];
        ws.addEventListener('message', ({ data }) => {
            const message = JSON.parse(data);
            if (message.id) {
                const request = pending.get(message.id); pending.delete(message.id);
                message.error ? request.reject(message.error) : request.resolve(message.result);
            }
            if (message.method === 'Runtime.exceptionThrown') errors.push(message.params.exceptionDetails.exception?.description || message.params.exceptionDetails.text);
        });
        const cdp = (method, params = {}) => new Promise((resolve, reject) => {
            const key = ++id; pending.set(key, { resolve, reject }); ws.send(JSON.stringify({ id: key, method, params }));
        });
        const evaluate = async expression => {
            const result = await cdp('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
            if (result.exceptionDetails) throw new Error(result.exceptionDetails.exception?.description || result.exceptionDetails.text);
            return result.result.value;
        };
        const until = async expression => {
            for (let i = 0; i < 100; i++) { if (await evaluate(expression)) return; await delay(50); }
            throw new Error('Timed out: ' + expression + '\n' + JSON.stringify(errors));
        };
        const screenshot = async name => {
            const { cssContentSize } = await cdp('Page.getLayoutMetrics');
            const { data } = await cdp('Page.captureScreenshot', { format: 'png', captureBeyondViewport: true, clip: { x: 0, y: 0, width: cssContentSize.width, height: cssContentSize.height, scale: 1 } });
            await writeFile(resolve(output, name + '.png'), Buffer.from(data, 'base64'));
        };
        await cdp('Page.enable'); await cdp('Runtime.enable');
        return { cdp, evaluate, until, screenshot, errors, close() { ws.close(); chrome.kill(); } };
    } catch (error) { ws?.close(); chrome.kill(); throw error; }
}
