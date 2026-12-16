function mountKhadim(pet, root, panel, messages, input, form) {
    const quietMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
    const userMotionKey = "pesantren.central_chat.reduced_motion";
    const userReducedMotion = () => {
        try {
            return window.localStorage.getItem(userMotionKey) === "1";
        } catch (exception) {
            return false;
        }
    };
    const motionReduced = () => quietMotion.matches || userReducedMotion();
    async function animateKhadim() {
        const { default: lottie } = await import("lottie-web/build/player/lottie_light");
        const sprite = document.createElement("span");
        sprite.className = "khadim-vector";
        sprite.setAttribute("aria-hidden", "true");
        const fallback = pet.querySelector("img");
        pet.prepend(sprite);
        const animationUrl = new URL("khadim-actions-frames.json", fallback.src);
        animationUrl.searchParams.set("v", "2026-12-13-clean-atlas-v3");
        const player = lottie.loadAnimation({
            container: sprite, renderer: "svg", autoplay: false, loop: true,
            path: animationUrl.href,
        });
        player.addEventListener("DOMLoaded", () => {
            fallback.hidden = true;
            let current;
            const update = () => {
                const mode = motionReduced() || document.hidden ? "still"
                    : pet.matches(".is-greeting") || root.dataset.chatState === "reply" ? "wave"
                    : pet.matches(".is-listening, .is-held") || root.dataset.chatState === "thinking" ? "listen"
                    : pet.matches(".is-walking") ? "walk" : "idle";
                if (mode === current) return;
                current = mode;
                player.resetSegments(true);
                if (mode === "still") player.goToAndStop(0, true);
                else player.playSegments({idle:[0,120],walk:[120,192],listen:[192,252],wave:[252,348]}[mode], true);
            };
            const observer = new MutationObserver(update);
            for (const node of [pet, root, panel]) observer.observe(node, {attributeFilter:["class","data-chat-state","hidden"]});
            quietMotion.addEventListener("change", update);
            window.addEventListener("central-chat-motion-change", update);
            document.addEventListener("visibilitychange", update);
            update();
        });
    }
    animateKhadim().catch(() => { /* Keep the original image when offline. */ });
    let greetingTimer;
    let walk, rest, listening, drag, moved = false;
    const path = pet.closest(".khadim-path");
    const stage = pet.parentElement;
    const bubble = root.querySelector("[data-chat-bubble]");
    path.classList.toggle("is-full", root.dataset.fullPage === "true");
    document.body.append(path);
    const clamp = (v, max) => Math.max(0, Math.min(max, v));
    function place(x, y) {
        stage.style.left = clamp(x, path.clientWidth - stage.offsetWidth) + "px";
        stage.style.top = clamp(y, path.clientHeight - stage.offsetHeight) + "px";
        stage.dataset.bubbleSide = stage.offsetLeft > path.clientWidth / 2 ? "left" : "right";
    }
    function pauseWalk(delay = 3000) {
        clearTimeout(rest);
        if (walk) {
            place(stage.offsetLeft, stage.offsetTop);
            walk.cancel();
            walk = null;
        }
        pet.classList.remove("is-walking");
        if (!motionReduced() && !document.hidden) rest = setTimeout(roam, delay);
    }
    function obstacles() {
        const nodes = [root.querySelector("[data-chat-toggle]"), document.activeElement];
        if (!panel.hidden) {
            if (root.dataset.fullPage === "true") {
                nodes.push(
                    panel.querySelector(".central-chat-panel-header"),
                    root.querySelector(".central-chat-boundary"),
                    root.querySelector(".central-chat-quick-actions"),
                    form,
                    messages,
                    root.querySelector("[data-chat-error]"),
                );
            } else {
                nodes.push(panel, messages);
            }
        }
        return nodes.filter(n => n && n !== pet && n !== stage && n !== bubble && n !== document.body)
            .map(n => n.getBoundingClientRect()).filter(r => r.width && r.height);
    }
    function free(x, y, areas) {
        const bounds = path.getBoundingClientRect();
        const left = bounds.left + x;
        const top = bounds.top + y;
        return !areas.some(r => left < r.right && left + stage.offsetWidth + 16 > r.left &&
            top < r.bottom && top + stage.offsetHeight + 16 > r.top);
    }
    function settle() {
        if (drag) return;
        pauseWalk();
        place(stage.offsetLeft, stage.offsetTop);
        const areas = obstacles();
        if (free(stage.offsetLeft, stage.offsetTop, areas)) return;
        for (const x of [0, Math.max(0, path.clientWidth - stage.offsetWidth)]) {
            for (const y of [path.clientHeight, 0, path.clientHeight / 2]) {
                if (free(x, y, areas)) return place(x, y);
            }
        }
    }
    function roam() {
        if (drag || pet.matches(":focus-visible, :hover, .is-listening, .is-greeting") ||
            root.dataset.chatState === "thinking") return pauseWalk(1500);
        const x = stage.offsetLeft, y = stage.offsetTop;
        const areas = obstacles();
        for (let i = 0; i < 24; i++) {
            const left = Math.random() * Math.max(0, path.clientWidth - stage.offsetWidth);
            const top = Math.random() * Math.max(0, path.clientHeight - stage.offsetHeight);
            const distance = Math.hypot(left - x, top - y);
            if (distance < 85 || distance > 650) continue;
            if (Array.from({length: 16}, (_, j) => (j+1)/16).some(t =>
                !free(x + (left-x)*t, y + (top-y)*t, areas))) continue;
            pet.dataset.heading = left < x ? "left" : "right";
            pet.classList.add("is-walking");
            const walkCycleMs = 1200;
            const walkPixelsPerCycle = 150;
            const cycles = Math.max(1, Math.round(distance / walkPixelsPerCycle));
            walk = stage.animate([{left:x+"px", top:y+"px"}, {left:left+"px", top:top+"px"}], {
                duration: cycles * walkCycleMs, easing: "linear",
            });
            walk.onfinish = () => {
                walk = null;
                place(left, top);
                pauseWalk(2000 + Math.random() * 3000);
            };
            return;
        }
        pauseWalk();
    }
    new ResizeObserver(settle).observe(path);
    new MutationObserver(settle).observe(panel, {attributeFilter:["hidden"]});
    document.addEventListener("focusin", settle);
    document.addEventListener("visibilitychange", settle);
    quietMotion.addEventListener("change", settle);
    window.addEventListener("central-chat-motion-change", settle);
    document.addEventListener("dragstart", e => {
        if (drag) e.preventDefault();
    }, true);
    pet.addEventListener("pointerenter", () => pauseWalk());
    pet.addEventListener("pointerdown", e => {
        if (drag || !e.isPrimary || e.button !== 0) return;
        pauseWalk();
        moved = false;
        drag = { id: e.pointerId, x: e.clientX, y: e.clientY, top: stage.offsetTop, start: stage.offsetLeft };
        pet.setPointerCapture(e.pointerId);
        pet.classList.add("is-held");
    });
    pet.addEventListener("pointermove", e => {
        if (drag?.id !== e.pointerId || !path.clientWidth) return;
        const dx = e.clientX - drag.x;
        const dy = e.clientY - drag.y;
        if (Math.hypot(dx, dy) > 4) moved = true;
        if (moved) {
            place(drag.start + dx, drag.top + dy);
        }
    });
    pet.addEventListener("lostpointercapture", () => {
        drag = null;
        pet.classList.remove("is-held");
        pauseWalk(5500);
    });
    pet.addEventListener("keydown", e => {
        if (!["ArrowLeft", "ArrowRight", "ArrowUp", "ArrowDown", "Home"].includes(e.key)) return;
        e.preventDefault();
        pauseWalk();
        if (e.key === "Home") return place(0, Math.max(0, path.clientHeight - stage.offsetHeight));
        const dx = e.key === "ArrowRight" ? 32 : e.key === "ArrowLeft" ? -32 : 0;
        const dy = e.key === "ArrowDown" ? 32 : e.key === "ArrowUp" ? -32 : 0;
        place(stage.offsetLeft + dx, stage.offsetTop + dy);
    });
    const stopListening = () => pet.classList.remove("is-listening");
    input.addEventListener("input", () => {
        pauseWalk();
        clearTimeout(listening);
        pet.classList.add("is-listening");
        listening = setTimeout(stopListening, 900);
    });
    form.addEventListener("submit", stopListening);
    pet.addEventListener("click", event => {
        if (moved && event.detail) return;
        pauseWalk();
        clearTimeout(greetingTimer);
        pet.classList.add("is-greeting");
        greetingTimer = setTimeout(() => pet.classList.remove("is-greeting"), 1070);
    });
    panel?.addEventListener("pointermove", (event) => {
        if (!pet || event.pointerType !== "mouse" || motionReduced()) return;
        const box = pet.getBoundingClientRect();
        const dx = event.clientX - box.left - box.width / 2;
        pet.style.setProperty("--lean", Math.max(-9, Math.min(9, dx / 20)) + "deg");
    });
    panel?.addEventListener("pointerleave", () => pet?.style.removeProperty("--lean"));
    return pauseWalk;
}

const initCentralChat = () => {
    const root = document.querySelector("[data-central-chat]");
    if (!root) return;

    const toggle = root.querySelector("[data-chat-toggle]");
    const panel = root.querySelector("[data-chat-panel]");
    const close = root.querySelector("[data-chat-close]");
    const unread = root.querySelector("[data-chat-unread]");
    const fullPage = root.dataset.fullPage === "true";
    const messages = root.querySelector("[data-chat-messages]");
    const form = root.querySelector("[data-chat-form]");
    const input = root.querySelector("[data-chat-input]");
    const send = root.querySelector("[data-chat-send]");
    const error = root.querySelector("[data-chat-error]");
    const handoff = root.querySelector("[data-chat-handoff]");
    const continueWithAi = root.querySelector("[data-chat-continue]");
    const bubble = root.querySelector("[data-chat-bubble]");
    const typing = root.querySelector("[data-chat-typing]");
    const mascotStatus = root.querySelector("[data-chat-mascot-status]");
    const mascotStatusDot = root.querySelector("[data-chat-status-dot]");
    const motionToggle = root.querySelector("[data-chat-motion-toggle]");
    const greeting = root.dataset.greeting || "Assalamu'alaikum! Saya Khadim, pendamping Pesantren.online.";
    let sessionToken = window.localStorage.getItem("pesantren.central_chat.session") || "";
    const handoffIssueUrl = root.dataset.handoffIssueUrl || "";
    const handoffAcceptUrl = root.dataset.handoffAcceptUrl || "";
    const demoUrl = root.dataset.demoUrl || "";
    const demoHandoffEnabled = root.dataset.demoHandoffEnabled === "true";
    const consentKey = "pesantren.central_chat.consent";
    const motionKey = "pesantren.central_chat.reduced_motion";
    let consented = window.localStorage.getItem(consentKey) === "1";
    let status = "ai";
    let statusTimer = null;
    let mascotStateTimer = null;
    const pet = root.querySelector("[data-chat-mascot]");
    const pauseWalk = pet ? mountKhadim(pet, root, panel, messages, input, form) : () => {};
    let pollGeneration = 0;
    const greetingKey = "pesantren.central_chat.greeting.v1";
    let handoffToken = new URLSearchParams(window.location.hash.replace(/^#/, "")).get("chat_handoff") || "";
    let focusReturnTarget = null;

    const motionIsReduced = () => {
        const systemReduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
        let userReduced = false;
        try {
            userReduced = window.localStorage.getItem(motionKey) === "1";
        } catch (exception) {
            userReduced = false;
        }
        return systemReduced || userReduced;
    };

    const updateMotionControl = () => {
        const reduced = motionIsReduced();
        root.dataset.motion = reduced ? "reduced" : "full";
        if (!motionToggle) return;
        motionToggle.setAttribute("aria-pressed", reduced ? "true" : "false");
        motionToggle.textContent = reduced ? "Gerak minimum: aktif" : "Kurangi gerak";
    };

    const mascotStates = {
        idle: { label: "Siap membantu", tone: "idle" },
        starting: { label: "Menyiapkan ruang chat", tone: "thinking" },
        thinking: { label: "Sedang menyiapkan jawaban", tone: "thinking" },
        reply: { label: "Ada balasan baru", tone: "reply" },
        handoff: { label: "Menunggu petugas", tone: "handoff" },
        error: { label: "Perlu dicoba lagi", tone: "error" },
    };

    const setMascotState = (nextState = "idle") => {
        const state = mascotStates[nextState] ? nextState : "idle";
        const detail = mascotStates[state];
        if (state === "thinking" || state === "reply") pauseWalk();
        window.clearTimeout(mascotStateTimer);
        root.dataset.chatState = state;
        root.dataset.chatStateTone = detail.tone;
        if (mascotStatus) mascotStatus.textContent = detail.label;
        if (mascotStatusDot) mascotStatusDot.setAttribute("data-tone", detail.tone);
        if (typing) typing.hidden = state !== "thinking";
        if (panel) panel.setAttribute("aria-busy", state === "thinking" ? "true" : "false");
        if (state === "reply") {
            mascotStateTimer = window.setTimeout(() => {
                setMascotState(status === "handoff" ? "handoff" : "idle");
            }, 1800);
        }
    };

    const setError = (message = "") => {
        error.textContent = message;
        error.hidden = message === "";
    };

    const setOpen = (open, returnTarget = null) => {
        pollGeneration += 1;
        if (open && returnTarget) focusReturnTarget = returnTarget;
        panel.hidden = !open;
        root.classList.toggle("is-chat-open", open);
        if (bubble) {
            bubble.hidden = open;
            bubble.setAttribute("aria-hidden", open ? "true" : "false");
        }
        if (toggle) toggle.setAttribute("aria-expanded", open ? "true" : "false");
        if (open) {
            input.focus();
            return;
        }

        const target = focusReturnTarget?.isConnected ? focusReturnTarget : toggle;
        focusReturnTarget = null;
        window.requestAnimationFrame(() => target?.focus());
    };

    const setUnreadCount = (count) => {
        if (!unread) return;
        const normalized = Math.max(0, Number.parseInt(count, 10) || 0);
        unread.textContent = normalized > 99 ? "99+" : String(normalized);
        unread.hidden = normalized === 0;
        if (toggle) {
            toggle.setAttribute("aria-label", normalized > 0
                ? `Buka Live Chat AI, ${normalized} pesan belum dibaca`
                : "Buka Live Chat AI");
        }
    };

    const updateHandoffControl = () => {
        if (!handoff) return;
        handoff.disabled = status === "handoff";
        handoff.textContent = status === "handoff" ? "Menunggu petugas" : "Hubungi petugas";
        if (continueWithAi) continueWithAi.disabled = status === "handoff";
    };

    const appendMessage = (sender, text, citations = [], fresh = false, shouldScroll = true) => {
        const item = document.createElement("div");
        item.className = `central-chat-message central-chat-message--${sender}`;
        if (fresh && sender === "ai") item.classList.add("central-chat-message--fresh");
        const body = document.createElement("p");
        body.className = "central-chat-message-text";
        body.textContent = text;
        item.appendChild(body);
        if (sender === "ai" && Array.isArray(citations) && citations.length > 0) {
            const source = document.createElement("p");
            source.className = "central-chat-message-sources";
            source.textContent = `Sumber resmi: ${citations
                .map((citation) => `${citation.title} (v${citation.version})`)
                .join(", ")}`;
            item.appendChild(source);
        }
        if (typing && typing.parentElement === messages) {
            messages.insertBefore(item, typing);
        } else {
            messages.appendChild(item);
        }
        if (shouldScroll) messages.scrollTop = messages.scrollHeight;
    };

    const renderMessages = (items) => {
        const nearBottom = messages.scrollHeight - messages.scrollTop - messages.clientHeight < 64;
        messages.replaceChildren();
        items.forEach((item) => appendMessage(item.sender, item.text, item.citations || [], false, false));
        if (typing) messages.appendChild(typing);
        if (nearBottom) messages.scrollTop = messages.scrollHeight;
    };

    const maybeAppendGreeting = (items) => {
        if (items.length > 0) {
            window.localStorage.setItem(greetingKey, "1");
            return;
        }

        if (window.localStorage.getItem(greetingKey) === "1") return;

        appendMessage("ai", greeting);
        window.localStorage.setItem(greetingKey, "1");
    };

    const request = async (url, body = {}) => {
        const response = await fetch(url, {
            method: "POST",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": root.dataset.csrf,
            },
            credentials: "same-origin",
            body: JSON.stringify(body),
        });
        if (!response.ok) throw new Error("Permintaan chat gagal.");
        return response.json();
    };

    const clearHandoffFragment = () => {
        if (!handoffToken || !window.history?.replaceState) return;
        window.history.replaceState(null, document.title, `${window.location.pathname}${window.location.search}`);
        handoffToken = "";
    };

    const acceptHandoff = async () => {
        if (!handoffToken || !handoffAcceptUrl) return false;

        try {
            const data = await request(handoffAcceptUrl, { handoff_token: handoffToken });
            sessionToken = data.session_token || "";
            status = data.status || "ai";
            consented = data.consented === true;
            if (consented) window.localStorage.setItem(consentKey, "1");
            window.localStorage.setItem("pesantren.central_chat.session", sessionToken);
            const serverMessages = Array.isArray(data.messages) ? data.messages : [];
            renderMessages(serverMessages);
            maybeAppendGreeting(serverMessages);
            setUnreadCount(data.unread_count);
            updateHandoffControl();
            setMascotState(status === "handoff" ? "handoff" : "idle");
            clearHandoffFragment();
            startStatusPolling();
            return true;
        } catch (exception) {
            setError("Percakapan sebelumnya belum dapat disambungkan. Anda tetap dapat memulai chat baru.");
            clearHandoffFragment();
            return false;
        }
    };

    const load = async (acceptConsent = false) => {
        const requestGeneration = pollGeneration;
        setMascotState("starting");
        try {
            if (handoffToken && await acceptHandoff()) return;

            const body = {};
            if (sessionToken) body.session_token = sessionToken;
            if (acceptConsent) body.consent = true;
            const data = await request(root.dataset.sessionUrl, body);
            if (requestGeneration !== pollGeneration) return;
            sessionToken = data.session_token;
            status = data.status;
            consented = data.consented === true;
            if (consented) {
                window.localStorage.setItem(consentKey, "1");
            }
            window.localStorage.setItem("pesantren.central_chat.session", sessionToken);
            const serverMessages = Array.isArray(data.messages) ? data.messages : [];
            renderMessages(serverMessages);
            maybeAppendGreeting(serverMessages);
            setUnreadCount(0);
            updateHandoffControl();
            setMascotState(status === "handoff" ? "handoff" : "idle");
            setError("");
            startStatusPolling();
        } catch (exception) {
            setError("Chat belum tersedia. Silakan coba lagi nanti.");
            setMascotState("error");
        }
    };

    document.addEventListener("click", async (event) => {
        if (!demoUrl) return;

        const anchor = event.target?.closest?.("a[href]");
        if (!anchor) return;

        let targetUrl;
        let configuredDemo;
        try {
            targetUrl = new URL(anchor.href, window.location.href);
            configuredDemo = new URL(demoUrl, window.location.href);
        } catch (exception) {
            return;
        }

        if (event.defaultPrevented) return;
        if (targetUrl.origin !== configuredDemo.origin || targetUrl.origin === window.location.origin) return;

        if (!demoHandoffEnabled) {
            event.preventDefault();
            setError("Demo publik sedang ditunda. Silakan gunakan tombol Daftar lembaga untuk konsultasi.");
            return;
        }

        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey
            || anchor.target === "_blank" || anchor.hasAttribute("download") || !sessionToken || !handoffIssueUrl) return;

        event.preventDefault();
        anchor.setAttribute("aria-busy", "true");
        try {
            const data = await request(handoffIssueUrl, {
                session_token: sessionToken,
                destination_url: targetUrl.toString(),
            });
            targetUrl.hash = `chat_handoff=${encodeURIComponent(data.handoff_token)}`;
            window.location.assign(targetUrl.toString());
        } catch (exception) {
            setError("Chat tetap dapat dilanjutkan di halaman tujuan, tetapi sesi belum tersambung.");
            window.location.assign(targetUrl.toString());
        }
    }, true);

    const refreshStatus = async () => {
        if (!sessionToken || !consented) return;

        try {
            const requestGeneration = pollGeneration;
            const panelOpen = fullPage || !panel.hidden;
            const data = await request(root.dataset.statusUrl, {
                session_token: sessionToken,
                include_messages: panelOpen,
            });
            if (requestGeneration !== pollGeneration) return;
            status = data.status;
            if (Array.isArray(data.messages)) {
                renderMessages(data.messages);
                setUnreadCount(0);
            } else {
                setUnreadCount(data.unread_count);
            }
            updateHandoffControl();
            if (status === "handoff") setMascotState("handoff");
        } catch (exception) {
            // Status polling is best effort; the main chat flow remains usable.
        }
    };

    const startStatusPolling = () => {
        if (statusTimer !== null) return;
        statusTimer = window.setInterval(refreshStatus, 20000);
    };

    if (toggle) {
        toggle.addEventListener("click", async () => {
            const open = panel.hidden;
            setOpen(open, open ? toggle : null);
            if (open) openConversation();
        });
    }
    if (close) close.addEventListener("click", () => setOpen(false));
    if (continueWithAi) {
        continueWithAi.addEventListener("click", () => {
            input.focus();
        });
    }
    if (bubble) {
        bubble.addEventListener("pointerenter", () => pauseWalk());
        bubble.addEventListener("click", () => {
            setOpen(true, bubble);
            openConversation();
        });
    }
    if (motionToggle) {
        updateMotionControl();
        motionToggle.addEventListener("click", () => {
            let enabled = false;
            try {
                enabled = window.localStorage.getItem(motionKey) === "1";
                window.localStorage.setItem(motionKey, enabled ? "0" : "1");
            } catch (exception) {
                enabled = !enabled;
            }
            updateMotionControl();
            window.dispatchEvent(new Event("central-chat-motion-change"));
        });
        window.matchMedia("(prefers-reduced-motion: reduce)").addEventListener("change", updateMotionControl);
    } else {
        updateMotionControl();
    }
    document.addEventListener("keydown", (event) => {
        // Full-page chat is the only chat surface on /chat. Escape may close
        // the popup, but it must never hide the full-page conversation.
        if (event.key === "Escape" && !fullPage && !panel.hidden) setOpen(false);
    });

    let loading;
    const startSession = (accept = false) => {
        if (!loading) {
            send.disabled = handoff.disabled = true;
            loading = load(accept).finally(() => {
                loading = null;
                send.disabled = false;
                updateHandoffControl();
            });
        }
        return loading;
    };
    function openConversation() {
        if (handoffToken || (sessionToken && consented)) startSession();
        else if (!messages.querySelector(".central-chat-message")) maybeAppendGreeting([]);
    }
    async function ready() {
        if (loading) await loading;
        if (!sessionToken || !consented) await startSession(true);
        return sessionToken && consented && !panel.hidden;
    }

    form.addEventListener("submit", async (event) => {
        event.preventDefault();
        const text = input.value.trim();
        if (!text || send.disabled || !await ready()) return;
        input.value = "";
        appendMessage("guest", text);
        if (send) send.disabled = true;
        setMascotState(status === "ai" ? "thinking" : "handoff");
        try {
            const data = await request(root.dataset.messageUrl, { session_token: sessionToken, text });
            status = data.status;
            if (data.reply) appendMessage(data.reply.sender, data.reply.text, data.reply.citations || [], true);
            updateHandoffControl();
            setMascotState(data.reply ? "reply" : (status === "handoff" ? "handoff" : "idle"));
            setError("");
        } catch (exception) {
            setError("Pesan belum terkirim. Coba lagi.");
            setMascotState("error");
        } finally {
            if (send) send.disabled = false;
        }
    });

    handoff.addEventListener("click", async () => {
        if (!await ready()) return;
        try {
            setMascotState("handoff");
            const data = await request(root.dataset.handoffUrl, { session_token: sessionToken });
            status = data.status;
            appendMessage("system", "Permintaan Anda sudah masuk antrean Customer Service pusat.");
            updateHandoffControl();
            setMascotState("handoff");
            setError("");
        } catch (exception) {
            setError("Permintaan petugas belum terkirim. Coba lagi.");
            setMascotState("error");
        }
    });

    setMascotState("idle");

    if (fullPage) {
        setOpen(true);
        openConversation();
    }

};

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initCentralChat, { once: true });
} else {
    initCentralChat();
}
