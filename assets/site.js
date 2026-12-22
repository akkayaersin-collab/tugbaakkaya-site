(function(){
var d=document;
function openYT(id){var b=d.getElementById('vbox');if(!b)return;b.querySelector('.vfr').innerHTML='<iframe src="https://www.youtube-nocookie.com/embed/'+id+'?autoplay=1&rel=0&playsinline=1" title="Video" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>';b.hidden=false;d.body.style.overflow='hidden';}
function closeYT(){var b=d.getElementById('vbox');if(!b)return;b.hidden=true;b.querySelector('.vfr').innerHTML='';d.body.style.overflow='';}
d.addEventListener('click',function(e){var t=e.target.closest('[data-yt]');if(t){e.preventDefault();openYT(t.getAttribute('data-yt'));return;}
if(e.target.closest('.vx')||e.target.id==='vbox'){closeYT();return;}
var c=e.target.closest('.cb');if(c){var tr=c.parentNode.querySelector('.track');tr.scrollBy({left:(c.classList.contains('next')?1:-1)*Math.min(360,tr.clientWidth*0.9),behavior:'smooth'});}});
d.addEventListener('keydown',function(e){if(e.key==='Escape')closeYT();});
d.addEventListener('submit',function(e){var f=e.target.closest('.wform');if(!f)return;e.preventDefault();var g=function(n){return (f.elements[n].value||'').trim()};var tr=f.getAttribute('data-tr')==='1';
var m=(tr?'Merhaba, ben '+g('n')+'. '+g('s')+' hakkında bilgi/randevu almak istiyorum.':'Hello, I am '+g('n')+'. I would like information/an appointment about '+g('s')+'.')+(g('p')?(tr?' Telefonum: ':' My phone: ')+g('p'):'')+(g('m')?' '+g('m'):'');
window.open('https://wa.me/'+f.getAttribute('data-wa')+'?text='+encodeURIComponent(m),'_blank','noopener');});
})();
(function(){var h=document.querySelector("header.nav");if(!h)return;var f=function(){h.classList.toggle("scrolled",window.scrollY>40)};f();window.addEventListener("scroll",f,{passive:true})})();
