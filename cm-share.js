/* Free-music share: page + per-track (lis-newsites-20261106). Needs /aw-share.js */
(function(){
function go(){
  var S=window.AWShare; if(!S) return setTimeout(go,80);
  var O=location.origin;
  var brand=(document.querySelector('meta[property="og:site_name"]')||{}).content
    || document.title.split('|').pop().trim() || location.hostname;
  var can=document.querySelector('link[rel=canonical]');
  var pageUrl=can?can.href:(O+location.pathname);
  var h1=document.querySelector('main h1, .sm h1, h1');
  if(h1 && !document.getElementById('aws-page')){
    var b=S.button('Share this page'); b.id='aws-page';
    b.onclick=function(){ S.open(pageUrl, h1.textContent.trim()+' – free music on '+brand); };
    h1.insertAdjacentElement('afterend', b);
  }
  var q=new URLSearchParams(location.search);
  document.querySelectorAll('div.hour[data-track], div.smhour').forEach(function(d){
    if(d.querySelector('.aws-btn.track')) return;
    var f=d.getAttribute('data-track');
    if(!f){
      var a=d.querySelector('audio');
      var m=a && /\/(?:g|sm\/g)\/([a-z0-9_]+)\.mp3/.exec(a.getAttribute('src')||'');
      f=m && m[1];
    }
    if(!f) return;
    var h=d.querySelector('h2,h3');
    var t=h ? ((h.childNodes[0] && h.childNodes[0].textContent) || h.textContent).trim() : f;
    var b=S.button('Share'); b.className+=' track';
    var link=pageUrl.split('?')[0]+'?track='+encodeURIComponent(f);
    b.onclick=function(){ S.open(link, t+' – free music on '+brand); };
    d.appendChild(b);
    if(q.get('track')===f || q.get('hour')===f){
      d.id='track-'+f;
      d.style.outline='2px solid rgba(80,140,160,.55)';
      d.style.borderRadius='12px';
      setTimeout(function(){ d.scrollIntoView({behavior:'smooth',block:'center'}); },350);
    }
  });
}
go();
})();
