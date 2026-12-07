import "../css/public-home.css";

const frameAnimation = document.querySelector("[data-frame-pattern]");
const frameReduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
if (frameAnimation && !frameReduceMotion) {
    const pattern = frameAnimation.dataset.framePattern;
    const frameCount = Number(frameAnimation.dataset.frameCount || 0);
    const nextFrame = frameAnimation.parentElement?.querySelector(".full-map-frame-next");
    let frame = 0;
    const advance = () => {
        if (!nextFrame || frameCount < 2) {
            frame = (frame + 1) % frameCount;
            frameAnimation.src = pattern.replace("%04d", String(frame * 100).padStart(4, "0"));
            return;
        }

        const next = (frame + 1) % frameCount;
        let revealed = false;
        const revealNextFrame = () => {
            if (revealed) return;
            revealed = true;
            frameAnimation.style.opacity = "0";
            nextFrame.style.opacity = "1";
            window.setTimeout(() => {
                frameAnimation.src = nextFrame.src;
                frameAnimation.style.opacity = "1";
                nextFrame.style.opacity = "0";
                frame = next;
            }, 540);
        };
        nextFrame.onload = revealNextFrame;
        nextFrame.src = pattern.replace("%04d", String(next * 100).padStart(4, "0"));
        if (nextFrame.complete) revealNextFrame();
    };
    window.setInterval(advance, 5200);
}

const loader = document.querySelector(".site-loader");
if (loader) {
    const images = JSON.parse(loader.dataset.preloadImages || "[]");
    const preload = (src) => new Promise((resolve) => {
        const image = new Image();
        image.onload = resolve;
        image.onerror = resolve;
        image.src = src;
    });
    const hideLoader = () => loader.classList.add("is-ready");
    const ready = document.readyState === "loading"
        ? new Promise((resolve) => document.addEventListener("DOMContentLoaded", resolve, { once: true }))
        : Promise.resolve();
    Promise.race([
        Promise.all([ready, ...images.map(preload)]),
        new Promise((resolve) => window.setTimeout(resolve, 1500)),
    ]).then(hideLoader);
}

const hero = document.querySelector("[data-hero]");
const reduceMotion = window.matchMedia(
    "(prefers-reduced-motion: reduce)",
).matches;

if (hero && !reduceMotion) {
    const visual = hero.querySelector("[data-hero-visual]");
    hero.addEventListener("pointermove", (event) => {
        const rect = hero.getBoundingClientRect();
        hero.style.setProperty("--spot-x", `${event.clientX - rect.left}px`);
        hero.style.setProperty("--spot-y", `${event.clientY - rect.top}px`);
        if (!visual || event.pointerType === "touch") return;
        const x = (event.clientX - rect.left) / rect.width - 0.5;
        const y = (event.clientY - rect.top) / rect.height - 0.5;
        visual.querySelectorAll("[data-parallax]").forEach((layer) => {
            layer.style.transform = `translate3d(${x * Number(layer.dataset.parallax)}px, ${y * Number(layer.dataset.parallax)}px, 0)`;
        });
    });
    hero.addEventListener("pointerleave", () => {
        visual?.querySelectorAll("[data-parallax]").forEach((layer) => {
            layer.style.transform = "";
        });
    });
}

const tourStage = document.querySelector("[data-tour-stage]");
const tourScenes = [...document.querySelectorAll("[data-tour-scene]")];
const tourScroller = document.querySelector("[data-tour-scenes]");
if (tourStage && tourScenes.length) {
    const image = tourStage.querySelector("[data-tour-image]");
    const title = tourStage.querySelector("[data-tour-title]");
    const description = tourStage.querySelector("[data-tour-description]");
    const link = tourStage.querySelector("[data-tour-link]");
    const index = tourStage.querySelector("[data-tour-index]");
    const tourReduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    let activationToken = 0;
    const warmImage = (src) => {
        if (!src) return;
        const next = new Image();
        next.decoding = "async";
        next.src = src;
    };
    const activate = (scene) => {
        const token = ++activationToken;
        tourScenes.forEach((item) => item.classList.toggle("is-active", item === scene));
        if (image && image.src !== scene.dataset.image) {
            image.classList.add("is-switching");
            window.setTimeout(() => {
                if (token !== activationToken) return;
                image.src = scene.dataset.image;
                image.onload = () => {
                    if (token === activationToken) image.classList.remove("is-switching");
                };
                image.onerror = () => image.classList.remove("is-switching");
            }, tourReduceMotion ? 0 : 120);
        }
        if (title) title.textContent = scene.dataset.label;
        if (description) description.textContent = scene.dataset.title;
        if (link) link.href = scene.dataset.url;
        if (index) index.textContent = String(tourScenes.indexOf(scene) + 1).padStart(2, "0");
        const nextScene = tourScenes[tourScenes.indexOf(scene) + 1];
        if (nextScene) {
            const warm = () => warmImage(nextScene.dataset.image);
            if ("requestIdleCallback" in window) window.requestIdleCallback(warm, { timeout: 600 });
            else window.setTimeout(warm, 180);
        }
    };
    const observer = new IntersectionObserver((entries) => {
        const visible = entries.filter((entry) => entry.isIntersecting).sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];
        if (visible) activate(visible.target);
    }, { root: tourScroller, rootMargin: "-35% 0px -45%", threshold: [0.15, 0.4, 0.7] });
    tourScenes.forEach((scene) => observer.observe(scene));
    activate(tourScenes[0]);
    tourScenes.forEach((scene) => {
        scene.addEventListener("mouseenter", () => warmImage(scene.dataset.image), { passive: true });
        scene.addEventListener("focusin", () => warmImage(scene.dataset.image), { passive: true });
    });
}

const process = document.querySelector("[data-process]");
const processLine = process?.querySelector(".process-line span");
if (process && processLine && !reduceMotion) {
    const updateProcess = () => {
        const rect = process.getBoundingClientRect();
        const progress = Math.min(
            1,
            Math.max(0, (window.innerHeight * 0.72 - rect.top) / rect.height),
        );
        if (window.innerWidth <= 520)
            processLine.style.height = `${progress * 100}%`;
        else processLine.style.width = `${progress * 100}%`;
    };
    window.addEventListener("scroll", updateProcess, { passive: true });
    window.addEventListener("resize", updateProcess);
    updateProcess();
}

document.querySelectorAll("[data-tilt]").forEach((card) => {
    card.addEventListener("pointermove", (event) => {
        if (reduceMotion || event.pointerType === "touch") return;
        const rect = card.getBoundingClientRect();
        card.style.setProperty("--mouse-x", `${event.clientX - rect.left}px`);
        card.style.setProperty("--mouse-y", `${event.clientY - rect.top}px`);
    });
});

const buildingMap = document.querySelector("[data-building-map]");
if (buildingMap) {
    const levels = buildingMap.querySelectorAll("[data-floor]");
    const image = buildingMap.querySelector(".full-map-art");
    const shell = buildingMap.closest(".full-building-map");
    const viewport = buildingMap;
    const stage = buildingMap.querySelector("[data-map-stage]");
    const zoomLabel = buildingMap.querySelector("[data-map-zoom-label]");
    const progress = shell?.querySelector(".map-loader-progress i");
    let zoom = 1;
    let panX = 0;
    let panY = 0;
    let dragStart;
    const renderMap = () => {
        stage.style.transform = `translate(calc(-50% + ${panX}px), calc(-50% + ${panY}px)) scale(${zoom})`;
        if (zoomLabel) {
            zoomLabel.value = `${Math.round(zoom * 100)}%`;
            zoomLabel.textContent = `${Math.round(zoom * 100)}%`;
        }
    };
    const resetView = () => {
        zoom = 1;
        panX = 0;
        panY = 0;
        renderMap();
    };
    const selectLevel = (level) => {
        levels.forEach((item) =>
            item.classList.toggle("is-active", item === level),
        );
        const target = level.querySelector("circle, rect, path") || level;
        const box = target.getBoundingClientRect();
        const view = viewport.getBoundingClientRect();
        panX = view.left + view.width / 2 - (box.left + box.width / 2);
        panY = view.top + view.height / 2 - (box.top + box.height / 2);
        zoom = Math.max(
            1.15,
            Math.min(2.1, 240 / Math.max(box.width, box.height)),
        );
        renderMap();
    };
    levels.forEach((level) => {
        level.tabIndex = 0;
        level.setAttribute("role", "button");
        level.addEventListener("click", (event) => {
            event.preventDefault();
            selectLevel(level);
        });
        level.addEventListener("keydown", (event) => {
            if (event.key === "Enter" || event.key === " ") {
                event.preventDefault();
                selectLevel(level);
            }
        });
    });
    buildingMap
        .querySelector("[data-map-reset-view]")
        ?.addEventListener("click", resetView);
    buildingMap
        .querySelector('[data-map-zoom="in"]')
        ?.addEventListener("click", () => {
            zoom = Math.min(2.4, zoom + 0.2);
            renderMap();
        });
    buildingMap
        .querySelector('[data-map-zoom="out"]')
        ?.addEventListener("click", () => {
            zoom = Math.max(0.7, zoom - 0.2);
            renderMap();
        });
    buildingMap.querySelectorAll("area[data-map-area]").forEach((area) =>
        area.addEventListener("click", (event) => {
            event.preventDefault();
            const level = [...levels].find(
                (item) => item.dataset.floor === area.dataset.mapArea,
            );
            if (level) selectLevel(level);
        }),
    );
    viewport.addEventListener("pointerdown", (event) => {
        if (event.target.closest("button, a, area")) return;
        dragStart = { x: event.clientX - panX, y: event.clientY - panY };
        viewport.classList.add("is-dragging");
        viewport.setPointerCapture(event.pointerId);
    });
    viewport.addEventListener("pointermove", (event) => {
        if (!dragStart) return;
        panX = event.clientX - dragStart.x;
        panY = event.clientY - dragStart.y;
        renderMap();
    });
    viewport.addEventListener("pointerup", () => {
        dragStart = null;
        viewport.classList.remove("is-dragging");
    });
    viewport.addEventListener("pointercancel", () => {
        dragStart = null;
        viewport.classList.remove("is-dragging");
    });
    viewport.addEventListener(
        "wheel",
        (event) => {
            event.preventDefault();
            zoom = Math.min(
                2.4,
                Math.max(0.7, zoom + (event.deltaY < 0 ? 0.1 : -0.1)),
            );
            renderMap();
        },
        { passive: false },
    );
    const reveal = () => {
        if (progress) progress.style.transform = "scaleX(1)";
        window.setTimeout(() => shell?.classList.add("is-ready"), 180);
    };
    if (progress) progress.style.transform = "scaleX(.15)";
    if (image?.complete) reveal();
    else image?.addEventListener("load", reveal, { once: true });
    image?.addEventListener("error", reveal, { once: true });
    renderMap();
}
