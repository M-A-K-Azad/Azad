
(function(){
  var root=document.getElementById('wbwosSearch'); if(!root||root.dataset.ready) return; root.dataset.ready=1;
  var input=root.querySelector('#wbwosInput'), drop=root.querySelector('#wbwosDrop'), list=root.querySelector('#wbwosList'),
      all=root.querySelector('#wbwosAll'), form=root.querySelector('form');
  var CFG=window.WBWOS||{},API=CFG.api||'/wp-json/wc/store/v1/products', timer, ctrl, idx=-1, MIN=2;
  var POSTS=CFG.mode==='posts', PER=Math.max(1,Math.min(12,CFG.perPage||6));
  var POPULAR=CFG.popular||[];
  var HINTS=CFG.hints&&CFG.hints.length?CFG.hints:['Search…'];

  /* rotating typed placeholder */
  var reduce=window.matchMedia('(prefers-reduced-motion:reduce)').matches;
  if(!reduce&&HINTS.length>1){
    var h=0,c=0,dir=1,wait=0;
    setInterval(function(){
      if(document.activeElement===input||input.value) return;
      if(wait>0){wait--;return;}
      var t=HINTS[h]; c+=dir; input.placeholder=t.slice(0,c)||' ';
      if(c>=t.length){dir=-1;wait=16;}
      else if(c<=0){dir=1;h=(h+1)%HINTS.length;wait=3;}
    },70);
  }

  function esc(s){return String(s).replace(/[&<>"']/g,function(m){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]});}
  function hl(name,q){
    var n=esc(name),r=esc(q).replace(/[.*+?^${}()|[\]\\]/g,'\\$&');
    return r?n.replace(new RegExp('('+r+')','ig'),'<mark>$1</mark>'):n;
  }
  function money(p,v){
    var m=p.currency_minor_unit||0,n=(+v)/Math.pow(10,m);
    return (p.currency_prefix||'')+n.toLocaleString('en-US',{minimumFractionDigits:m,maximumFractionDigits:m})+(p.currency_suffix||'');
  }
  function open(){drop.hidden=false;input.setAttribute('aria-expanded','true');}
  function close(){drop.hidden=true;input.setAttribute('aria-expanded','false');idx=-1;}
  function setAll(q){all.hidden=false;all.href=(CFG.home||'/')+'?s='+encodeURIComponent(q)+(POSTS?'':'&post_type=product');}

  function showPopular(){
    if(!POPULAR.length){close();return;}
    list.innerHTML='<li class="wbwos-chips"><b>'+esc(CFG.popularT||'')+'</b>'+POPULAR.map(function(t){return '<button type="button" class="wbwos-chip">'+esc(t)+'</button>'}).join('')+'</li>';
    all.hidden=true; open();
  }
  function showLoading(){
    list.innerHTML='<li class="wbwos-sk"><i></i><span></span></li><li class="wbwos-sk"><i></i><span></span></li><li class="wbwos-sk"><i></i><span></span></li>';
    all.hidden=true; open();
  }
  function render(items,q){
    if(!items.length){list.innerHTML='<li class="wbwos-msg">'+esc(CFG.noneT||'No results for “%s”.').replace('%s',esc(q))+'</li>';all.hidden=true;open();return;}
    if(POSTS){
      list.innerHTML=items.map(function(p,i){
        var type=p.label||(p.subtype||'').replace(/[-_]/g,' ').replace(/^./,function(c){return c.toUpperCase()});
        return '<li class="wbwos-item" role="option" id="wbwosO'+i+'"><a href="'+esc(p.url)+'">'+(p.image?'<img src="'+esc(p.image)+'" alt="" loading="lazy">':'')+'<span class="wbwos-meta"><span class="wbwos-name">'+hl(p.title,q)+'</span><span class="wbwos-cat">'+esc(type)+'</span></span></a></li>';
      }).join('');
      setAll(q); open(); idx=-1; return;
    }
    list.innerHTML=items.map(function(p,i){
      var img=(p.images&&p.images[0])?(p.images[0].thumbnail||p.images[0].src):'';
      var cat=(p.categories&&p.categories[0])?p.categories[0].name:'';
      var pr=p.prices||{}, sale=pr.sale_price&&pr.sale_price!==pr.regular_price;
      return '<li class="wbwos-item" role="option" id="wbwosO'+i+'"><a href="'+esc(p.permalink)+'">'+
        (img?'<img src="'+esc(img)+'" alt="" loading="lazy">':'<img alt="">')+
        '<span class="wbwos-meta"><span class="wbwos-name">'+hl(p.name,q)+'</span><span class="wbwos-cat">'+esc(cat)+'</span></span>'+
        '<span class="wbwos-price">'+(sale?'<s>'+money(pr,pr.regular_price)+'</s>':'')+money(pr,pr.price)+'</span></a></li>';
    }).join('');
    setAll(q); open(); idx=-1;
  }
  function decode(s){var t=document.createElement('textarea');t.innerHTML=s;return t.value;}

  function search(q){
    if(ctrl) ctrl.abort(); ctrl=new AbortController(); showLoading();
    fetch(API+(API.indexOf('?')>-1?'&':'?')+'per_page='+PER+'&search='+encodeURIComponent(q),{signal:ctrl.signal,headers:{Accept:'application/json'}})
      .then(function(r){if(!r.ok) throw 0; return r.json();})
      .then(function(d){d.forEach(function(p){if(p.name)p.name=decode(p.name);if(p.title)p.title=decode(p.title);}); render(d,q);})
      .catch(function(e){ if(e&&e.name==='AbortError') return;
        list.innerHTML='<li class="wbwos-msg">'+esc(CFG.errorT||'')+'</li>'; all.hidden=true; open(); });
  }

  input.addEventListener('input',function(){
    clearTimeout(timer); var q=input.value.trim();
    if(q.length<MIN){ if(ctrl) ctrl.abort(); q.length?close():showPopular(); return; }
    timer=setTimeout(function(){search(q)},260);
  });
  input.addEventListener('focus',function(){ if(!input.value.trim()) showPopular(); else if(list.children.length) open(); });
  input.addEventListener('keydown',function(e){
    var items=list.querySelectorAll('.wbwos-item'); if(drop.hidden||!items.length){ if(e.key==='Escape') close(); return; }
    if(e.key==='ArrowDown'||e.key==='ArrowUp'){
      e.preventDefault(); idx=(idx+(e.key==='ArrowDown'?1:-1)+items.length)%items.length;
      items.forEach(function(el,i){el.setAttribute('aria-selected',i===idx)});
      input.setAttribute('aria-activedescendant',items[idx].id); items[idx].scrollIntoView({block:'nearest'});
    } else if(e.key==='Enter'&&idx>-1){ e.preventDefault(); items[idx].querySelector('a').click(); }
    else if(e.key==='Escape'){ close(); }
  });
  list.addEventListener('click',function(e){
    var chip=e.target.closest('.wbwos-chip'); if(!chip) return;
    input.value=chip.textContent; input.focus(); search(input.value.trim());
  });
  document.addEventListener('click',function(e){ if(!root.contains(e.target)) close(); });
  form.addEventListener('submit',function(e){ if(!input.value.trim()){ e.preventDefault(); input.focus(); } });
})();


/* Place below header + JS-driven orbit around the bar */
(function(){
  var el=document.getElementById('wbwosSearch'); if(!el) return;
  var orbit=el.querySelector('.wbwos-orbit'), icons=[].slice.call(orbit.children), g=null, raf=0, visible=true;
  var reduce=window.matchMedia('(prefers-reduced-motion:reduce)').matches;

  var CFG=window.WBWOS||{};
  function place(){
    if(CFG.auto===false||el.dataset.placed){ el.classList.add('wbwos-ready'); return; }
    var sels=['.elementor-location-header','#masthead','header.site-header','#site-header','header[role="banner"]','body > header','header'];
    var h=null; for(var i=0;i<sels.length&&!h;i++){ h=document.querySelector(sels[i]); }
    if(h&&h.parentNode){ h.parentNode.insertBefore(el,h.nextSibling); }
    else { var m=document.querySelector('main,#content,.site-main'); if(m&&m.parentNode) m.parentNode.insertBefore(el,m); }
    el.classList.add('wbwos-ready');
  }
  function measure(){
    if(!icons.length) return false;
    var w=orbit.clientWidth,h=orbit.clientHeight; if(!w||!h) return false;
    var r=h/2,s=Math.max(0,w-2*r);
    g={w:w,h:h,r:r,s:s,half:Math.PI*r,L:2*s+2*Math.PI*r,sz:icons[0].getBoundingClientRect().width||28};
    return true;
  }
  function point(d){
    d=((d%g.L)+g.L)%g.L; var a;
    if(d<g.s) return [g.r+d,0];
    if(d<g.s+g.half){a=(d-g.s)/g.r; return [g.r+g.s+g.r*Math.sin(a), g.r-g.r*Math.cos(a)];}
    if(d<2*g.s+g.half) return [g.r+g.s-(d-g.s-g.half), g.h];
    a=(d-2*g.s-g.half)/g.r; return [g.r-g.r*Math.sin(a), g.r+g.r*Math.cos(a)];
  }
  function draw(t){
    if(!g) return;
    var speed=g.L/Math.max(4,CFG.speed||24), base=(t/1000)*speed, gap=g.L/icons.length, half=g.sz/2;
    for(var i=0;i<icons.length;i++){
      var p=point(base+i*gap);
      icons[i].style.transform='translate3d('+(p[0]-half).toFixed(1)+'px,'+(p[1]-half).toFixed(1)+'px,0)';
    }
  }
  function loop(t){ if(visible) draw(t); raf=requestAnimationFrame(loop); }
  function start(){
    if(!measure()) return;
    orbit.classList.add('wbwos-on');
    cancelAnimationFrame(raf);
    if(reduce){ draw(0); } else { raf=requestAnimationFrame(loop); }
  }
  place(); start();
  window.addEventListener('load',start);
  window.addEventListener('resize',function(){ if(measure()&&reduce) draw(0); });
  if('ResizeObserver' in window) new ResizeObserver(function(){ measure(); }).observe(orbit);
  if('IntersectionObserver' in window) new IntersectionObserver(function(e){ visible=e[0].isIntersecting; }).observe(el);
})();
