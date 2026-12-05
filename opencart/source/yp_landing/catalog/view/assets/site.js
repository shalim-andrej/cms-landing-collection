
(()=>{const reduce=matchMedia('(prefers-reduced-motion: reduce)');if(!reduce.matches&&'IntersectionObserver' in window){document.documentElement.classList.add('motion');const io=new IntersectionObserver(entries=>entries.forEach(e=>{if(e.isIntersecting){e.target.classList.add('seen');io.unobserve(e.target)}}),{threshold:.08});document.querySelectorAll('.reveal').forEach(e=>io.observe(e))}const header=document.querySelector('.header');let tick=false;function update(){header.classList.toggle('scrolled',scrollY>25);tick=false}addEventListener('scroll',()=>{if(!tick){tick=true;requestAnimationFrame(update)}},{passive:true});update();const menu=document.querySelector('.menu'),nav=document.querySelector('.nav');function closeMenu(){menu.setAttribute('aria-expanded','false');menu.setAttribute('aria-label','Открыть меню');nav.classList.remove('open')}menu.addEventListener('click',()=>{const open=menu.getAttribute('aria-expanded')!=='true';menu.setAttribute('aria-expanded',String(open));menu.setAttribute('aria-label',open?'Закрыть меню':'Открыть меню');nav.classList.toggle('open',open)});nav.querySelectorAll('a').forEach(a=>a.addEventListener('click',closeMenu));addEventListener('keydown',e=>{if(e.key==='Escape')closeMenu()})})();

// Continuous campaign direction. The offer and CTA never leave the screen.
(()=>{
const hero=document.querySelector('.campaign');if(!hero)return;
const reduced=matchMedia('(prefers-reduced-motion: reduce)'),left=hero.querySelector('[data-object=left]'),right=hero.querySelector('[data-object=right]'),percent=hero.querySelector('.campaign-percent');
const images={bottle:hero.querySelector('#cut-bottle').src,clock:hero.querySelector('#cut-clock').src,shoe:hero.querySelector('#cut-shoe').src,phones:hero.querySelector('#cut-phones').src,kettle:hero.querySelector('#cut-kettle').src,bag:hero.querySelector('#cut-bag').src,toy:hero.querySelector('#cut-toy').src,game:hero.querySelector('#cut-game').src};
const scenes=[{palette:'acid',brand:'yandexmarket',left:'bag',right:'phones',labels:['04 / СТИЛЬ И АКСЕССУАРЫ','02 / ТЕХНИКА']},{palette:'blue',brand:'ozon',left:'game',right:'toy',labels:['05 / ДЛЯ ИГРЫ','06 / ДЛЯ РАДОСТИ']},{palette:'pink',brand:'wildberries',left:'shoe',right:'bottle',labels:['01 / НА КАЖДЫЙ ДЕНЬ','07 / ДЛЯ СПОРТА']},{palette:'coral',brand:'aliexpress',left:'kettle',right:'clock',labels:['03 / ДЛЯ ДОМА','08 / ДЛЯ УЮТА']}];
let active=0,timer=null,visible=true,running=[],timeouts=[],switching=false;
function schedule(fn,t){const id=setTimeout(fn,t);timeouts.push(id)}
function change(){if(reduced.matches||document.hidden||!visible||switching||!Element.prototype.animate)return;switching=true;active=(active+1)%scenes.length;const next=scenes[active];hero.dataset.palette=next.palette;hero.dataset.motion='transition';hero.dataset.brand=next.brand;hero.querySelectorAll('.disc-brand').forEach(el=>el.classList.toggle('active',el.dataset.brand===next.brand));
[left,right].forEach((node,i)=>{const sign=i===0?-1:1,angle=i===0?-24:18;
const a=node.animate([{opacity:1,transform:`translateY(0) rotate(${angle}deg) scale(1)`},{opacity:0,transform:`translateY(-95px) rotate(${angle+sign*28}deg) scale(.65)`}],{duration:600,easing:'cubic-bezier(.65,0,.35,1)',fill:'forwards'});running.push(a);
schedule(()=>{node.querySelector('img').src=images[i===0?next.left:next.right];node.dataset.product=i===0?next.left:next.right;const img=node.querySelector('img');img.style.objectFit='contain';const widths={kettle:'66%',bag:'85%',toy:'80%',bottle:'53%',clock:'85%'};img.style.maxWidth=widths[i===0?next.left:next.right]||'100%';img.style.margin='auto';
a.cancel();const enter=node.animate([{opacity:0,transform:`translateY(100px) rotate(${angle-sign*23}deg) scale(1.3)`},{opacity:1,transform:`translateY(0) rotate(${angle}deg) scale(1)`}],{duration:1400,easing:'cubic-bezier(.16,1,.3,1)',fill:'both'});running.push(enter);schedule(()=>enter.cancel(),1450);
},610+i*90);
});

hero.querySelector('.category-left span').textContent=next.labels[0];hero.querySelector('.category-right span').textContent=next.labels[1];
schedule(()=>{hero.dataset.motion='hold';switching=false;running=[]},2250);
}
function stop(){clearInterval(timer);timer=null}
function start(){stop();if(!reduced.matches&&visible&&!document.hidden)timer=setInterval(change,6000)}
function ambience(on){hero.querySelectorAll('img,.ticker-track,.campaign-disc,.disc-logo,.offer-word,.campaign-percent,.campaign-heading h1').forEach(el=>el.style.animationPlayState=on?'running':'paused')}
if('IntersectionObserver'in window)new IntersectionObserver(es=>{visible=es[0].isIntersecting;ambience(visible&&!document.hidden);start()},{threshold:.12}).observe(hero);else start();
document.addEventListener('visibilitychange',()=>{ambience(visible&&!document.hidden);start()});
reduced.addEventListener('change',()=>{if(reduced.matches){timeouts.forEach(clearTimeout);running.forEach(a=>a.cancel());switching=false;hero.dataset.motion='hold'}start()});
hero.dataset.motion='hold';hero.dataset.version='6.2';hero.dataset.brand='yandexmarket';
})();
