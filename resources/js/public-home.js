import { createIcons, BookOpen, Globe2, LayoutDashboard, HandHeart, ClipboardPenLine, MessagesSquare, Send, ShieldCheck, Newspaper, UsersRound, BarChart3, Sparkles, Check, CheckCircle2, MoreHorizontal, Archive, Landmark, Building2, HeartHandshake, CalendarDays, Blocks, Smartphone, Headphones, Rocket, Menu, X, MessageCircle, Sunrise, Sprout, Waves, Plus } from 'lucide';

const chapters = [
  ['Amanah','Pengajaran Islam berakar pada amanah, teladan, dan perjumpaan guru dengan murid. Halaqah dan sanad menghidupkan ilmu dari satu generasi ke generasi berikutnya.',['Halaqah','Sanad','Teladan'],'Ringkasan pengantar. Rujukan dapat ditelusuri melalui kajian UNESCO dan sumber akademis yang relevan.'],
  ['Jejaring','Para sahabat meneruskan bacaan dan pengetahuan yang mereka terima. Majelis, halaqah, maktab, dan madrasah kemudian berkembang mengikuti tempat dan zamannya.',['Maktab','Transmisi','Generasi'],'Narasi ringkas tentang transmisi ilmu lintas generasi; baca kajian UNESCO untuk konteks pendidikan Islam.'],
  ['Cakrawala','Pusat-pusat keilmuan mempertemukan pengajaran agama, bahasa, filsafat, kedokteran, matematika, dan ilmu alam dalam tradisi intelektual yang beragam.',['Madrasah','Bahasa','Sains'],'Pengantar hubungan madrasah, sains, dan pedagogi dalam kajian sejarah pendidikan.'],
  ['Nusantara','Jalur maritim mempertemukan pedagang, ulama, dan masyarakat di Asia Tenggara. Perjumpaan itu berlangsung bertahap melalui pelabuhan, keluarga, dan komunitas belajar.',['Maritim','Asia Tenggara','Perjumpaan'],'Ringkasan pengantar tentang jalur perjumpaan Islam di Nusantara.'],
  ['Pesisir','Kawasan pesisir menjadi ruang pertemuan perdagangan, pemerintahan, dan pendidikan Islam. Jejaringnya tumbuh melalui banyak pusat dan komunitas, dengan corak yang tidak selalu sama.',['Pesisir','Jejaring','Komunitas'],'Ringkasan pengantar tentang pertumbuhan pusat-pusat pendidikan Islam.'],
  ['Ragam tradisi','Di berbagai wilayah, lembaga pendidikan Islam merawat ilmu melalui bahasa, metode, ruang belajar, dan kebiasaan yang beragam. Perbedaan corak menjadi bagian dari kekayaan perjalanan pendidikan umat.',['Tradisi','Tarbiah','Kearifan lokal'],'Ringkasan pengantar tentang ragam tradisi pendidikan Islam di Indonesia.'],
  ['Ikhtiar baru','Lembaga Islam masa kini merawat kekhasan pendidikan sambil menata kebutuhan baru. Teknologi menjadi alat bantu agar kabar, kerja pengurus, dan layanan lembaga lebih mudah dijangkau.',['UU 18/2019','Teknologi','Ikhtiar'],'Rujukan pengantar: JDIH BPK, Undang-Undang Nomor 18 Tahun 2019 tentang Pesantren.']
];

document.addEventListener('DOMContentLoaded', () => {
  const fan = document.querySelector('.v4-hero-visual');
  if (fan && !fan.querySelector('.v4-card-fan')) {
    const layer = document.createElement('div'); layer.className = 'v4-card-fan'; layer.setAttribute('aria-hidden', 'true');
    layer.innerHTML = '<div class="v4-fan-card v4-fan-card--one"><img src="/assets/ugc/pesantren-dawn.png" alt=""><b>Profil lembaga</b></div><div class="v4-fan-card v4-fan-card--two"><img src="/assets/ugc/yayasan-worktable.png" alt=""><b>Ruang pengurus</b></div><div class="v4-fan-card v4-fan-card--three"><img src="/assets/ugc/majelis-lantern.png" alt=""><b>Agenda umat</b></div>';
    fan.prepend(layer);
  }
  createIcons({ icons: { BookOpen, Globe2, LayoutDashboard, HandHeart, ClipboardPenLine, MessagesSquare, Send, ShieldCheck, Newspaper, UsersRound, BarChart3, Sparkles, Check, CheckCircle2, MoreHorizontal, Archive, Landmark, Building2, HeartHandshake, CalendarDays, Blocks, Smartphone, Headphones, Rocket, Menu, X, MessageCircle, Sunrise, Sprout, Waves, Plus } });
  const storyTrack = document.querySelector('[data-story-track]'); const storyProgress = document.querySelector('[data-story-progress]');
  if (storyTrack && storyProgress) { const updateStoryProgress = () => { const max = storyTrack.scrollWidth - storyTrack.clientWidth; storyProgress.style.width = (max ? Math.max(12, storyTrack.scrollLeft / max * 100) : 100) + '%'; }; storyTrack.addEventListener('scroll', updateStoryProgress, { passive: true }); updateStoryProgress(); let dragging = false, startX = 0, startScroll = 0; storyTrack.addEventListener('pointerdown', (event) => { dragging = true; startX = event.clientX; startScroll = storyTrack.scrollLeft; storyTrack.setPointerCapture(event.pointerId); storyTrack.classList.add('is-dragging'); }); storyTrack.addEventListener('pointermove', (event) => { if (dragging) storyTrack.scrollLeft = startScroll - (event.clientX - startX) * 1.15; }); storyTrack.addEventListener('pointerup', () => { dragging = false; storyTrack.classList.remove('is-dragging'); }); storyTrack.addEventListener('pointercancel', () => { dragging = false; storyTrack.classList.remove('is-dragging'); }); }
  const journeyChoices = { website: 'Wajah resmi lembaga Anda', pengurus: 'Pekerjaan tim lebih tertata', agenda: 'Kabar hadir saat dibutuhkan' }; const journeyResult = document.querySelector('[data-journey-result]'); document.querySelectorAll('[data-journey-choice]').forEach((button) => button.addEventListener('click', () => { document.querySelectorAll('[data-journey-choice]').forEach((item) => item.classList.toggle('is-active', item === button)); if (journeyResult) journeyResult.textContent = journeyChoices[button.dataset.journeyChoice]; }));
  const journeyChapters = document.querySelectorAll('[data-journey-chapter]'); if (journeyChapters.length && 'IntersectionObserver' in window) { const observer = new IntersectionObserver((entries) => entries.forEach((entry) => entry.target.classList.toggle('is-visible', entry.isIntersecting)), { threshold: .35 }); journeyChapters.forEach((chapter) => observer.observe(chapter)); }
  const v3Copy = { '#hero-title':'Satu ruang kerja untuk lembaga Islam yang ingin tertata.', '#audience-title':'Yang tercecer, mulai punya tempat.', '#manfaat-title':'Mulai kecil. Kerja lebih tertata.', '#simulasi-title':'Bukan hanya website. Ini ruang kerja lembaga.', '#kronik-title':'Teknologi mengikuti adab dan kebutuhan lembaga.' };
  Object.entries(v3Copy).forEach(([selector, text]) => { const node = document.querySelector(selector); if (node) node.textContent = text; });
  const audienceCopy = {
    pesantren: ['UNTUK PESANTREN','Mulai dari wajah lembaga dan pekerjaan yang paling dekat.','Bangun website resmi, bagikan kabar kegiatan, dan tata kerja pengurus tanpa harus menyiapkan sistem besar sejak awal.'],
    yayasan: ['UNTUK YAYASAN','Satu arah untuk banyak unit lembaga.','Susun identitas, akses, dan laporan tiap unit secara bertahap dalam satu pengelolaan yang lebih mudah dipantau.'],
    komunitas: ['UNTUK MAJELIS & KOMUNITAS','Jaga kegiatan tetap dekat dengan jamaah.','Bagikan jadwal, pengumuman, dan dokumentasi kegiatan dari satu ruang yang mudah dibuka melalui HP.'],
    layanan: ['UNTUK LEMBAGA LAYANAN','Program baik perlu kerja yang tertata.','Bangun ruang kerja untuk pembinaan, layanan sosial, ZISWAF, atau pendampingan jamaah sesuai kebutuhan lembaga.']
  };
  document.querySelectorAll('[data-audience]').forEach((button) => button.addEventListener('click', () => {
    const item = audienceCopy[button.dataset.audience]; const result = document.querySelector('[data-audience-result]');
    document.querySelectorAll('.audience-card').forEach((card) => card.classList.toggle('is-active', card === button));
    result.querySelector('.po-kicker').textContent = item[0]; result.querySelector('h3').textContent = item[1]; result.querySelector('p:not(.po-kicker)').textContent = item[2];
  }));
  document.querySelectorAll('[data-sim-tab]').forEach((button) => button.addEventListener('click', () => {
    const key = button.dataset.simTab;
    document.querySelectorAll('[data-sim-tab]').forEach((item) => { item.classList.toggle('is-active', item === button); item.setAttribute('aria-selected', item === button ? 'true' : 'false'); });
    document.querySelectorAll('[data-sim-panel]').forEach((panel) => { panel.hidden = panel.dataset.simPanel !== key; });
  }));
  const image = document.querySelector('[data-chapter-image]');
  document.querySelectorAll('[data-chapter]').forEach((button) => button.addEventListener('click', () => {
    const index = Number(button.dataset.chapter); const item = chapters[index];
    document.querySelectorAll('[data-chapter]').forEach((tab) => { tab.classList.toggle('is-active', tab === button); tab.setAttribute('aria-selected', tab === button ? 'true' : 'false'); });
    document.querySelector('[data-chapter-kicker]').textContent = `TIMELINE · ${String(index + 1).padStart(2, '0')}`;
    document.querySelector('[data-chapter-title]').textContent = item[0];
    document.querySelector('[data-chapter-body]').textContent = item[1];
    document.querySelector('[data-chapter-source]').textContent = item[3];
    document.querySelector('[data-chapter-terms]').innerHTML = item[2].map((term) => `<span>${term}</span>`).join('');
    image.src = `/assets/chronicle/asset-${String(index + 1).padStart(2, '0')}.webp`;
    image.alt = `Ilustrasi artistik generatif untuk bab ${item[0]}`;
  }));
  const chatToggle = document.querySelector('[data-chat-toggle]'); const chatPanel = document.querySelector('#chat-panel'); const chatClose = document.querySelector('[data-chat-close]'); const chatMessages = document.querySelector('[data-chat-messages]'); const chatForm = document.querySelector('[data-chat-form]'); const chatInput = document.querySelector('#chat-input');
  const addChatMessage = (text, kind = 'user') => { const bubble = document.createElement('div'); bubble.className = `chat-bubble chat-bubble--${kind}`; bubble.textContent = text; chatMessages.appendChild(bubble); chatMessages.scrollTop = chatMessages.scrollHeight; };
  const replyFor = (text) => { const value = text.toLowerCase(); if (value.includes('demo')) return 'Baik. Anda bisa melihat contoh Profil Pondok, Kabar & Kegiatan, dan Dasbor Pengurus di bagian “Melihat ke Dalam”.'; if (value.includes('daftar')) return 'InsyaAllah. Pendaftaran dimulai dari data singkat lembaga dan kontak pengurus. Tim akan mendampingi langkah berikutnya.'; if (value.includes('jadwal') || value.includes('janji')) return 'Saat ini tersedia 3 jadwal pendampingan minggu ini. Pada tahap berikutnya, pilihan tanggal dan jam akan terhubung ke booking system.'; return 'Terima kasih. Kebutuhan Anda sudah tercatat sebagai simulasi frontend. Pada tahap berikutnya, AI akan meneruskan percakapan ke tim yang tepat.'; };
  const submitChat = (text) => { if (!text.trim()) return; addChatMessage(text.trim()); chatInput.value = ''; window.setTimeout(() => addChatMessage(replyFor(text), 'bot'), 420); };
  const setChat = (open) => { chatPanel.hidden = !open; chatToggle.setAttribute('aria-expanded', String(open)); chatToggle.classList.toggle('is-open', open); if (open) window.setTimeout(() => chatInput.focus(), 120); };
  chatToggle?.addEventListener('click', () => setChat(chatPanel.hidden)); chatClose?.addEventListener('click', () => setChat(false)); chatForm?.addEventListener('submit', (event) => { event.preventDefault(); submitChat(chatInput.value); }); document.querySelectorAll('[data-chat-quick]').forEach((button) => button.addEventListener('click', () => submitChat(button.dataset.chatQuick)));
});
