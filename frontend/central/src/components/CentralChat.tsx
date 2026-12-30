"use client";

import { FormEvent, useEffect, useState } from "react";

type Message = { sender: string; text: string };

export default function CentralChat() {
    const [open, setOpen] = useState(false);
    const [busy, setBusy] = useState(false);
    const [text, setText] = useState("");
    const [error, setError] = useState("");
    const [session, setSession] = useState("");
    const [handoff, setHandoff] = useState(false);
    const [messages, setMessages] = useState<Message[]>([]);
    const csrf = () => document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
    const request = (url: string, body: Record<string, unknown>) => fetch(url, { method: "POST", credentials: "same-origin", headers: { Accept: "application/json", "Content-Type": "application/json", "X-CSRF-TOKEN": csrf() ?? "" }, body: JSON.stringify(body) });
    useEffect(() => {
        try {
            const saved = window.localStorage.getItem("pesantren.central_chat.session");
            if (saved) setSession(saved);
        } catch { /* Storage may be unavailable. */ }
    }, []);
    useEffect(() => {
        if (!session) return;
        const poll = window.setInterval(async () => {
            try {
                const response = await request("/chat/central/status", { session_token: session, include_messages: open });
                if (!response.ok) return;
                const data = await response.json();
                if (Array.isArray(data.messages)) setMessages(data.messages);
            } catch { /* Polling is best effort; sending remains available. */ }
        }, 20000);
        return () => window.clearInterval(poll);
    }, [session, open]);
    async function start() {
        if (session) return session;
        const response = await request("/chat/central/session", { consent: true });
        if (!response.ok) throw new Error("Sesi chat belum tersedia.");
        const data = await response.json();
        setSession(data.session_token);
        try { window.localStorage.setItem("pesantren.central_chat.session", data.session_token); } catch { /* Ignore storage failures. */ }
        if (Array.isArray(data.messages)) setMessages(data.messages);
        return data.session_token as string;
    }
    async function submit(event: FormEvent) {
        event.preventDefault();
        const value = text.trim();
        if (!value || busy) return;
        setBusy(true); setError("");
        try {
            const token = await start();
            setMessages((current) => [...current, { sender: "guest", text: value }]); setText("");
            const response = await request("/chat/central/message", { session_token: token, text: value });
            if (!response.ok) throw new Error("Pesan belum terkirim.");
            const data = await response.json();
            if (data.reply) setMessages((current) => [...current, data.reply]);
        } catch (cause) { setError(cause instanceof Error ? cause.message : "Chat belum tersedia."); }
        finally { setBusy(false); }
    }
    async function requestHandoff() {
        if (busy) return;
        setBusy(true); setError("");
        try {
            const token = await start();
            const response = await request("/chat/central/handoff", { session_token: token });
            if (!response.ok) throw new Error("Permintaan petugas belum terkirim.");
            setHandoff(true);
        } catch (cause) { setError(cause instanceof Error ? cause.message : "Permintaan petugas gagal."); }
        finally { setBusy(false); }
    }
    return <div className="next-central-chat">
        {open && <section className="next-central-chat-panel" role="dialog" aria-labelledby="central-chat-title">
            <header><div><small>Pesantren.online</small><h2 id="central-chat-title">Tanya tentang platform</h2></div><button type="button" onClick={() => setOpen(false)} aria-label="Tutup chat">×</button></header>
            <p className="next-central-chat-note">Jawaban berasal dari pengetahuan publik platform. Jangan kirim data santri atau rahasia lembaga.</p>
            {handoff && <p className="next-central-chat-handoff" role="status">Permintaan Anda sudah masuk antrean petugas pusat.</p>}
            <div className="next-central-chat-messages" aria-live="polite">{!messages.length && <p className="next-central-chat-empty">Assalamu’alaikum! Saya Khadim, pendamping Pesantren.online.</p>}{messages.map((message, index) => <p className={`next-central-chat-message ${message.sender}`} key={`${index}-${message.text}`}>{message.text}</p>)}</div>
            {error && <p className="next-central-chat-error" role="alert">{error}</p>}
            <form onSubmit={submit}><label className="sr-only" htmlFor="central-chat-input">Tulis pertanyaan</label><textarea id="central-chat-input" rows={2} value={text} onChange={(event) => setText(event.target.value)} placeholder="Tulis pertanyaan…" /><div className="next-central-chat-actions"><button type="button" onClick={requestHandoff} disabled={busy || handoff}>{handoff ? "Menunggu petugas" : "Hubungi petugas"}</button><button type="submit" disabled={busy}>{busy ? "Mengirim…" : "Kirim"}</button></div></form>
        </section>}
        <button className="next-central-chat-toggle" type="button" onClick={() => setOpen((value) => !value)} aria-expanded={open}><span aria-hidden="true">✦</span> Tanya AI</button>
    </div>;
}
