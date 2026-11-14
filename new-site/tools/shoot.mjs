// Full-page screenshots with headless Edge over the DevTools protocol (no npm packages).
// The viewport stays at the given size, so 100svh heroes look the way a visitor sees them;
// the page is scrolled to the bottom first so lazy images and scroll reveals all fire.
//
// Usage: node new-site/tools/shoot.mjs <url> <out.png> [width] [height] [mobile]
import { spawn } from 'node:child_process';
import { writeFileSync, mkdtempSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const [url, out, w = '1366', h = '900', mobile = ''] = process.argv.slice(2);
const EDGE = 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
const port = 9300 + Math.floor(Math.random() * 500);
const profile = mkdtempSync(join(tmpdir(), 'edge-shot-'));
const edge = spawn(EDGE, ['--headless=new', '--disable-gpu', '--hide-scrollbars', `--remote-debugging-port=${port}`,
  `--user-data-dir=${profile}`, `--window-size=${w},${h}`, 'about:blank'], { stdio: 'ignore' });

const sleep = ms => new Promise(r => setTimeout(r, ms));
let target;
for (let i = 0; i < 50 && !target; i++) {
  try { target = (await (await fetch(`http://127.0.0.1:${port}/json/list`)).json()).find(t => t.type === 'page'); }
  catch { await sleep(200); }
}
const ws = new WebSocket(target.webSocketDebuggerUrl);
await new Promise(r => ws.addEventListener('open', r, { once: true }));
let id = 0; const pending = new Map();
ws.addEventListener('message', e => { const m = JSON.parse(e.data); if (pending.has(m.id)) { pending.get(m.id)(m); pending.delete(m.id); } });
const send = (method, params = {}) => new Promise(r => { const i = ++id; pending.set(i, r); ws.send(JSON.stringify({ id: i, method, params })); });
const evalJs = async expr => (await send('Runtime.evaluate', { expression: expr, awaitPromise: true, returnByValue: true })).result?.result?.value;

await send('Page.enable');
await send('Emulation.setDeviceMetricsOverride', { width: +w, height: +h, deviceScaleFactor: 1, mobile: !!mobile });
if (mobile) await send('Emulation.setTouchEmulationEnabled', { enabled: true });
await send('Page.navigate', { url });
await sleep(4000);
// scroll through the page so IntersectionObserver reveals and lazy images fire, then back to top
await evalJs(`(async()=>{document.documentElement.style.scrollBehavior='auto';const H=document.documentElement.scrollHeight;for(let y=0;y<H;y+=${+h/2}){scrollTo(0,y);await new Promise(r=>setTimeout(r,120));}document.querySelectorAll('.reveal').forEach(e=>e.classList.add('in'));scrollTo(0,0);await new Promise(r=>setTimeout(r,1500));return H})()`);
const height = await evalJs('document.documentElement.scrollHeight');
const shot = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: true, clip: { x: 0, y: 0, width: +w, height: Math.min(height, 16000), scale: 1 } });
writeFileSync(out, Buffer.from(shot.result.data, 'base64'));
console.log(`${out}  ${w}x${Math.min(height, 16000)}`);
ws.close(); edge.kill();
