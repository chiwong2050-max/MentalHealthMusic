/* Still-listening pause after 60 minutes with no interaction.
   Undo: remove this file and any script tags or loaders that include it. */
(function(){
  if (window.AWStillListen) return;
  var IDLE = 60 * 60 * 1000;
  var last = Date.now();
  var box = null;
  var paused = [];

  function touch(){ last = Date.now(); }

  function sleepActive(){
    if (window.AWSleepUntil && Date.now() < window.AWSleepUntil) return true;
    var st = document.getElementById('st');
    if (st && st.tagName === 'SELECT' && parseInt(st.value, 10) > 0) return true;
    var on = document.querySelector('#pst.on, #smsleep.on, .sleep button.on[data-s]:not([data-s="0"])');
    if (on) return true;
    return false;
  }

  function playing(){
    return Array.prototype.filter.call(document.querySelectorAll('audio,video'), function(a){
      return a && !a.paused && !a.ended && a.readyState > 0;
    });
  }

  function hide(){
    if (box) {
      box.hidden = true;
      box.setAttribute('hidden', '');
    }
  }

  function show(){
    if (!box){
      box = document.createElement('div');
      box.id = 'aw-still-listen';
      box.setAttribute('role', 'dialog');
      box.setAttribute('aria-modal', 'true');
      box.setAttribute('aria-labelledby', 'awsl-title');
      box.innerHTML = '<div class="awsl-card"><p id="awsl-title">Still listening?</p>' +
        '<p>Playback was paused after an hour with no interaction.</p>' +
        '<button type="button" id="awsl-go">Tap to continue</button></div>';
      var s = document.createElement('style');
      s.textContent =
        '#aw-still-listen{position:fixed;inset:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;background:rgba(15,23,42,.55);padding:16px}' +
        '#aw-still-listen[hidden]{display:none!important}' +
        '#aw-still-listen .awsl-card{background:#fff;color:#0f172a;max-width:22rem;width:100%;border-radius:16px;padding:1.25rem 1.4rem;box-shadow:0 10px 40px rgba(0,0,0,.22);font:16px/1.45 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;text-align:center}' +
        '#aw-still-listen p{margin:0 0 .65rem}' +
        '#awsl-title{font-weight:700;font-size:1.15rem}' +
        '#awsl-go{appearance:none;border:0;border-radius:999px;background:#0f766e;color:#fff;font:inherit;font-weight:700;padding:.8rem 1.25rem;min-height:44px;min-width:44px;cursor:pointer;width:100%}' +
        '#awsl-go:focus{outline:3px solid #99f6e4;outline-offset:2px}';
      document.head.appendChild(s);
      document.body.appendChild(box);
      box.querySelector('#awsl-go').addEventListener('click', function(){
        touch();
        hide();
        paused.forEach(function(a){
          try { var p = a.play(); if (p && p.catch) p.catch(function(){}); } catch (e) {}
        });
        paused = [];
      });
    }
    box.hidden = false;
    box.removeAttribute('hidden');
    var btn = box.querySelector('#awsl-go');
    if (btn) btn.focus();
  }

  function onInteract(e){
    if (box && !box.hidden && e && e.target && (e.target.id === 'awsl-go' || (e.target.closest && e.target.closest('#aw-still-listen')))) return;
    touch();
  }

  ['pointerdown','keydown','click','touchstart'].forEach(function(ev){
    document.addEventListener(ev, onInteract, {passive:true, capture:true});
  });
  document.addEventListener('seeked', touch, true);
  document.addEventListener('volumechange', touch, true);

  setInterval(function(){
    if (sleepActive()) return;
    if (Date.now() - last < IDLE) return;
    var els = playing();
    if (!els.length) return;
    paused = els;
    els.forEach(function(a){ try { a.pause(); } catch (x) {} });
    show();
  }, 10000);

  window.AWStillListen = {touch: touch};
})();
