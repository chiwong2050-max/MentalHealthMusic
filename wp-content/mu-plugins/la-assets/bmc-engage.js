/* ListenAudio support prompt: shows once per 7 days after real engagement. No tracking. */
(function(){var D=document,W=window,K='la_bmc',t0=Date.now();
function g(){try{return JSON.parse(localStorage.getItem(K))||{}}catch(e){return{}}}
function s(o){try{localStorage.setItem(K,JSON.stringify(o))}catch(e){}}
var st=g(),shown=0,pend=0,lt={};
/* supporter flag: BMC has no reliable return/callback to this site, so: ?supporter=1 return, or came back after >=20s on buymeacoffee.com */
if(/[?&](supporter|bmc_thanks)=1/.test(location.search)){st.sup=1;s(st)}
function chk(){st=g();if(st.out&&!st.sup&&Date.now()-st.out>=20000){st.sup=1;delete st.out;s(st);var c=D.getElementById('la-bmc');if(c)c.remove()}}
chk();D.addEventListener('visibilitychange',function(){if(!D.hidden)chk()});W.addEventListener('pageshow',chk);
function ok(){st=g();var n=Date.now();/* Not now: hide 21 days, then at most once per 30 days */if(st.nn&&n-st.nn<18144e5)return false;return !st.sup&&!shown&&!(st.last&&n-st.last<(st.nn?(st.last>st.nn?2592e6:0):6048e5))}
function hit(){if(!ok())return;var w=30000-(Date.now()-t0);if(w>0){if(!pend){pend=1;setTimeout(function(){pend=0;hit()},w)}return}show()}
function show(){shown=1;st.last=Date.now();st.n=(st.n||0)+1;s(st);
var c=D.createElement('div');c.id='la-bmc';c.setAttribute('role','dialog');c.setAttribute('aria-label','Support ListenAudio');
c.style.cssText='position:fixed;left:12px;top:12px;z-index:99999;max-width:290px;background:#fff;color:#222;border-radius:12px;box-shadow:0 4px 18px rgba(0,0,0,.18);padding:12px 14px;font:14px/1.4 system-ui,sans-serif';
c.innerHTML='<div>☕ <b>Enjoying the music?</b> These songs are free. A coffee helps keep them coming.</div><div style="margin-top:8px;display:flex;gap:8px"><a href="https://buymeacoffee.com/aussieloo" target="_blank" rel="noopener" style="background:#FFDD00;color:#000;padding:6px 12px;border-radius:8px;text-decoration:none;font-weight:600">Support</a><button type="button" style="background:none;border:1px solid #ccc;border-radius:8px;padding:6px 12px;cursor:pointer;color:#444">Not now</button></div>';
c.querySelector('button').onclick=function(){st=g();st.nn=Date.now();s(st);c.remove()};c.querySelector('a').onclick=function(){setTimeout(function(){c.remove()},300)};
D.body.appendChild(c)}
D.addEventListener('ended',function(e){if(e.target.tagName==='AUDIO')hit()},true);
D.addEventListener('timeupdate',function(e){var a=e.target;if(a.tagName!=='AUDIO')return;var k=a.currentSrc||'x',n=Date.now();if(lt[k]&&n-lt[k].t<2000)lt[k].s+=(n-lt[k].t)/1000;else lt[k]=lt[k]||{s:0};lt[k].t=n;if(lt[k].s>=60&&!lt[k].d){lt[k].d=1;hit()}},true);
D.addEventListener('click',function(e){var L=e.target.closest&&e.target.closest('a[href*="buymeacoffee.com"]');if(L){st=g();st.out=Date.now();st.last=Date.now();s(st)}var b=e.target.closest&&e.target.closest('button,a');if(b&&/(♡|Save|Library)/i.test(b.textContent||'')&&!/Not now/.test(b.textContent))setTimeout(hit,500)},true);
W.__laBmcTest=function(){t0=0;hit()};})();
