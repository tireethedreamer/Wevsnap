import { execFileSync } from 'node:child_process';
import { createServer } from 'node:http';
import { readFile, mkdir } from 'node:fs/promises';
import { resolve, extname, sep } from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';
import assert from 'node:assert/strict';
import { browserHarness } from './browser-harness.mjs';

const root=resolve(import.meta.dirname,'../..'), output=resolve(root,'storage/app/work-ui'), origin='http://127.0.0.1:4184';
await mkdir(output,{recursive:true});
execFileSync('php',['tests/Fixtures/render-work.php'],{cwd:root,stdio:'inherit'});
let mode='501', posts=0, lastBody='';
const server=createServer(async(req,res)=>{
    const path=new URL(req.url,origin).pathname;
    if(req.method==='POST'){
        const chunks=[];for await(const chunk of req)chunks.push(chunk);
        lastBody=Buffer.concat(chunks).toString();posts++;await delay(220);
        if(mode==='disconnect'){req.socket.destroy();return;}
        if(mode==='receipt'){
            const kind=path.split('/').pop();const contents=await readFile(resolve(output,`receipt-${kind}.html`));
            res.writeHead(200,{'Content-Type':'text/html'});res.end(contents);return;
        }
        if(mode==='wrong'){res.writeHead(200,{'Content-Type':'text/html'});res.end('<div data-work-result data-target-id="999" data-kind="progress" data-status-pekerjaan="dikerjakan" data-percentage="55"></div>');return;}
        res.writeHead(Number(mode),{'Content-Type':'application/json'});res.end(mode==='422'?JSON.stringify({errors:{ui_percentage:['Persentase ditolak server simulasi.']}}):'{}');return;
    }
    const mapping={'/crew':'crew','/crew/995':'member','/tasks':'tasks','/tasks/301':'task','/tasks/302':'task','/tasks/301/progress':'progress','/tasks/301/results':'results','/dashboard':'tasks'};
    const publicRoot=resolve(root,'public');
    const file=path==='/fixture-avatar.svg'?resolve(output,'fixture-avatar.svg'):/\.(css|js|svg|png|woff2?)$/.test(path)?resolve(publicRoot,'.'+path):resolve(output,(mapping[path]||path.slice(1))+'.html');
    if(!file.startsWith(publicRoot+sep)&&!file.startsWith(output+sep)){res.writeHead(403);res.end();return;}
    try{const body=await readFile(file);res.writeHead(200,{'Content-Type':({'.css':'text/css','.js':'text/javascript','.svg':'image/svg+xml','.woff2':'font/woff2','.woff':'font/woff'})[extname(file)]||'text/html; charset=utf-8'});res.end(body);}catch{res.writeHead(404);res.end();}
});
await new Promise(done=>server.listen(4184,'127.0.0.1',done));
let browser;
try{
    browser=await browserHarness(output,9235);
    const {cdp,evaluate,until,screenshot,errors}=browser;
    const go=async path=>{await cdp('Page.navigate',{url:origin+'/'+path});await until('document.readyState === "complete" && !!document.querySelector("[x-data=teamPortal]")?._x_dataStack');await evaluate('document.fonts.ready');await until('[...document.querySelectorAll(".work-form,[x-data^=workDirectory]")].every(e=>!!e._x_dataStack)');};
    const click=selector=>evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);
    const value=(selector,value)=>evaluate(`(()=>{const e=document.querySelector(${JSON.stringify(selector)});e.value=${JSON.stringify(value)};e.dispatchEvent(new Event('input',{bubbles:true}));e.dispatchEvent(new Event('change',{bubbles:true}));})()`);
    const data='Alpine.$data(document.querySelector(".work-form"))';
    const layout=async label=>{
        assert.ok(await evaluate('document.documentElement.scrollWidth <= innerWidth'),'overflow '+label);
        assert.ok(await evaluate('!document.querySelector(".work-page").textContent.includes("Jabatan")'));
    };
    for(const width of [390,768,1024,1440]){
        await cdp('Emulation.setDeviceMetricsOverride',{width,height:width===390?844:1024,deviceScaleFactor:1,mobile:false});
        for(const name of ['crew','member','tasks','task','progress','results']){
            await go(name);await layout(name+width);
            assert.match(await evaluate('document.body.textContent'),/SIMULASI UI/);
            assert.doesNotMatch(await evaluate('document.body.textContent'),/RAHASIA PENUGASAN LAIN/);
            if(width===390||width===1440)await screenshot(`work-${name}-${width}`);
        }
        for(const name of ['crew','member','tasks','task','progress','results']){
            await go(name+'-empty');await layout(name+'empty'+width);
            assert.match(await evaluate('document.querySelector(".work-page").textContent'),/belum tersedia|belum dapat diverifikasi/);
        }
        console.log('PASS six views and empty states; no horizontal overflow:',width);
    }
    await go('crew');await value('#work-crew-filter','editor');await until('[...document.querySelectorAll(".work-crew-card")].filter(e=>getComputedStyle(e).display!=="none").length===1');
    await value('#work-crew-search','tidak ada');await until('[...document.querySelectorAll(".work-crew-card")].every(e=>getComputedStyle(e).display==="none")');
    await value('#work-crew-search','Editor');await click('.work-crew-card');await until('location.pathname === "/crew/995"');
    await go('owner-crew');assert.equal(await evaluate('document.querySelectorAll(".work-crew-card").length'),3);
    await go('tasks');await value('#work-task-filter','selesai');await until('[...document.querySelectorAll(".work-task-card")].filter(e=>getComputedStyle(e).display!=="none").length===1');
    await value('#work-task-filter','');await click('.work-task-card');await until('location.pathname === "/tasks/301"');
    await go('task');await click('.work-guidance .team-primary');await until('location.pathname === "/tasks/301/progress"');await go('progress');
    await value('#work-percent','101');await click('.work-submit');await until('document.activeElement.id === "work-percent"');assert.equal(posts,0);
    await value('#work-percent','55');await click('.work-submit');assert.match(await evaluate(`${data}.message`),/belum tersedia/);assert.equal(posts,0);
    await go('unauthorized');assert.equal(await evaluate('!!document.querySelector(".work-form")'),false);assert.doesNotMatch(await evaluate('document.body.textContent'),/Catatan Editor simulasi yang sama/);
    await go('owner-history');assert.match(await evaluate('document.body.textContent'),/Catatan Editor simulasi yang sama/);
    for(const failure of ['501','403','409','419','429','500','422','200','wrong']){
        mode=failure;await go('progress-connected');await value('#work-percent','55');await value('#work-note','Catatan baru simulasi');
        const before=posts;await click('.work-submit');await until(`${data}.sending`);assert.ok(await evaluate('document.querySelector(".work-form fieldset").disabled'));
        await click('.work-submit');await until(`!${data}.sending`);assert.equal(posts,before+1);assert.equal(await evaluate(`${data}.saved`),false);
        assert.equal(await evaluate('document.querySelector("#work-percent").value'),'55');
        assert.match(lastBody,/name="_token"/);assert.match(lastBody,/name="ui_percentage"/);assert.match(lastBody,/name="status_pekerjaan"/);assert.match(lastBody,/name="catatan"/);
        assert.match(await evaluate('document.querySelector(".work-history").textContent'),/2026-12-01 10:30/);
        assert.doesNotMatch(await evaluate('document.querySelector(".work-history").textContent'),/Catatan baru simulasi/);
        if(failure==='422')assert.match(await evaluate('document.querySelector("#work-percent-error").textContent'),/ditolak server/);
    }
    for(const [page,kind] of [['progress-connected','progress'],['member-connected','crew'],['results-connected','handoff']]){
        await go(page);
        if(kind==='progress')await value('#work-percent','55');
        if(kind==='handoff'){
            await value('#work-link','javascript:alert(1)');await click('.work-submit');assert.match(await evaluate(`${data}.errors.link`),/HTTPS/);
            await value('#work-link','https://example.org/hasil-simulasi');await click('[x-ref=checkedLink]');
        }
        if(kind==='crew'){
            await value('#work-name','');await click('.work-submit');assert.match(await evaluate(`${data}.errors.name`),/Nama wajib/);await value('#work-name','Editor simulasi UI');
        }
        mode='receipt';await click('.work-submit');await until(`${data}.saved`);assert.match(await evaluate(`${data}.message`),/dikonfirmasi oleh server/);
        assert.equal(await evaluate('document.querySelectorAll("input[type=file]").length'),0);
    }
    await go('results');await value('#work-link','https://example.org/hasil-simulasi');await click('[x-ref=checkedLink]');const before=posts;await click('.work-submit');assert.equal(posts,before);assert.match(await evaluate(`${data}.message`),/belum tersedia/);
    await go('member');assert.ok(await evaluate('document.querySelector(".work-avatar img").complete && document.querySelector(".work-avatar img").naturalWidth > 0'));
    await go('results');await evaluate('document.querySelector(".work-preview").scrollIntoView()');await until('document.querySelector(".work-preview img").naturalWidth > 0');
    await cdp('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:false});
    await go('crew');await click('.team-menu-toggle');await until('document.querySelector("#team-mobile-menu").open');
    assert.ok(await evaluate('!!document.activeElement.closest("#team-mobile-menu")'));
    await cdp('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape',windowsVirtualKeyCode:27,nativeVirtualKeyCode:27});
    await cdp('Input.dispatchKeyEvent',{type:'keyUp',key:'Escape',code:'Escape',windowsVirtualKeyCode:27,nativeVirtualKeyCode:27});
    await until('!document.querySelector("#team-mobile-menu").open && document.activeElement.classList.contains("team-menu-toggle")');
    await click('.team-profile summary');assert.ok(await evaluate('document.querySelector(".team-profile").open'));
    assert.match(await evaluate('document.querySelector(".team-profile-panel").textContent'),/Peran: Admin/);
    await go('member');await click('.work-submit');assert.match(await evaluate(`${data}.message`),/belum tersedia/);
    assert.equal(await evaluate('new URL(document.querySelector(".team-back").href).pathname'),'/crew');
    assert.deepEqual(errors,[]);console.log('PASS filters, named navigation, ownership presentation, validation, loading, duplicate prevention, errors, receipts, real data history, safe links and media. No JavaScript errors.');
}finally{if(browser){await browser.cdp('Browser.close').catch(()=>{});browser.close();}await new Promise(done=>server.close(done));}
