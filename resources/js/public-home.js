import { gsap } from 'gsap';
import '../css/chronicle.css';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { createIcons, BookOpen, RotateCcw, LayoutDashboard, LockKeyhole, Globe, Users, ShieldCheck, MessagesSquare, PenLine, X, ArrowUpRight } from 'lucide';
import '@fontsource/cormorant-garamond/latin-500.css';
import '@fontsource/cormorant-garamond/latin-500-italic.css';
import '@fontsource/plus-jakarta-sans/latin-400.css';
import '@fontsource/plus-jakarta-sans/latin-600.css';

const all = (s) => [...document.querySelectorAll(s)];
createIcons({ icons: { BookOpen, RotateCcw, LayoutDashboard, LockKeyhole, Globe, Users, ShieldCheck, MessagesSquare, PenLine, X, ArrowUpRight } });
gsap.registerPlugin(ScrollTrigger);
all('[data-card]').forEach(card => {
  const front = card.querySelector('.chronicle-card__front'), back = card.querySelector('.chronicle-card__back');
  const flip = card.querySelector('.card-flip'), close = card.querySelector('.card-return');
  const face = open => { card.classList.toggle('is-flipped', open); front.inert = open; back.inert = !open; flip.setAttribute('aria-expanded', String(open)); (open ? close : flip).focus({ preventScroll: true }); };
  flip.addEventListener('click', () => face(true)); close.addEventListener('click', () => face(false));
  card.addEventListener('keydown', e => { if (e.key === 'Escape' && card.classList.contains('is-flipped')) face(false); });
});
const observer = new IntersectionObserver(entries => {
  const active = entries.filter(e => e.isIntersecting).sort((a,b) => b.intersectionRatio-a.intersectionRatio)[0];
  if (active) all('.sanad-rail a').forEach(a => { if (a.hash === `#${active.target.id}`) a.setAttribute('aria-current', 'step'); else a.removeAttribute('aria-current'); });
}, { rootMargin: '-20% 0px -35% 0px', threshold: [0,.2,.5] });
all('.po-chapter, #ruang-digital').forEach(s => observer.observe(s));
const nav = document.querySelector('.po-nav');
const onScroll = () => nav.classList.toggle('is-scrolled', scrollY > 40);
addEventListener('scroll', onScroll, { passive: true }); onScroll();
gsap.matchMedia().add({ reduce: '(prefers-reduced-motion: reduce)', desktop: '(min-width: 1000px)', fine: '(hover: hover) and (pointer: fine)' }, ({ conditions }) => {
  if (conditions.reduce) { gsap.set('.po-reveal, .chronicle-card', { clearProps: 'transform,opacity' }); return; }
  all('.po-reveal').forEach(el => gsap.from(el, { y: 24, duration: .75, scrollTrigger: { trigger: el, start: 'top 92%', once: true } }));
  if (conditions.desktop) {
    gsap.to('.po-hero__art', { yPercent: 9, ease: 'none', scrollTrigger: { trigger: '.po-hero', start: 'top top', end: 'bottom top', scrub: true } });
    all('[data-card]').forEach(card => gsap.fromTo(card, { y: 40, rotation: -2 }, { y: -20, rotation: 2, ease: 'none', scrollTrigger: { trigger: card.closest('.po-chapter'), start: 'top bottom', end: 'bottom top', scrub: .7 } }));
  }
  const clean = [];
  if (conditions.fine) all('[data-card], [data-tilt]').forEach(card => {
    let frame;
    const move = e => { cancelAnimationFrame(frame); frame = requestAnimationFrame(() => { const r = card.getBoundingClientRect(); const x = Math.max(0, Math.min(1,(e.clientX-r.left)/r.width)), y = Math.max(0, Math.min(1,(e.clientY-r.top)/r.height)); card.style.setProperty('--tilt-x', `${(.5-y)*12}deg`); card.style.setProperty('--tilt-y', `${(x-.5)*12}deg`); card.style.setProperty('--glare-x', `${x*100}%`); card.style.setProperty('--glare-y', `${y*100}%`); card.classList.add('is-tilting'); }); };
    const reset = () => { cancelAnimationFrame(frame); card.style.setProperty('--tilt-x','0deg'); card.style.setProperty('--tilt-y','0deg'); card.classList.remove('is-tilting'); };
    card.addEventListener('pointermove',move); card.addEventListener('pointerleave',reset);
    clean.push(() => { reset(); card.removeEventListener('pointermove',move); card.removeEventListener('pointerleave',reset); });
  });
  return () => clean.forEach(fn => fn());
});
document.fonts.ready.then(() => ScrollTrigger.refresh());
all('img').forEach(img => { if (!img.complete) img.addEventListener('load', () => ScrollTrigger.refresh(), { once:true }); });
const tabs = all('[data-feature]');
let manualFeatureUntil = 0;
const select = (i, focus=false) => tabs.forEach((tab,n) => { tab.setAttribute('aria-selected',String(n===i)); tab.tabIndex=n===i?0:-1; document.getElementById(`feature-${n}`).hidden=n!==i; if(focus && n===i)tab.focus(); });
tabs.forEach((tab,i) => {
  tab.addEventListener('click',() => { manualFeatureUntil = Date.now() + 3000; select(i); });
  tab.addEventListener('keydown',e => { let n; if(['ArrowRight','ArrowDown'].includes(e.key))n=(i+1)%3; if(['ArrowLeft','ArrowUp'].includes(e.key))n=(i+2)%3; if(e.key==='Home')n=0; if(e.key==='End')n=2; if(n!==undefined){e.preventDefault();select(n,true);} });
});
const featureObserver = new IntersectionObserver(entries => { if(Date.now() < manualFeatureUntil || !matchMedia('(min-width: 1000px)').matches)return; const entry=entries.find(e=>e.isIntersecting); if(entry)select(Number(entry.target.dataset.feature)); },{rootMargin:'-35% 0px -45% 0px'});
tabs.forEach(t=>featureObserver.observe(t));
const dialog=document.querySelector('.story-dialog'), opener=document.querySelector('[data-story-open]');
opener.addEventListener('click',()=>dialog.showModal());
dialog.querySelector('.story-close').addEventListener('click',()=>dialog.close());
dialog.addEventListener('close',()=>opener.focus());
const form=document.getElementById('story-form'), status=document.getElementById('story-status'), mail=document.getElementById('story-mail');
form.addEventListener('input',()=>{const d=new FormData(form);document.getElementById('preview-quote').textContent=d.get('story')||'Tuliskan ikhtiar kecil yang sedang tumbuh di lembaga Anda.';document.getElementById('preview-institution').textContent=d.get('institution')||'Nama lembaga Anda';document.getElementById('preview-city').textContent=d.get('city')||'Kabupaten / kota';status.textContent='';mail.hidden=true;mail.removeAttribute('href');});
form.addEventListener('submit',e=>{e.preventDefault();const d=new FormData(form);const body=`Nama lembaga: ${d.get('institution')}\nKabupaten/kota: ${d.get('city')}\nFokus: ${d.get('focus')}\n\n${d.get('story')}\n\nKontak: ${d.get('contact')||'Tidak disertakan'}\nBersedia membahas izin publikasi terpisah: ${d.has('consent')?'Ya':'Tidak'}`;mail.href=`mailto:admin@pesantren.online?subject=${encodeURIComponent('Kisah pengelola Pesantren.online')}&body=${encodeURIComponent(body)}`;mail.hidden=false;status.textContent='Draf siap. Buka aplikasi email di bawah, lalu tekan Kirim di sana. Cerita belum terkirim dari halaman ini.';});
const refs=all('.po-sources li');
all('[data-reference]').forEach(b=>b.addEventListener('click',()=>{all('[data-reference]').forEach(x=>x.setAttribute('aria-pressed',String(x===b)));refs.forEach((li,i)=>{li.hidden=b.dataset.reference!=='all'&&b.dataset.reference!==(i<2?'awal':i<6?'nusantara':'kini');});}));
all('.po-faq details').forEach(d=>{const s=d.querySelector('summary');s.setAttribute('aria-expanded',String(d.open));d.addEventListener('toggle',()=>s.setAttribute('aria-expanded',String(d.open)));});
all('.po-mobile-nav nav a').forEach(a=>a.addEventListener('click',()=>a.closest('details').removeAttribute('open')));
