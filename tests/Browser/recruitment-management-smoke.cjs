// Run from the USP directory with node --experimental-websocket tests/Browser/recruitment-management-smoke.cjs.
// The browser uses generated sample records; no real recruitment API calls are made.
const {spawn, execFileSync} = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');
const http = require('node:http');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname,'../..');
const output = path.join(root,'tmp');
const profile = fs.mkdtempSync(path.join(os.tmpdir(),'rm-browser-'));
const chrome = process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const wait = ms => new Promise(r=>setTimeout(r,ms));
const section = {id:'s1',name:'Faculty of Management Sciences',staff_type:'ACADEMIC',departments_count:2};
const departments = [{id:'d1',name:'Accounting',section_id:'s1',section,location:'University of Maiduguri'},{id:'d2',name:'Business Administration',section_id:'s1',section,location:'University of Maiduguri'}];
const jobs = Array.from({length:32},(_,i)=>({id:'j'+i,title:i%2?'LECTURER I':'ASSISTANT LECTURER',department_id:departments[i%2].id,department:departments[i%2],staff_type:'ACADEMIC',job_type:'FULL_TIME',experience_level:'ENTRY',status:i%3?'OPEN':'DRAFT',rank_order:i+1,location:'University of Maiduguri',description:'Applications are invited for this position.',requirements:['Relevant degree','Evidence of academic experience'],responsibilities:['Teaching and research'],qualifications:['Relevant qualification'],benefits:[],tags:[]}));
const access = [{id:1,name:'Sample Staff Member',username:'SP00001',can_access:true,can_export:false,can_view_cv:true,departments:['Accounting'],posts:['LECTURER I']}];
const records={jobs,departments,sections:[section],access,statistics:{jobs_count:32,open_jobs_count:21,departments_count:2,sections_count:1,submitted_applications_count:12540,applicants_count:13001}};
const php = "require 'vendor/autoload.php'; $app=require 'bootstrap/app.php'; $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); config(['app.recruitment_api_key'=>'fixture-only']); echo view('Admin.recruitment-management',['statistics'=>[],'accessList'=>[]])->render();";
const view = execFileSync('php',['-r',php],{cwd:root,encoding:'utf8'}).replace(/https?:\/\/[^"' ]+\/(css|js)\/recruitment-management\.(css|js)/g,'/$1/recruitment-management.$2');
const mock = '<script>const sample=' + JSON.stringify(records) + ';window.testWrites=[];window.fetch=async function(url,opt={}){const u=new URL(url,location.href);const p=u.pathname;const parts=p.split("/").filter(Boolean);let data;const method=opt.method||"GET";const input=opt.body?JSON.parse(opt.body):null;if(method!=="GET"){window.testWrites.push({path:p,method,input});const id=parts.at(-1);if(parts.includes("jobs")&&method==="PUT"){Object.assign(sample.jobs.find(j=>j.id===id),input)}if(p.includes("/access/update/")){Object.assign(sample.access.find(r=>String(r.id)===id),input)}return {ok:true,json:async()=>({success:true,data:{}})}}if(p.includes("/access/")){if(parts.at(-1)==="departments")data=sample.departments.map(d=>d.name);else if(parts.at(-1)==="posts")data=["ASSISTANT LECTURER","LECTURER I"];else if(parts.at(-1)==="users")data=[{username:"SP00002",name:"Another Staff Member"}]}else if(p.endsWith("/access"))data=sample.access;else data=sample[parts.at(-1)];return {ok:true,json:async()=>({success:true,data})}};</script>';
const html='<!doctype html><html><head><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="/dashboard/css/style.css"><link rel="stylesheet" href="/dashboard/fonts/fontawesome/css/fontawesome-all.min.css"><style>body{background:#eaf2fb;margin:0}.fixture-header{height:74px;background:#399dd6;color:white;padding:23px;font-size:19px}.fixture-sidebar{position:fixed;top:74px;bottom:0;width:245px;background:#121416;color:white;padding:26px}.fixture-content{margin-left:245px;padding:26px}@media(max-width:767px){.fixture-sidebar{display:none}.fixture-content{margin:0;padding:11px}.fixture-header{height:55px;padding:14px}}</style></head><body><header class="fixture-header">UNIMAID PORTAL</header><aside class="fixture-sidebar">Dashboard<br><br>Recruitment<br><br>Recruitment Management</aside><main class="fixture-content">' + mock + view + '</main></body></html>';
const server=http.createServer((req,res)=>{
    const pathname=new URL(req.url,'http://localhost').pathname;
    if(pathname==='/'){res.setHeader('Content-Type','text/html; charset=utf-8');res.end(html);return;}
    const file=path.resolve(root,'public','.'+pathname);
    if(!file.startsWith(path.join(root,'public')+path.sep)||!fs.existsSync(file)||!fs.statSync(file).isFile()){res.writeHead(404);res.end();return;}
    res.setHeader('Content-Type',({'.css':'text/css','.js':'application/javascript','.woff2':'font/woff2','.woff':'font/woff'})[path.extname(file)]||'application/octet-stream');
    fs.createReadStream(file).pipe(res);
});
let child, socket;
async function main(){
    await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));
    const base='http://127.0.0.1:'+server.address().port;
    child=spawn(chrome,['--headless=new','--disable-gpu','--no-first-run','--no-default-browser-check','--remote-debugging-port=0','--user-data-dir='+profile,'about:blank'],{windowsHide:true,stdio:'ignore'});
    const portFile=path.join(profile,'DevToolsActivePort');
    for(let i=0;i<80&&!fs.existsSync(portFile);i++)await wait(100);
    const port=fs.readFileSync(portFile,'utf8').split(/\r?\n/)[0];
    const targets=await fetch('http://127.0.0.1:'+port+'/json/list').then(r=>r.json());
    socket=new WebSocket(targets.find(t=>t.type==='page').webSocketDebuggerUrl);
    await new Promise((resolve,reject)=>{socket.onopen=resolve;socket.onerror=reject;});
    let n=0;const awaiting=new Map(),errors=[];
    socket.onmessage=e=>{const m=JSON.parse(e.data);if(m.id){const p=awaiting.get(m.id);awaiting.delete(m.id);if(p)m.error?p.reject(new Error(m.error.message)):p.resolve(m.result);}if(m.method==='Runtime.exceptionThrown')errors.push(m.params.exceptionDetails.text);};
    function call(method,params={}){return new Promise((resolve,reject)=>{const id=++n;awaiting.set(id,{resolve,reject});socket.send(JSON.stringify({id,method,params}));});}
    async function evalJs(expression){const out=await call('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(out.exceptionDetails)throw new Error(out.exceptionDetails.exception?.description||out.exceptionDetails.text);return out.result.value;}
    async function until(expression){for(let i=0;i<80;i++){if(await evalJs(expression))return;await wait(100);}throw new Error('Timed out: '+expression);}
    const click=selector=>evalJs('document.querySelector('+JSON.stringify(selector)+').click()');
    const input=(selector,value)=>evalJs('(()=>{const e=document.querySelector('+JSON.stringify(selector)+');e.value='+JSON.stringify(value)+';e.dispatchEvent(new Event("input",{bubbles:true}));e.dispatchEvent(new Event("change",{bubbles:true}));})()');
    async function screenshot(name){const shot=await call('Page.captureScreenshot',{format:'png'});fs.mkdirSync(output,{recursive:true});fs.writeFileSync(path.join(output,name),Buffer.from(shot.data,'base64'));}
    await call('Runtime.enable');await call('Page.enable');
    await call('Emulation.setDeviceMetricsOverride',{width:1440,height:1000,deviceScaleFactor:1,mobile:false});
    await call('Page.navigate',{url:base});
    await until('document.querySelectorAll("#rm-tbody tr").length===25');
    await evalJs('document.fonts.ready.then(()=>true)');
    await wait(200);
    assert.match(await evalJs('document.querySelector("#rm-result-count").textContent'),/32 of 32/);
    await screenshot('recruitment-ui-desktop.png');
    await click('#rm-next');assert.equal(await evalJs('document.querySelectorAll("#rm-tbody tr").length'),7);
    await click('[data-summary-tab="jobs"][data-summary-status="OPEN"]');
    assert.match(await evalJs('document.querySelector("#rm-result-count").textContent'),/21 of 32/);
    await click('#rm-filter-toggle');assert.equal(await evalJs('document.querySelector("#rm-advanced").hidden'),false);
    await input('[data-filter="section"]','s1');
    await click('#rm-reset');
    await input('#rm-search','ASSISTANT');
    await until('document.querySelectorAll("#rm-tbody tr").length===16');
    await click('#rm-tbody [data-action="edit"]');
    await until('document.querySelector("#rm-dialog").open');
    await click('[data-editor-tab="content"]');
    await input('[name="description"]','Updated overview');
    await input('[name="requirements"]','Requirement one\nRequirement two');
    await screenshot('recruitment-ui-editor.png');
    await click('#rm-dialog-save');
    await until('!document.querySelector("#rm-dialog").open && window.testWrites.length===1');
    assert.deepEqual(await evalJs('window.testWrites[0].input.requirements'),['Requirement one','Requirement two']);
    assert.equal(await evalJs('window.testWrites[0].input.description'),'Updated overview');
    await click('[data-tab="departments"]');await until('document.querySelectorAll("#rm-tbody tr").length===2');
    await click('[data-tab="sections"]');await until('document.querySelectorAll("#rm-tbody tr").length===1');
    await click('[data-tab="access"]');await click('#rm-refresh');await until('document.querySelectorAll("#rm-tbody tr").length===1');
    await click('#rm-tbody [data-action="edit"]');await until('!!document.querySelector("[data-scope=departments]")');
    await click('[name="can_export"]');await click('#rm-dialog-save');
    await until('!document.querySelector("#rm-dialog").open && window.testWrites.length===2');
    assert.equal(await evalJs('window.testWrites[1].input.can_export'),true);
    assert.deepEqual(await evalJs('window.testWrites[1].input.departments'),['Accounting']);
    await click('[data-tab="jobs"]');await click('#rm-reset');
    await call('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
    await wait(300);
    await evalJs('document.querySelector("#rm-toast").hidden=true;window.scrollTo(0,0)');
    assert.equal(await evalJs('document.documentElement.scrollWidth <= innerWidth'),true,'Mobile page overflows');
    assert.equal(await evalJs('getComputedStyle(document.querySelector("#rm-tbody tr")).display'),'grid');
    await screenshot('recruitment-ui-mobile.png');
    await evalJs('document.querySelector("#rm-table-wrap").scrollIntoView({block:"start"})');
    await wait(100);
    await screenshot('recruitment-ui-mobile-list.png');
    await click('#rm-tbody [data-action="edit"]');await click('[data-editor-tab="content"]');
    assert.equal(await evalJs('document.querySelector("#rm-dialog").scrollWidth <= document.querySelector("#rm-dialog").clientWidth+1'),true,'Mobile editor overflows');
    await screenshot('recruitment-ui-mobile-editor.png');
    assert.deepEqual(errors,[]);
    console.log('Browser smoke test passed: pagination, filters, job editor payload, staff access update, mobile layout and no JS exceptions.');
}
main().catch(err=>{console.error(err);process.exitCode=1;}).finally(()=>{if(socket)socket.close();if(child)child.kill();server.close();});
