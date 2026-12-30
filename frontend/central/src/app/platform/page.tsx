"use client";
import Image from "next/image";
import Link from "next/link";
import { useCallback, useEffect, useRef, useState } from "react";
import {
    Activity,
    ArrowRight,
    Bell,
    BookOpen,
    CalendarDays,
    Clipboard,
    Expand,
    Globe,
    Grid2X2,
    Headphones,
    Home,
    Layers,
    LogOut,
    Menu,
    MessageCircle,
    Moon,
    PanelLeft,
    RefreshCw,
    Search,
    Server,
    Shield,
    Sparkles,
    Sun,
    Ticket,
    Users,
    X,
    type LucideIcon,
} from "lucide-react";
import { AccessDenied, loadDashboard, type Dashboard } from "./api";
import Overview, { formatDate } from "./overview";

const icons: Record<string, LucideIcon> = {
    home: Home,
    users: Users,
    grid: Grid2X2,
    clipboard: Clipboard,
    globe: Globe,
    layers: Layers,
    server: Server,
    calendar: CalendarDays,
    ticket: Ticket,
    chat: MessageCircle,
    bell: Bell,
    book: BookOpen,
    shield: Shield,
    activity: Activity,
    sparkles: Sparkles,
    menu: Menu,
    headphones: Headphones,
};
const sidebarKey = "pesantren.platform.sidebar-collapsed";
function preference(key: string) {
    try {
        return localStorage.getItem(key) === "1";
    } catch {
        return false;
    }
}
function save(key: string, value: boolean) {
    try {
        localStorage.setItem(key, value ? "1" : "0");
    } catch {
        /* Storage may be disabled. */
    }
}

export default function DashboardPage() {
    const [data, setData] = useState<Dashboard | null>(null);
    const [busy, setBusy] = useState(true);
    const [error, setError] = useState("");
    const [denied, setDenied] = useState(false);
    const [dark, setDark] = useState(() =>
        typeof window !== "undefined" && preference("central.dark"),
    );
    const [open, setOpen] = useState(false);
    const [collapsed, setCollapsed] = useState(() =>
        typeof window !== "undefined" && preference(sidebarKey),
    );
    const [query, setQuery] = useState("");
    const [fullscreen, setFullscreen] = useState(false);
    const dialog = useRef<HTMLDialogElement>(null);
    const sidebar = useRef<HTMLElement>(null);
    const menu = useRef<HTMLButtonElement>(null);
    const current = useRef<AbortController | null>(null);
    const [hidden, setHidden] = useState<string[]>([]);
    const refresh = useCallback(async () => {
        current.current?.abort();
        const request = new AbortController();
        current.current = request;
        const timer = setTimeout(() => request.abort("timeout"), 30000);
        setBusy(true);
        setError("");
        try {
            const next = await loadDashboard(request.signal);
            if (request.signal.aborted) return;
            setData(next);
            setDenied(false);
            let prefs: unknown = [];
            try {
                prefs = JSON.parse(
                    localStorage.getItem(
                        "pesantren.platform.navigation-hidden." +
                            encodeURIComponent(String(next.operator.id)),
                    ) || "[]",
                );
            } catch {}
            setHidden(Array.isArray(prefs) ? prefs : []);
        } catch (e) {
            if (request.signal.aborted && request.signal.reason !== "timeout")
                return;
            if (e instanceof AccessDenied) {
                setData(null);
                setDenied(true);
                setError("Sesi berakhir atau akses tidak tersedia.");
                return;
            }
            setError("Data gagal dimuat. Periksa koneksi dan coba lagi.");
        } finally {
            clearTimeout(timer);
            if (current.current === request) setBusy(false);
        }
    }, []);
    function showApps() {
        setQuery("");
        dialog.current?.showModal();
        dialog.current?.querySelector("input")?.focus();
    }
    function closeSidebar() {
        setOpen(false);
        menu.current?.focus();
    }
    useEffect(() => {
        document.title = "Tim Pusat · Pesantren Online";
        const initialRefresh = window.setTimeout(() => void refresh(), 0);
        const onKeys = (e: KeyboardEvent) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "k") {
                e.preventDefault();
                showApps();
            }
            if (e.key === "Escape" && !dialog.current?.open) setOpen(false);
        };
        const sync = () => setFullscreen(Boolean(document.fullscreenElement));
        const restore = (e: PageTransitionEvent) => {
            if (e.persisted) {
                setData(null);
                void refresh();
            }
        };
        document.addEventListener("keydown", onKeys);
        document.addEventListener("fullscreenchange", sync);
        window.addEventListener("pageshow", restore);
        return () => {
            window.clearTimeout(initialRefresh);
            current.current?.abort();
            document.removeEventListener("keydown", onKeys);
            document.removeEventListener("fullscreenchange", sync);
            window.removeEventListener("pageshow", restore);
        };
    }, [refresh]);
    useEffect(() => {
        if (open) sidebar.current?.querySelector("button")?.focus();
    }, [open]);
    const csrf = data
        ? document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
              ?.content
        : "";
    const items =
        data?.navigation.filter(
            (n) =>
                n.active ||
                n.href.endsWith("/pengaturan-menu") ||
                !hidden.includes(n.href),
        ) || [];
    const matches = items.filter((n) =>
        n.label.toLowerCase().includes(query.trim().toLowerCase()),
    );
    const active = data?.supportAccess;
    return (
        <main
            className={
                "dashboard-shell dashboard-empty-shell" +
                (dark ? " theme-dark" : "")
            }
        >
            {open && (
                <button
                    className="central-scrim"
                    aria-label="Tutup navigasi"
                    onClick={closeSidebar}
                />
            )}
            <aside
                ref={sidebar}
                id="central-sidebar"
                className={
                    "dashboard-sidebar" +
                    (open ? " is-open" : "") +
                    (collapsed && !open ? " is-collapsed" : "")
                }
            >
                <button
                    className="mobile-close"
                    onClick={closeSidebar}
                    aria-label="Tutup navigasi"
                >
                    <X size={18} />
                </button>
                <Link href="/" className="dashboard-logo">
                    <Image
                        className="dashboard-logo-wide"
                        src="/logo/logo-primary.png"
                        alt="Pesantren Online"
                        width={180}
                        height={45}
                    />
                    <Image
                        className="dashboard-logo-icon"
                        src="/logo/logo-icon.png"
                        alt="Pesantren Online"
                        width={38}
                        height={38}
                    />
                </Link>
                <nav
                    className="dashboard-nav dashboard-nav-grouped"
                    aria-label="Navigasi pusat"
                >
                    {data?.groups.map((group) => {
                        const links = items.filter(
                            (n) => n.group === group.key,
                        );
                        if (!links.length) return null;
                        return (
                            <div
                                key={group.key}
                                className="dashboard-nav-group"
                            >
                                <small>{group.label}</small>
                                {links.map((n) => {
                                    const Icon = icons[n.icon] || Layers;
                                    return (
                                        <a
                                            key={n.href}
                                            href={n.href}
                                            aria-label={n.label}
                                            title={n.label}
                                            aria-current={
                                                n.active ? "page" : undefined
                                            }
                                            className={n.active ? "active" : ""}
                                        >
                                            <Icon size={18} />
                                            <span>{n.label}</span>
                                        </a>
                                    );
                                })}
                            </div>
                        );
                    })}
                </nav>
                {data && (
                    <div className="central-account">
                        <a href="/platform/profile" aria-label="Profil akun">
                            <Shield size={16} />
                            <span>{data.operator.name}</span>
                        </a>
                        <form action="/keluar" method="post">
                            <input type="hidden" name="_token" value={csrf} />
                            <button
                                title="Keluar"
                                aria-label="Keluar"
                                type="submit"
                            >
                                <LogOut size={18} />
                            </button>
                        </form>
                    </div>
                )}
            </aside>
            <section className="dashboard-main" inert={open}>
                <header className="dashboard-topbar">
                    <button
                        ref={menu}
                        className="dashboard-menu"
                        aria-controls="central-sidebar"
                        aria-expanded={open}
                        aria-label="Buka navigasi"
                        onClick={() => setOpen(true)}
                    >
                        <Menu size={21} />
                    </button>
                    <button
                        className="dashboard-sidebar-toggle"
                        aria-controls="central-sidebar"
                        aria-expanded={!collapsed}
                        onClick={() => {
                            setCollapsed(!collapsed);
                            save(sidebarKey, !collapsed);
                        }}
                        aria-label={
                            collapsed ? "Lebarkan sidebar" : "Ciutkan sidebar"
                        }
                    >
                        <PanelLeft size={19} />
                    </button>
                    <div className="dashboard-topbar-breadcrumb">
                        <span>Panel SaaS</span>
                        <b>/</b>
                        <strong>Tim Pusat</strong>
                    </div>
                    <div className="dashboard-top-actions">
                        <button
                            className="dashboard-search central-search"
                            aria-label="Cari di panel pusat"
                            aria-keyshortcuts="Control+K Meta+K"
                            onClick={showApps}
                        >
                            <Search size={18} />
                            <span>Cari di panel pusat…</span>
                        </button>
                        {data && (
                            <a
                                href="/platform/central-chat-conversations"
                                aria-label="Customer Service"
                            >
                                <MessageCircle size={19} />
                                {data.snapshot.chat.handoff_count || null}
                            </a>
                        )}
                        <button
                            aria-label={
                                dark
                                    ? "Gunakan mode terang"
                                    : "Gunakan mode gelap"
                            }
                            onClick={() => {
                                setDark(!dark);
                                save("central.dark", !dark);
                            }}
                        >
                            {dark ? <Sun size={20} /> : <Moon size={20} />}
                        </button>
                        <button
                            className="central-fullscreen"
                            onClick={async () => {
                                try {
                                    if (document.fullscreenElement)
                                        await document.exitFullscreen();
                                    else
                                        await document.documentElement.requestFullscreen();
                                } catch {
                                    setError(
                                        "Browser tidak mengizinkan layar penuh.",
                                    );
                                }
                            }}
                            aria-label={
                                fullscreen
                                    ? "Keluar layar penuh"
                                    : "Layar penuh"
                            }
                        >
                            {fullscreen ? (
                                <X size={20} />
                            ) : (
                                <Expand size={20} />
                            )}
                        </button>
                        <button aria-label="Menu aplikasi" onClick={showApps}>
                            <Grid2X2 size={20} />
                        </button>
                        {data && (
                            <a
                                className="dashboard-profile-icon"
                                aria-label="Profil dan keamanan akun"
                                href="/platform/profile"
                            >
                                {data.operator.name.slice(0, 1)}
                            </a>
                        )}
                    </div>
                </header>
                <div className="dashboard-content">
                    {active && (
                        <div className="central-access">
                            <strong>
                                Akses {active.scope_label} JIT aktif
                            </strong>{" "}
                            {active.tenant_name} · berakhir{" "}
                            {formatDate(active.expires_at)}{" "}
                            <a href={active.show_url}>Lihat akses</a>
                            <form method="post" action={active.end_url}>
                                <input
                                    type="hidden"
                                    name="_token"
                                    value={csrf}
                                />
                                <button type="submit">Akhiri akses</button>
                            </form>
                        </div>
                    )}
                    <div className="central-refresh" role="status">
                        {busy
                            ? data
                                ? "Memperbarui…"
                                : "Memuat data pusat…"
                            : data &&
                              "Diperbarui " +
                                  formatDate(data.snapshot.summary.measured_at)}
                        {!denied && (
                            <button
                                type="button"
                                disabled={busy}
                                onClick={() => void refresh()}
                            >
                                <RefreshCw size={15} />
                                Perbarui
                            </button>
                        )}
                    </div>
                    {error && (
                        <p role="alert" className="central-error">
                            {error}{" "}
                            {denied ? (
                                <a href="/platform/login">Masuk kembali</a>
                            ) : (
                                data && "Data terakhir tetap ditampilkan."
                            )}
                        </p>
                    )}
                    {data && <Overview data={data} />}
                </div>
            </section>
            <dialog
                className="central-dialog"
                ref={dialog}
                aria-label="Menu aplikasi"
            >
                <div>
                    <input
                        type="search"
                        aria-label="Cari halaman"
                        placeholder="Cari halaman…"
                        value={query}
                        onChange={(e) => setQuery(e.target.value)}
                    />
                    <button
                        aria-label="Tutup pencarian"
                        onClick={() => dialog.current?.close()}
                    >
                        <X />
                    </button>
                </div>
                {matches.map((n) => (
                    <a key={n.href} href={n.href}>
                        {n.label}
                        <ArrowRight size={16} />
                    </a>
                ))}
                {!matches.length && <p>Halaman tidak ditemukan.</p>}
            </dialog>
        </main>
    );
}
