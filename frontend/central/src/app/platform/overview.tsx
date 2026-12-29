import {
    ArrowRight,
    Activity,
    BookOpen,
    CalendarDays,
    ClipboardList,
    Headset,
    Users,
    Layers,
    Globe,
    type LucideIcon,
} from "lucide-react";
import { useState } from "react";
import type { Dashboard } from "./api";

const apps: [string, string, LucideIcon][] = [
    ["/platform/tenants", "Data dan status lembaga", Users],
    [
        "/platform/platform-institution-leads",
        "Pengajuan lembaga baru",
        ClipboardList,
    ],
    ["/platform/katalog-modul", "Modul untuk mitra", Layers],
    [
        "/platform/central-chat-conversations",
        "Percakapan dengan mitra",
        Headset,
    ],
    ["/platform/platform-visit-schedules", "Agenda kunjungan", CalendarDays],
    ["/platform/central-articles", "Artikel website pusat", BookOpen],
];
const serviceNames: Record<string, string> = {
    ok: "Berjalan",
    warning: "Perlu ditinjau",
    error: "Gangguan",
    missing: "Belum aktif",
    stale: "Tertunda",
};
export function formatDate(value?: string) {
    if (!value || !Number.isFinite(Date.parse(value))) return "Belum tersedia";
    return new Intl.DateTimeFormat("id-ID", {
        day: "numeric",
        month: "short",
        hour: "2-digit",
        minute: "2-digit",
    }).format(new Date(value));
}

export default function Overview({ data }: { data: Dashboard }) {
    const { snapshot: s, navigation } = data;
    const [attention, setAttention] = useState(
        () =>
            new URLSearchParams(location.search).get("section") === "attention",
    );
    const ok = (key: string) => s.data_status[key]?.status === "ok";
    const stats = [
        [
            "Lembaga aktif",
            s.summary.active_tenants,
            (s.summary.total_tenants ?? "—") + " mitra terdaftar",
            "/platform/tenants",
        ],
        [
            "Pengguna aktif",
            s.online_accounts_5min,
            "Dalam 5 menit terakhir",
            "/platform/server",
        ],
        [
            "Pendampingan",
            ok("mentoring") ? s.mentoring.scheduled : null,
            "Kunjungan terjadwal",
            "/platform/platform-visit-schedules",
        ],
        [
            "Antrean petugas",
            s.chat.handoff_count,
            "Percakapan menunggu respons",
            "/platform/central-chat-conversations",
        ],
    ] as const;
    const focus = [
        [
            ok("registration") ? s.registration.new : null,
            "Pendaftaran baru",
            "Buka antrean",
            "/platform/platform-institution-leads",
        ],
        [
            s.support.available ? s.support.open : null,
            "Tiket yang perlu ditindaklanjuti",
            "Lihat tiket",
            "/platform/support-desk",
        ],
        [
            ok("mentoring") ? s.mentoring.waiting_contact : null,
            "Pendampingan menunggu kontak",
            "Atur jadwal",
            "/platform/platform-visit-schedules",
        ],
        [
            ok("incidents") ? s.active_incidents.length : null,
            "Gangguan aktif",
            "Buka gangguan",
            "/platform/log-gangguan",
        ],
    ] as const;
    const activity = [
        ...s.critical_alerts.map((a) => ({
            time: a.created_at,
            title: a.title,
            href: "/platform/support-desk",
        })),
        ...s.active_incidents.map((a) => ({
            time: a.started_at,
            title: a.service_scope + " terganggu",
            href: "/platform/log-gangguan",
        })),
        ...s.recovered_incidents.map((a) => ({
            time: a.resolved_at,
            title: "Layanan kembali normal",
            href: "/platform/log-gangguan",
        })),
    ]
        .filter((a) => a.time)
        .sort((a, b) => Date.parse(b.time) - Date.parse(a.time))
        .slice(0, 4);
    const rows = s.tenants_table.filter((t) => !attention || t.issues.length);
    const byPath = new Map(
        navigation.map((n) => [new URL(n.href, location.origin).pathname, n]),
    );
    return (
        <>
            <div className="dashboard-empty-heading">
                <p className="dashboard-eyebrow">OVERVIEW TIM PUSAT</p>
                <h1>Semua aplikasi dalam satu kendali.</h1>
                <p>
                    Pantau layanan platform, aktivitas lembaga, dan pekerjaan
                    tim pusat.
                </p>
            </div>
            <section className="wire-stats" aria-label="Ringkasan operasional">
                {stats.map(([label, count, note, href]) => (
                    <article key={href}>
                        <a href={href}>
                            <small>{label}</small>
                            <strong>{count ?? "—"}</strong>
                            <em>{note}</em>
                        </a>
                    </article>
                ))}
            </section>
            <section className="dashboard-panel focus-panel">
                <div className="panel-heading">
                    <div>
                        <p className="dashboard-eyebrow">FOKUS HARI INI</p>
                        <h2>Perhatian yang membutuhkan tindakan</h2>
                        <p>
                            Mulai dari pekerjaan dengan dampak paling dekat ke
                            mitra.
                        </p>
                    </div>
                    <a
                        className="dashboard-primary"
                        href="/platform/tenants/create"
                    >
                        + Tambah mitra
                    </a>
                </div>
                <div className="focus-grid">
                    {focus.map(([count, title, action, href]) => (
                        <a href={href} key={href}>
                            {count == null ? (
                                <small>Data belum tersedia</small>
                            ) : (
                                <strong>{count}</strong>
                            )}
                            <span>{title}</span>
                            <b>
                                {action} <ArrowRight size={15} />
                            </b>
                        </a>
                    ))}
                </div>
                {s.support.available && !!s.support.urgent && (
                    <a className="urgent-link" href="/platform/support-desk">
                        {s.support.urgent} tiket prioritas tinggi perlu ditinjau
                    </a>
                )}
            </section>
            <div className="wire-main-grid">
                <section className="dashboard-panel wire-apps-panel">
                    <div className="panel-heading">
                        <div>
                            <h2>Aplikasi terintegrasi</h2>
                            <p>Kelola layanan dan informasi mitra.</p>
                        </div>
                        <a href="/platform/katalog-modul">Katalog modul ↗</a>
                    </div>
                    <div className="wire-app-list">
                        {apps.map(
                            ([href, desc, Icon]) =>
                                byPath.has(href) && (
                                    <a
                                        className="wire-app-row"
                                        href={href}
                                        key={href}
                                    >
                                        <span className="wire-app-icon">
                                            <Icon size={19} />
                                        </span>
                                        <div>
                                            <strong>
                                                {byPath.get(href)?.label}
                                            </strong>
                                            <small>{desc}</small>
                                        </div>
                                        <ArrowRight size={15} />
                                    </a>
                                ),
                        )}
                    </div>
                </section>
                <section className="dashboard-panel wire-activity-panel">
                    <div className="panel-heading">
                        <h2>Aktivitas terbaru</h2>
                    </div>
                    <div className="activity-list">
                        {activity.map((a, i) => (
                            <div key={i}>
                                <span className="activity-avatar">
                                    <Activity size={16} />
                                </span>
                                <p>
                                    <a href={a.href}>{a.title}</a>
                                    <small>{formatDate(a.time)}</small>
                                </p>
                            </div>
                        ))}
                        {!activity.length && (
                            <p>
                                {ok("incidents") && ok("critical_alerts")
                                    ? "Belum ada gangguan atau peringatan."
                                    : "Riwayat layanan belum tersedia."}
                            </p>
                        )}
                    </div>
                </section>
            </div>
            <section className="dashboard-panel registry" id="mitra">
                <div className="panel-heading">
                    <div>
                        <h2>Daftar mitra</h2>
                        <p>
                            {s.summary.checked_tenants == null
                                ? "Cakupan pemeriksaan belum tersedia"
                                : s.summary.checked_tenants +
                                  " dari " +
                                  s.summary.total_tenants +
                                  " mitra sudah diperiksa"}
                        </p>
                    </div>
                    <label>
                        <input
                            type="checkbox"
                            checked={attention}
                            onChange={(e) =>
                                setAttention(e.currentTarget.checked)
                            }
                        />{" "}
                        Perlu perhatian
                    </label>
                </div>
                {!s.tenants_table_available ? (
                    <p role="alert">
                        Daftar mitra belum tersedia. Coba perbarui ringkasan.
                    </p>
                ) : !rows.length ? (
                    <p>
                        {attention
                            ? "Tidak ada mitra yang perlu perhatian."
                            : "Belum ada mitra terdaftar."}
                    </p>
                ) : (
                    <div className="table-scroll">
                        <table aria-label="Mitra pesantren">
                            <thead>
                                <tr>
                                    <th>Mitra</th>
                                    <th>Status</th>
                                    <th>Domain</th>
                                    <th>Kendala aktif</th>
                                    <th>Kunjungan berikutnya</th>
                                </tr>
                            </thead>
                            <tbody>
                                {rows.slice(0, 8).map((t) => (
                                    <tr key={t.id}>
                                        <td>
                                            <a
                                                href={
                                                    "/platform/tenants/" +
                                                    encodeURIComponent(t.id)
                                                }
                                            >
                                                {t.name} ↗
                                            </a>
                                        </td>
                                        <td>{t.status_label}</td>
                                        <td>
                                            {t.primary_domain ||
                                                "Belum ada domain"}
                                        </td>
                                        <td>
                                            {t.issues.length || "Tidak ada"}
                                        </td>
                                        <td>
                                            {t.next_visit
                                                ? formatDate(
                                                      t.next_visit.scheduled_at,
                                                  )
                                                : "Belum dijadwalkan"}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                <a href="/platform/tenants">Lihat seluruh mitra →</a>
            </section>
            <section className="dashboard-panel service-list">
                <div className="panel-heading">
                    <h2>Kondisi layanan</h2>
                    <a href="/platform/server">Pusat server ↗</a>
                </div>
                {s.checks.map((c, i) => (
                    <div key={i}>
                        <Globe size={17} />
                        <div>
                            <strong>{c.label}</strong>
                            <p>{c.detail}</p>
                            <small>
                                {c.source} {formatDate(c.measured_at)}
                            </small>
                        </div>
                        <b>{serviceNames[c.status] || "Belum ada data"}</b>
                        {c.action_url?.startsWith("/platform/") && (
                            <a href={c.action_url}>Tindak lanjut →</a>
                        )}
                    </div>
                ))}
                {!s.checks.length && <p>Pemeriksaan layanan belum tersedia.</p>}
            </section>
        </>
    );
}
