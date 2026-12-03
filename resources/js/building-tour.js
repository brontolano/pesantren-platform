const tour = document.querySelector('[data-building-tour]');

if (tour) initializeTour(tour);

function initializeTour(tour) {
    const canvas = tour.querySelector('[data-building-canvas]');
    const context = canvas.getContext('2d');
    if (!context) return;

    const stage = tour.querySelector('.building-stage');
    const intro = document.querySelector('.building-hero');
    const controls = tour.querySelector('[data-building-controls]');
    const help = tour.querySelector('#building-controls-help');
    const cards = [...tour.querySelectorAll('[data-building-floor]')];
    const floorLinks = [...tour.querySelectorAll('[data-floor-link]')];
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const compact = matchMedia('(max-width: 820px)');
    const rooms = cards.map(card => [card.dataset.name, '', '', '', card.dataset.accent]);
    const exterior = { x: 0, y: 31, z: 0, angle: -Math.PI / 4, pitch: Math.atan(1 / Math.sqrt(2)), frame: 1 };
    const floorY = index => -300 + index * 92;
    const mix = (a, b, amount) => a + (b - a) * amount;
    const smooth = value => {
        const t = Math.max(0, Math.min(1, value));
        return t * t * (3 - 2 * t);
    };
    const roomShots = rooms.map((_, index) => ({
        x: 0, y: floorY(index) + 43, z: 24, angle: index % 2 ? .24 : -.24, pitch: .14, frame: 1.74,
    }));
    let camera = exterior;
    let overview = true;
    let paused = false;
    let onScreen = false;
    let pendingFrame = 0;
    let focusX = 0;
    let currentX = 0;

    const models=[];
    let active = -1;
    let yaw = 0;
    let lift = -270;
    let hitZones = [];
    let drag;
    function box(x,y,z,w,h,d,color,floor=-1){
     models.push({x,y,z,w,h,d,color,floor});
    }
    box(0,-318,10,605,25,332,'#31566b');
    box(0,-303,105,615,5,145,'#426d76');
    for(let i=0;i<7;i++){
     const y=floorY(i), tone=rooms[i][4];
     box(0,y,0,474,10,211,'#cadae0');
     box(0,y+4,106,471,3,5,tone,i);
     box(0,y+47,-98,451,85,7,i===6?'#123854':'#203d52');
     for(const x of [-227,227]) for(const z of [-92,98]) box(x,y+47,z,6,85,6,'#678c9d');
     box(-40,y+56,-92,i===6?239:112,47,5,'#091d36');
     for(let j=0;j<6;j++){
      const h=7+4*j;
      box(-84+j*17,y+38+h/2,-88,9,h,3,tone);
     }
     if(i===5){
      for(const x of [-129,60]){
       for(const dy of [22,57]){
        box(x,y+dy,22,91,7,51,'#ab7957');
        box(x,y+dy+6,22,87,6,48,'#efe4d6');
        box(x+15,y+dy+10,22,52,3,48,tone);
       }
       for(const dx of [-43,43]) box(x+dx,y+40,1,5,66,5,'#ab7957');
      }
     }else{
      for(const x of i===0?[-10]:[-140,-35,70]){
       const w=i===0?157:76;
       box(x,y+30,27,w,8,50,'#c18b63');
       for(const dx of [-w/2+5,w/2-5]) box(x+dx,y+17,27,6,20,40,'#536979');
       box(x,y+43,16,29,16,5,'#0f2745');
       box(x,y+43,19,24,11,2,tone);
       box(x,y+18,62,23,5,22,tone);
       box(x,y+27,70,23,18,5,'#4c687e');
      }
     }
     if(i===1||i===3){
      box(165,y+36,-71,69,60,30,'#a57653');
      for(let j=0;j<7;j++) for(const dy of [22,46]) box(140+j*8,y+dy,-53,5,15,5,j%2?tone:'#e3e2c4');
     }
     box(0,y+86,31,165,3,9,'#ffe3b1');
     box(0,y+7,2,449,3,193,i===6?'#52798c':'#ae8c6a');
     box(0,y+84,101,443,2,4,'#ffd89a');
     for(const x of [-208,216]){
      box(x,y+12,63,16,12,16,'#e0d6c1');
      box(x-4,y+24,63,10,13,10,'#5b9c74');
      box(x+4,y+29,61,10,17,11,'#478762');
     }
     if(i===0){
      box(-8,y+23,44,151,24,17,'#956440');
      for(let j=0;j<17;j++)box(-81+j*9,y+23,54,3,23,2,'#d49c67');
      box(-8,y+14,56,151,2,2,'#ffdc93');
     }
     if(i===6){
      for(const x of [-183,108]){
       box(x,y+58,-88,39,39,5,'#0b223d');
       for(let j=0;j<3;j++)box(x,y+48+j*9,-85,27-j*4,2,2,'#56d1df');
      }
     }

    }
    box(0,344,0,487,13,220,'#dce9ee');
    box(0,346,112,474,3,4,'#ffda9c');
    box(0,-224,115,490,8,26,'#dce8ef');
    box(0,-228,128,480,2,5,'#ffd99d');
    box(-257,16,58,45,638,4,'#224b61');
    for(let i=0;i<7;i++){
     const y=floorY(i);
     box(-257,y+6,84,46,5,47,'#bddeea');
     box(220,y+30,-10,4,42,148,'#406776');
     for(let j=0;j<6&&i<6;j++){
      box(-191,y+12+j*12,39-j*14,37,5,19,'#c6a381');
      box(-212,y+23+j*12,39-j*14,3,22,3,'#638898');
     }
    }
    for(let i=0;i<4;i++){
     box(-55+i*37,-303,141,20,1,78,'#567d84');
    }
    for(const side of [-1,1]){
     box(side*265,-292,121,39,19,71,'#335a58');
     for(let j=0;j<4;j++)box(side*265,-279,97+j*15,32,13+j%2*5,16,j%2?'#72a37a':'#5b926c');
    }

    box(0,368,54,291,35,30,'#153b55');
    for(const x of [-279,-236])for(const z of [61,106])box(x,20,z,4,642,4,'#59bfcb');
    for(const x of [-187,180]){
     box(x,-280,152,43,36,40,'#206367');
     for(let j=0;j<5;j++)box(x-17+j*8,-251+j%2*8,151+j%2*4,12,24+j%2*8,12,j%2?'#65ab78':'#408d69');
    }
    const faces=[
     [[0,3,2,1],0.76],[[4,5,6,7],1],[[0,4,7,3],.74],[[1,2,6,5],.81],[[3,7,6,2],1.13],[[0,1,5,4],.66]
    ];
    function shade(hex,k){
     const n=parseInt(hex.slice(1),16), channel=v=>Math.min(255,Math.round(v*k));
     return 'rgb('+[channel(n>>16),channel(n>>8&255),channel(n&255)].join(',')+')';
    }
    function draw(canvas) {
     const ctx = context;
     const {width,height}=canvas.getBoundingClientRect(), dpr=Math.min(devicePixelRatio||1,2);
     const px=Math.round(width*dpr), py=Math.round(height*dpr);
     if(!px||!py||!ctx)return;
     if(canvas.width!==px||canvas.height!==py){canvas.width=px;canvas.height=py}
     ctx.setTransform(dpr,0,0,dpr,0,0);ctx.clearRect(0,0,width,height);
     const shot = camera;
     const heading = shot.angle + yaw;
     const sin=Math.sin(heading),cos=Math.cos(heading),rise=Math.sin(shot.pitch),level=Math.cos(shot.pitch);
     const distance=940/shot.frame;
     const narrow = compact.matches && (height > 560 || height > width);
     const sceneWidth = width * (narrow ? .96 : .70);
     const sceneHeight = height * (narrow ? .66 : .86);
     const originX = width * (narrow ? .5 : .36);
     const originY = height * (narrow ? .36 : .52);
     const focal = Math.min(sceneWidth / 760, sceneHeight / 845) * 940 * (overview ? .97 : 1.12);
     function project(x,y,z){
      const dx=x-shot.x,dy=y-shot.y,dz=z-shot.z;
      const side=dx*cos-dz*sin, forward=dx*sin+dz*cos;
      const up=dy*level-forward*rise, depth=forward*level+dy*rise;
      const perspective=overview?0:smooth((shot.frame-1)*2);
      const lens=focal/Math.max(45,distance-depth*perspective);
      return [originX + side * lens, originY - up * lens, depth, lens];
     }
     const polygons=[];
     const cabin={x:-257.5,y:lift,z:84,w:46,h:48,d:49,color:'#24b8ac'};
     const cabinDetails=[
      {x:-257.5,y:lift+4,z:110,w:33,h:32,d:3,color:'#205b78'},
      {x:-257.5,y:lift+20,z:111,w:36,h:3,d:2,color:'#ffe2a8'},
      {x:-257.5,y:lift-19,z:111,w:36,h:3,d:2,color:'#ffe2a8'}
     ];
     for (const o of [...models, cabin, ...cabinDetails, ...occupants()]) {
      const {x,y,z,w,h,d,color,floor}=o;
      const points=[[-1,-1,-1],[1,-1,-1],[1,1,-1],[-1,1,-1],[-1,-1,1],[1,-1,1],[1,1,1],[-1,1,1]]
        .map(([a,b,c])=>project(x+a*w/2,y+b*h/2,z+c*d/2));
      for(const [ids,light] of faces){
       const pointsOnFace=ids.map(id=>points[id]);
       const [a,b,c]=pointsOnFace;
       const winding=(b[0]-a[0])*(c[1]-a[1])-(b[1]-a[1])*(c[0]-a[0]);
       if(winding>=0)continue;
       const roomLight=mix(1,.61+ .44*Math.exp(-Math.pow((y-shot.y)/170,2)),smooth((shot.frame-1)*1.7));
       polygons.push({points:pointsOnFace,depth:pointsOnFace.reduce((sum,p)=>sum+p[2],0)/4,color:shade(color,light*roomLight*(floor===active?1.24:1))});
      }
     }
     polygons.sort((a,b)=>a.depth-b.depth);
     for(const {points,color} of polygons){
      ctx.beginPath();points.forEach(([x,y],i)=>i?ctx.lineTo(x,y):ctx.moveTo(x,y));
      ctx.closePath();ctx.fillStyle=color;ctx.fill();ctx.strokeStyle=color;ctx.lineWidth=.45;ctx.stroke();
     }
     function label(x,y,z,text,color,selected,large){
      const [a,b,,scale]=project(x,y,z);
      ctx.font='700 '+Math.max(large?12:9,(large?23:16)*scale)+'px system-ui';
      const w=ctx.measureText(text).width+(large?22:17), h=Math.max(18,(large?33:25)*scale);
      ctx.beginPath();ctx.roundRect(a-w/2,b-h/2,w,h,Math.min(7,h/3));ctx.fillStyle=selected?color:'#102a40';ctx.fill();
      ctx.strokeStyle=color;ctx.lineWidth=selected?1.5:1;ctx.stroke();
      ctx.textAlign='center';ctx.textBaseline='middle';ctx.fillStyle=selected?'#0a202c':'#f0faff';ctx.fillText(text,a,b+.25);
      return [a-w/2,b-h/2,w,h];
     }
     label(0,369,73,'pesantren.online','#77e5d2',false,true);
     const zones=rooms.map(([name,,,,tone],i)=>label(146,floorY(i)+27,109,name,tone,i===active,false));
     hitZones = zones;
    }

    const roles = ['#ebba83', '#5bbdbe', '#93b7e8', '#ae98cf', '#79c2a0', '#bb9be7', '#4fbfd4'];

    function occupants() {
        const index = Math.max(0, active);
        const y = floorY(index);
        const phase = paused || reduced.matches ? 0 : performance.now() / 460;
        const positions = index === 0 ? [-54, 48] : [-146, -35, 70];
        return positions.flatMap((x, slot) => {
            const z = index === 5 ? 58 : 49;
            const step = Math.sin(phase + slot * 1.7);
            const skin = ['#cf9e79', '#e5b491', '#ae795b'][slot];
            const color = roles[index];
            return [
                { x, y: y + 25, z, w: 15, h: 21, d: 10, color },
                { x, y: y + 42 + step, z, w: 10, h: 11, d: 9, color: skin },
                { x, y: y + 48 + step, z, w: 11, h: 4, d: 10, color: '#25415b' },
                { x: x - 8, y: y + 28 + step * 2, z: z - 4, w: 5, h: 6, d: 14, color },
                { x: x + 8, y: y + 27 - step * 2, z: z - 4, w: 5, h: 6, d: 14, color },
            ];
        });
    }

    function selectFloor(index) {
        if (index === active) return;
        active = index;
        currentX = 0;
        focusX = 0;
        floorLinks.forEach((link, i) => {
            if (i === index) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        });
    }

    function interpolate(from, to, t) {
        return Object.fromEntries(Object.keys(from).map(key => [key, mix(from[key], to[key], t)]));
    }

    function guideLine() {
        return innerHeight * .46;
    }

    function chapterAnchor(height) {
        return Math.min(height * .46, guideLine());
    }

    function updateScene() {
        const guide = guideLine();
        const stops = cards.map(card => {
            const box = card.getBoundingClientRect();
            return box.top + chapterAnchor(box.height);
        });
        let index = 0;
        while (index < stops.length - 1 && guide >= stops[index + 1]) index++;
        const next = Math.min(index + 1, stops.length - 1);
        const t = next === index ? 0 : smooth(((guide - stops[index]) / (stops[next] - stops[index]) - .15) / .70);
        const first = smooth((guide - stops[0] + 140) / 140);
        const selected = t > .5 ? next : index;
        selectFloor(stops[0] - guide > 110 || overview ? -1 : selected);

        if (overview) {
            camera = { ...exterior };
            lift = floorY(0) + 30;
        } else {
            camera = reduced.matches ? { ...roomShots[selected] }
                : stops[0] > guide ? interpolate(exterior, roomShots[0], first)
                    : interpolate(roomShots[index], roomShots[next], t);
            const crossing = reduced.matches ? 0 : Math.sin(Math.PI * t);
            camera.frame -= crossing * .34;
            camera.x -= crossing * 90;
            camera.angle -= crossing * .22;
            currentX = reduced.matches ? focusX : mix(currentX, focusX, .3);
            camera.x += currentX;
            lift = mix(floorY(index), floorY(next), t) + 30;
        }
        draw(canvas);
        if (Math.abs(currentX - focusX) > .5 && !overview) queueScene();
    }

    function queueScene() {
        if (pendingFrame) return;
        pendingFrame = requestAnimationFrame(() => {
            pendingFrame = 0;
            updateScene();
        });
    }

    function goToFloor(index) {
        const card = cards[index];
        if (!card) return;
        overview = false;
        yaw = 0;
        focusX = 0;
        const box = card.getBoundingClientRect();
        const target = scrollY + box.top + chapterAnchor(box.height) - guideLine() + 1;
        scrollTo({ top: target, behavior: reduced.matches ? 'instant' : 'smooth' });
        queueScene();
    }

    function rotate(amount) {
        yaw = Math.max(-.9, Math.min(.9, yaw + amount));
        queueScene();
    }

    floorLinks.forEach((link, index) => link.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        history.replaceState(history.state, '', link.hash);
        goToFloor(index);
    }));
    cards.forEach((card, index) => card.querySelectorAll('[data-building-room]').forEach(room => {
        room.addEventListener('toggle', () => {
            if (!room.open) return;
            overview = false;
            selectFloor(index);
            focusX = Number(room.dataset.buildingRoom);
            queueScene();
        });
    }));
    controls.querySelector('[data-build-action="left"]').addEventListener('click', () => rotate(-.17));
    controls.querySelector('[data-build-action="right"]').addEventListener('click', () => rotate(.17));
    controls.querySelector('[data-build-action="reset"]').addEventListener('click', () => {
        overview = true;
        yaw = 0;
        queueScene();
    });
    const pauseButton = controls.querySelector('[data-build-action="pause"]');
    pauseButton.hidden = reduced.matches;
    pauseButton.addEventListener('click', () => {
        paused = !paused;
        pauseButton.setAttribute('aria-pressed', String(paused));
        pauseButton.textContent = paused ? 'Lanjutkan animasi' : 'Jeda animasi';
        queueScene();
    });
    reduced.addEventListener('change', () => {
        pauseButton.hidden = reduced.matches;
        queueScene();
    });

    canvas.addEventListener('keydown', event => {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        rotate(event.key === 'ArrowLeft' ? -.12 : .12);
    });
    canvas.addEventListener('pointerdown', event => {
        if (!event.isPrimary || event.button !== 0) return;
        drag = { id: event.pointerId, x: event.clientX, yaw, moved: false };
        canvas.setPointerCapture(event.pointerId);
    });
    canvas.addEventListener('pointermove', event => {
        if (drag?.id !== event.pointerId || Math.abs(event.clientX - drag.x) <= 5) return;
        drag.moved = true;
        canvas.classList.add('drag');
        yaw = Math.max(-.9, Math.min(.9, drag.yaw + (event.clientX - drag.x) * .007));
        queueScene();
    });
    canvas.addEventListener('pointerup', event => {
        if (drag?.id !== event.pointerId) return;
        if (!drag.moved) {
            const rect = canvas.getBoundingClientRect();
            const x = event.clientX - rect.left;
            const y = event.clientY - rect.top;
            const index = hitZones.findIndex(([left, top, width, height]) =>
                x >= left && x <= left + width && y >= top && y <= top + height);
            goToFloor(index);
        }
        drag = undefined;
        canvas.classList.remove('drag');
    });
    canvas.addEventListener('pointercancel', () => {
        drag = undefined;
        canvas.classList.remove('drag');
    });

    tour.dataset.ready = '';
    canvas.hidden = false;
    try {
        updateScene();
    } catch (error) {
        canvas.hidden = true;
        delete tour.dataset.ready;
        console.warn('Tampilan interaktif gedung gagal dimuat.', error);
        return;
    }
    controls.hidden = false;
    help.textContent = 'Gulir untuk berpindah lantai. Geser gedung atau gunakan tombol panah untuk memutar.';
    window.addEventListener('scroll', () => {
        overview = false;
        if (!reduced.matches && scrollY < innerHeight) {
            const progress = scrollY / innerHeight;
            intro.style.setProperty('--building-intro-rise', `${progress * 42}px`);
            intro.style.setProperty('--building-intro-scale', String(1 + progress * .08));
        }
        if (onScreen) queueScene();
    }, { passive: true });
    window.addEventListener('resize', queueScene);
    const observer = new IntersectionObserver(([entry]) => {
        onScreen = entry.isIntersecting;
        if (onScreen) queueScene();
    });
    observer.observe(stage);
    window.setInterval(() => {
        if (onScreen && active >= 0 && !paused && !reduced.matches && !document.hidden) queueScene();
    }, 85);
    const deepLink = floorLinks.findIndex(link => link.hash === location.hash);
    if (deepLink >= 0) goToFloor(deepLink);
}
