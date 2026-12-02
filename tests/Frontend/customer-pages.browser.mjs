import {execFileSync} from 'node:child_process';
import {createServer} from 'node:http';
import {readFile,writeFile} from 'node:fs/promises';
import {resolve,extname,sep} from 'node:path';
import assert from 'node:assert/strict';
import {browserHarness} from './browser-harness.mjs';

const root=resolve(import.meta.dirname,'../..'),output=resolve(root,'storage/app/customer-pages-ui'),origin='http://127.0.0.1:4186';
execFileSync('php',['tests/Fixtures/render-customer-pages.php'],{cwd:root,stdio:'inherit'});
const routes={'/':'home','/paket':'packages','/paket/901':'detail','/portofolio':'portfolio','/booking':'booking'};
const server=createServer(async(req,res)=>{
    const path=new URL(req.url,origin).pathname,publicRoot=resolve(root,'public');
    const file=routes[path]?resolve(output,routes[path]+'.html'):resolve(publicRoot,'.'+path);
    if(!file.startsWith(publicRoot+sep)&&!file.startsWith(output+sep)){res.writeHead(403);res.end();return;}
    try{const body=await readFile(file);res.writeHead(200,{'Content-Type':({'.css':'text/css','.js':'text/javascript','.svg':'image/svg+xml','.png':'image/png','.woff2':'font/woff2','.woff':'font/woff'})[extname(file)]||'text/html; charset=utf-8'});res.end(body);}catch{res.writeHead(404);res.end();}
});
await new Promise(done=>server.listen(4186,'127.0.0.1',done));
let browser;
try{
    browser=await browserHarness(output,9237);const{cdp,evaluate,until,screenshot,errors}=browser;
    const go=async path=>{await cdp('Page.navigate',{url:origin+path});await until('document.readyState === "complete" && !!document.querySelector(".customer-header")?._x_dataStack');await evaluate('document.fonts.ready');};
    for(const width of [390,768,1024,1440]){
        await cdp('Emulation.setDeviceMetricsOverride',{width,height:width===390?844:1024,deviceScaleFactor:1,mobile:false});
        for(const path of ['/','/paket','/paket/901','/portofolio']){
            await go(path);assert.ok(await evaluate('document.documentElement.scrollWidth <= innerWidth'),'overflow '+path+width);
            // Full-page screenshots also include media below the viewport.
            await evaluate('[...document.images].forEach(image=>image.loading="eager")');
            await until('[...document.images].every(image=>image.complete && image.naturalWidth > 0)');
            assert.ok(await evaluate('!!document.querySelector("h1")'));
            assert.ok(await evaluate('[...document.querySelectorAll("a[href]")].every(a=>!/^javascript:/i.test(a.getAttribute("href")))'));
            assert.ok(await evaluate('[...document.querySelectorAll("nav a[aria-current=page]")].some(a=>new URL(a.href).pathname === location.pathname || (location.pathname.startsWith("/paket/") && new URL(a.href).pathname === "/paket"))'));
            if(width===390||width===1440)await screenshot(`customer-${routes[path]}-${width}`);
            if(width<1024){
                await evaluate('document.querySelector(".menu-trigger").click()');await until('document.querySelector("#menu-pelanggan").open');
                assert.ok(await evaluate('!!document.activeElement.closest("#menu-pelanggan")'));
                await cdp('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape',windowsVirtualKeyCode:27,nativeVirtualKeyCode:27});
                await cdp('Input.dispatchKeyEvent',{type:'keyUp',key:'Escape',code:'Escape',windowsVirtualKeyCode:27,nativeVirtualKeyCode:27});
                await until('!document.querySelector("#menu-pelanggan").open && document.activeElement.classList.contains("menu-trigger")');
            }
            if(path==='/portofolio'&&width>=1024){
                await evaluate('document.querySelector("#portofolio-karya").focus()');
                await cdp('Input.dispatchKeyEvent',{type:'keyDown',key:'ArrowRight',code:'ArrowRight',windowsVirtualKeyCode:39,nativeVirtualKeyCode:39});
                await cdp('Input.dispatchKeyEvent',{type:'keyUp',key:'ArrowRight',code:'ArrowRight',windowsVirtualKeyCode:39,nativeVirtualKeyCode:39});
                await until('document.querySelector("#portofolio-karya").scrollLeft > 0');
            }
        }
        await go('/paket');await evaluate('document.querySelector(".package-card-catalog a").click()');await until('location.pathname === "/paket/901" && document.readyState === "complete"');
        await go('/paket/901');assert.equal(await evaluate('new URL(document.querySelector(".detail-booking-link").href).searchParams.get("paket")'),'901');
        await evaluate('document.querySelector(".detail-booking-link").click()');await until('document.querySelector(".booking-container")?._x_dataStack && document.readyState === "complete"');
        assert.equal(await evaluate('document.querySelector("input[name=paket_layanan_id]:checked").value'),'901');
        console.log('PASS public pages, named navigation, mobile keyboard menu, gallery scroll, package handoff and overflow:',width);
    }
    assert.deepEqual(errors,[]);await writeFile(resolve(output,'browser-results.json'),JSON.stringify({result:'passed',viewports:[390,768,1024,1440],fixturesOnly:true,browserErrors:errors},null,2));
}finally{if(browser){await browser.cdp('Browser.close').catch(()=>{});browser.close();}await new Promise(done=>server.close(done));}
