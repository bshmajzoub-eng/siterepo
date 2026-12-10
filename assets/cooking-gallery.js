document.querySelectorAll('[data-cooking-gallery]').forEach(gallery=>{
  const track=gallery.querySelector('.cooking-gallery-track');
  const slides=[...track.children],dots=[...gallery.querySelectorAll('[data-gallery-dot]')];
  if(slides.length<2)return;
  const play=gallery.querySelector('[data-gallery-play]'),status=gallery.querySelector('.cooking-gallery-status');
  const reduced=matchMedia('(prefers-reduced-motion: reduce)');
  let index=0,paused=reduced.matches,hover=false,touch=false,timer=null,frame=null;
  const update=()=>{index=Math.max(0,Math.min(slides.length-1,Math.round(track.scrollLeft/track.clientWidth)));dots.forEach((dot,i)=>{if(i===index)dot.setAttribute('aria-current','true');else dot.removeAttribute('aria-current');});};
  const go=(next,manual=false)=>{const n=(next+slides.length)%slides.length;track.scrollTo({left:n*track.clientWidth,behavior:reduced.matches?'instant':'smooth'});if(manual)status.textContent=`الصورة ${n+1} من ${slides.length}`;};
  function schedule(){clearTimeout(timer);timer=null;if(paused||hover||touch||document.hidden||gallery.contains(document.activeElement))return;timer=setTimeout(()=>{go(index+1);schedule();},5500);}
  const label=()=>{play.textContent=paused?'تشغيل':'إيقاف';play.setAttribute('aria-label',paused?'تشغيل التبديل التلقائي':'إيقاف التبديل التلقائي');};
  gallery.querySelector('[data-gallery-prev]').addEventListener('click',()=>{go(index-1,true);schedule();});
  gallery.querySelector('[data-gallery-next]').addEventListener('click',()=>{go(index+1,true);schedule();});
  dots.forEach((dot,i)=>dot.addEventListener('click',()=>{go(i,true);schedule();}));
  play.addEventListener('click',()=>{paused=!paused;label();schedule();});
  track.addEventListener('keydown',event=>{if(!['ArrowLeft','ArrowRight','Home','End'].includes(event.key))return;event.preventDefault();go(event.key==='Home'?0:event.key==='End'?slides.length-1:index+(event.key==='ArrowRight'?1:-1),true);schedule();});
  track.addEventListener('scroll',()=>{if(frame)return;frame=requestAnimationFrame(()=>{update();frame=null;});},{passive:true});
  gallery.addEventListener('pointerenter',event=>{if(event.pointerType!=='touch'){hover=true;schedule();}});
  gallery.addEventListener('pointerleave',()=>{hover=false;schedule();});
  track.addEventListener('pointerdown',()=>{touch=true;schedule();});
  let swipe=null;
  gallery.addEventListener('touchstart',event=>{if(event.touches.length===1){const point=event.touches[0];swipe={x:point.clientX,y:point.clientY,index};touch=true;schedule();}else swipe=null;},{passive:true});
  gallery.addEventListener('touchend',event=>{
    if(swipe&&event.changedTouches.length){const point=event.changedTouches[0],dx=point.clientX-swipe.x,dy=point.clientY-swipe.y;if(Math.abs(dx)>45&&Math.abs(dx)>Math.abs(dy)*1.2)go(swipe.index+(dx<0?1:-1),true);}
    swipe=null;touch=false;schedule();
  },{passive:true});
  gallery.addEventListener('touchcancel',()=>{swipe=null;touch=false;schedule();},{passive:true});
  const release=()=>{if(touch){touch=false;schedule();}};
  window.addEventListener('pointerup',release);window.addEventListener('pointercancel',release);
  gallery.addEventListener('focusin',schedule);gallery.addEventListener('focusout',()=>setTimeout(schedule,0));
  document.addEventListener('visibilitychange',schedule);
  reduced.addEventListener('change',()=>{if(reduced.matches){paused=true;label();schedule();}});
  new ResizeObserver(()=>{track.scrollTo({left:index*track.clientWidth,behavior:'instant'});}).observe(track);
  gallery.dataset.galleryReady='true';label();schedule();
});
