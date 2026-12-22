// node --experimental-websocket tests/Browser/nelfund-receipts-smoke.cjs
// Uses sample data and a mocked download; never calls the live portal.
const {spawn,execFileSync}=require('node:child_process');
const fs=require('node:fs'), path=require('node:path'), os=require('node:os'), http=require('node:http'), assert=require('node:assert/strict');
const root=path.resolve(__dirname,'../..');
const profile=fs.mkdtempSync(path.join(os.tmpdir(),'nf-receipt-ui-'));
const chrome=process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const wait=ms=>new Promise(r=>setTimeout(r,ms));
const php="require 'vendor/autoload.php'; $app=require 'bootstrap/app.php'; $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); echo view('Admin.nelfund-workspace-style')->render(); echo view('Admin.nelfund-receipt-download')->render();";
const view=execFileSync('php',['-r',php],{cwd:root,encoding:'utf8'});
const mock='<script>window.testDownloads=[];window.fetch=async function(url){if(String(url).includes("/plan"))return new Response(JSON.stringify({total:162,session:"2025/2026",batch_size:75,parts:[{part:1,count:75,url:"/download/1"},{part:2,count:75,url:"/download/2"},{part:3,count:12,url:"/download/3"}]}),{headers:{"Content-Type":"application/json"}});return new Response(new Blob(["fake sample ZIP"]),{headers:{"Content-Disposition":"attachment; filename=sample.zip","Content-Type":"application/zip"}})};const click=HTMLAnchorElement.prototype.click;HTMLAnchorElement.prototype.click=function(){if(this.download){window.testDownloads.push(this.download);return;}return click.call(this);};</script>';
const html='<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/dashboard/css/style.css"><link rel="stylesheet" href="/dashboard/fonts/fontawesome/css/fontawesome-all.min.css"><link rel="stylesheet" href="/css/nelfund-payments.css"></head><body><main class="nf-workspace nfm" style="padding:22px"><h1>NELFUND payments</h1><button type="button" class="nf-btn nf-primary" id="nfmReceiptsButton" data-url="/plan?session=2025%2F2026">Download receipts</button>'+view+'</main>'+mock+'<script src="/js/nelfund-async.js" defer></script><script src="/js/nelfund-receipts.js" defer></script></body></html>';
const server=http.createServer((req,res)=>{
    const pathname=new URL(req.url,'http://localhost').pathname;
    if(pathname==='/'){res.setHeader('Content-Type','text/html; charset=utf-8');res.end(html);return;}
    const file=path.resolve(root,'public','.'+pathname);
    if(!file.startsWith(path.join(root,'public')+path.sep)||!fs.existsSync(file)||!fs.statSync(file).isFile()){res.writeHead(404);res.end();return;}
    res.setHeader('Content-Type',({'.css':'text/css','.js':'application/javascript','.woff2':'font/woff2','.woff':'font/woff'})[path.extname(file)]||'application/octet-stream');fs.createReadStream(file).pipe(res);
});
let child,socket;
async function run(){
    await new Promise(r=>server.listen(0,'127.0.0.1',r));
    child=spawn(chrome,['--headless=new','--disable-gpu','--no-first-run','--remote-debugging-port=0','--user-data-dir='+profile,'about:blank'],{windowsHide:true,stdio:'ignore'});
    const file=path.join(profile,'DevToolsActivePort');
    for(let i=0;i<80&&!fs.existsSync(file);i++)await wait(100);
    const port=fs.readFileSync(file,'utf8').split(/\r?\n/)[0];
    const targets=await fetch('http://127.0.0.1:'+port+'/json/list').then(r=>r.json());
    socket=new WebSocket(targets.find(t=>t.type==='page').webSocketDebuggerUrl);
    await new Promise((r,j)=>{socket.onopen=r;socket.onerror=j;});
    let sequence=0;const pending=new Map(),errors=[];
    socket.onmessage=e=>{const m=JSON.parse(e.data);if(m.id){const p=pending.get(m.id);pending.delete(m.id);if(p)m.error?p.reject(new Error(m.error.message)):p.resolve(m.result);}if(m.method==='Runtime.exceptionThrown')errors.push(m.params.exceptionDetails.text);};
    const call=(method,params={})=>new Promise((resolve,reject)=>{const id=++sequence;pending.set(id,{resolve,reject});socket.send(JSON.stringify({id,method,params}));});
    async function evaluate(expression){const r=await call('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw new Error(r.exceptionDetails.exception?.description||r.exceptionDetails.text);return r.result.value;}
    async function until(expression){for(let i=0;i<80;i++){if(await evaluate(expression))return;await wait(100);}throw new Error('Timed out: '+expression);}
    const click=id=>evaluate('document.getElementById('+JSON.stringify(id)+').click()');
    await call('Runtime.enable');await call('Page.enable');await call('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
    await call('Page.navigate',{url:'http://127.0.0.1:'+server.address().port});
    await until('document.readyState==="complete"');
    await click('nfmReceiptsButton');
    await until('!document.getElementById("nfmReceiptPlan").hidden');
    assert.equal(await evaluate('document.getElementById("nfmReceiptTotal").textContent'),'162');
    assert.equal(await evaluate('document.getElementById("nfmReceiptPart").options.length'),3);
    assert.equal(await evaluate('document.documentElement.scrollWidth <= innerWidth'),true);
    await evaluate('document.fonts.ready.then(()=>true)');await wait(200);
    const shot=await call('Page.captureScreenshot',{format:'png'});
    fs.mkdirSync(path.join(root,'tmp/pdfs'),{recursive:true});fs.writeFileSync(path.join(root,'tmp/pdfs/nelfund-receipts-mobile.png'),Buffer.from(shot.data,'base64'));
    await click('nfmReceiptDownload');await until('window.testDownloads.length===1');
    assert.equal(await evaluate('document.getElementById("nfmReceiptPart").value'),'1');
    assert.match(await evaluate('document.getElementById("nfmReceiptDone").textContent'),/1 of 3/);
    await click('nfmReceiptDownload');await until('window.testDownloads.length===2');
    await click('nfmReceiptDownload');await until('window.testDownloads.length===3');
    assert.match(await evaluate('document.getElementById("nfmReceiptDone").textContent'),/3 of 3/);
    await evaluate('document.querySelector("[data-nfm-receipt-close]").click()');
    assert.equal(await evaluate('document.getElementById("nfmReceiptsDialog").open'),false);
    assert.deepEqual(errors,[]);
    console.log('Browser smoke test passed: mobile modal, three ZIP parts, download progress, next-part selection, close and no JS exceptions.');
}
run().catch(e=>{console.error(e);process.exitCode=1;}).finally(()=>{socket?.close();child?.kill();server.close();});
