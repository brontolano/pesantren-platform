"use client";

import { useState } from "react";
import Image from "next/image";
import { ArrowDown, ArrowUpRight, LogIn, Moon, Plus, Sun } from "lucide-react";
const benefits = [
    [
        "01",
        "Kerja lebih rapi",
        "Data santri, jadwal, dan tugas pengurus tersimpan di satu tempat.",
    ],
    [
        "02",
        "Kabar lebih mudah sampai",
        "Informasi lembaga dapat dibagikan kepada wali, santri, pengurus, dan jamaah.",
    ],
    [
        "03",
        "Mulai sedikit demi sedikit",
        "Pilih kebutuhan yang paling penting, lalu tambah bagian lain saat sudah siap.",
    ],
];
const contexts = [
    [
        "pesantren.png",
        "Pesantren",
        "Santri, asrama, akademik, pengasuhan, dan komunikasi wali.",
    ],
    [
        "madrasah-sekolah.png",
        "Madrasah & sekolah",
        "Kelas, presensi, rapor, penerimaan siswa, dan kabar orang tua.",
    ],
    [
        "yayasan-lazis.png",
        "Yayasan & LAZIS",
        "Program sosial, donasi, penyaluran, dan laporan pengurus.",
    ],
    [
        "majelis-taklim-komunitas.png",
        "Majelis & komunitas",
        "Agenda kajian, pendaftaran, relasi jamaah, dan pengumuman.",
    ],
    [
        "kbihu.png",
        "KBIHU",
        "Pendataan jamaah, bimbingan, dokumen, dan jadwal perjalanan.",
    ],
    [
        "dkm-masjid.png",
        "DKM Masjid",
        "Kabar kegiatan, jadwal imam, layanan jamaah, dan publikasi.",
    ],
    [
        "rumah-tahfidz-tpq.png",
        "Rumah tahfidz",
        "Target setoran, murojaah, perkembangan, dan komunikasi wali.",
    ],
    [
        "panti-asuhan-lksa.png",
        "Panti asuhan",
        "Profil anak asuh, kebutuhan harian, dan laporan donatur.",
    ],
    [
        "nazhir-wakaf-bmt.png",
        "Nazhir wakaf",
        "Dokumentasi aset, program, amanah, dan relasi mitra.",
    ],
    [
        "klinik-kesehatan.png",
        "Klinik kesehatan",
        "Pencatatan layanan dasar dengan akses yang terbatas dan jelas.",
    ],
    [
        "koperasi-usaha.png",
        "Koperasi & usaha",
        "Stok barang, transaksi, penanggung jawab, dan rekap unit.",
    ],
    [
        "perpustakaan-literasi.png",
        "Perpustakaan",
        "Katalog arsip, peminjaman, koleksi, dan literasi publik.",
    ],
];
const faqs = [
    [
        "Apakah harus langsung memakai semua fitur?",
        "Tidak. Kita mulai dari kebutuhan yang paling penting, lalu menambah fitur sedikit demi sedikit saat tim sudah siap.",
    ],
    [
        "Bagaimana jika ada pengurus yang belum terbiasa dengan teknologi?",
        "Kami mulai dari pekerjaan sehari-hari dengan panduan sederhana.",
    ],
    [
        "Apakah data lembaga aman?",
        "Setiap orang dapat diberi akses sesuai tugasnya.",
    ],
];
export default function Home() {
    const [dark, setDark] = useState(false);
    return (
        <main
            id="konten"
            tabIndex={-1}
            className={`home-shell ${dark ? "theme-dark" : ""}`}
        >
            <a className="skip-link" href="#konten">
                Lewati ke isi utama
            </a>
            <header className="home-nav">
                <a className="home-nav-brand" href="#beranda">
                    <Image
                        src="/logo/logo-primary.png"
                        alt="Pesantren Online"
                        width={180}
                        height={45}
                        priority
                    />
                </a>
                <nav aria-label="Navigasi utama">
                    <a className="active" href="#beranda">
                        Beranda
                    </a>
                    <a href="#manfaat">Manfaat</a>
                    <a href="#konteks">Untuk siapa</a>
                    <a href="#cara">Cara mulai</a>
                    <a href="#faq">Tanya jawab</a>
                </nav>
                <div className="home-nav-actions">
                    <span className="home-nav-divider" />
                    <a className="home-nav-login" href="/platform/login">
                        <LogIn size={18} strokeWidth={1.8} /> Masuk
                    </a>
                    <a className="home-nav-register" href="/daftar">
                        Daftar
                    </a>
                    <button
                        className="home-nav-icon"
                        type="button"
                        aria-label={
                            dark ? "Gunakan mode terang" : "Gunakan mode gelap"
                        }
                        onClick={() => setDark(!dark)}
                    >
                        {dark ? (
                            <Sun size={20} strokeWidth={1.8} />
                        ) : (
                            <Moon size={20} strokeWidth={1.8} />
                        )}
                    </button>
                </div>
            </header>
            <section id="beranda" className="home-hero home-hero-image">
                <div className="home-hero-copy">
                    <span className="sh-badge">
                        Platform untuk lembaga Islam
                    </span>
                    <h1>
                        Kerja rapi.
                        <br />
                        <em>Layanan berarti.</em>
                    </h1>
                    <p>
                        Satukan data, tugas, dan kabar lembaga dalam satu tempat
                        yang mudah dipakai bersama.
                    </p>
                    <div className="hero-buttons">
                        <a
                            className="sh-button sh-button-primary"
                            href="#kontak"
                        >
                            Ceritakan kebutuhan Anda{" "}
                            <ArrowUpRight size={17} strokeWidth={1.8} />
                        </a>
                        <a
                            className="sh-button sh-button-outline"
                            href="#manfaat"
                        >
                            Lihat cara kerjanya{" "}
                            <ArrowDown size={17} strokeWidth={1.8} />
                        </a>
                    </div>
                </div>
            </section>
            <section id="manfaat" className="home-section benefits">
                <div className="section-heading benefits-heading">
                    <span className="sh-badge sh-badge-muted">
                        Kenapa Pesantren Online
                    </span>
                    <h2>
                        Kerja pengurus
                        <br />
                        <em>jadi lebih ringan.</em>
                    </h2>
                    <p id="landing-video-summary">
                        Data lebih rapi, tugas lebih jelas, dan kabar lebih
                        mudah dibagikan.
                    </p>
                </div>
                <div id="video" className="benefit-video sh-card">
                    <video
                        controls
                        playsInline
                        aria-describedby="landing-video-summary"
                        preload="none"
                        poster="/images/landing/pesantren-online-video-thumbnail.png"
                    >
                        <source
                            src="/images/landing/Introduction Pesantren Online.mp4"
                            type="video/mp4"
                        />
                    </video>
                </div>
                <div className="benefit-grid">
                    {benefits.map(([num, title, text]) => (
                        <article className="sh-card benefit-card" key={num}>
                            <span className="card-number">{num}</span>
                            <h3>{title}</h3>
                            <p>{text}</p>
                            <a href="#kontak">
                                Pelajari selengkapnya{" "}
                                <ArrowUpRight size={17} strokeWidth={1.8} />
                            </a>
                        </article>
                    ))}
                </div>
            </section>
            <section id="konteks" className="home-section context-section">
                <div className="section-heading">
                    <span className="sh-badge sh-badge-muted">Untuk siapa</span>
                    <h2>
                        Satu fondasi untuk
                        <br />
                        <em>banyak ikhtiar.</em>
                    </h2>
                    <p>
                        Setiap lembaga punya cara melayani yang berbeda.
                        Pesantren Online membantu menata pekerjaan tanpa
                        menghapus kekhasan lembaga.
                    </p>
                </div>
                <div className="context-grid">
                    {contexts.map(([icon, title, text]) => (
                        <a
                            href="/jelajahi-platform#ruang"
                            className="sh-card context-card"
                            key={title}
                        >
                            <Image
                                src={`/images/icon-lembaga/${icon}`}
                                alt=""
                                width={66}
                                height={66}
                            />
                            <div>
                                <h3>{title}</h3>
                                <p>{text}</p>
                            </div>
                            <ArrowUpRight size={17} strokeWidth={1.8} />
                        </a>
                    ))}
                </div>
            </section>
            <section id="cara" className="process-section">
                <div className="home-section process-layout">
                    <div className="section-heading">
                        <span className="sh-badge sh-badge-light">
                            Cara mulai
                        </span>
                        <h2>
                            Mulai sekarang.
                            <br />
                            <em>Rapikan bertahap.</em>
                        </h2>
                        <p>
                            Tidak perlu mengubah semuanya sekaligus. Pilih satu
                            pekerjaan yang ingin dibuat lebih mudah, lalu
                            lanjutkan saat tim sudah siap.
                        </p>
                    </div>
                    <div className="process-list">
                        <article>
                            <span>01</span>
                            <div>
                                <h3>Pilih pekerjaan yang ingin dirapikan</h3>
                                <p>
                                    Ceritakan pekerjaan yang paling banyak
                                    menyita waktu.
                                </p>
                            </div>
                        </article>
                        <article>
                            <span>02</span>
                            <div>
                                <h3>Atur tempat dan tugasnya</h3>
                                <p>
                                    Susun bagian lembaga dan tugas agar semua
                                    orang tahu perannya.
                                </p>
                            </div>
                        </article>
                        <article>
                            <span>03</span>
                            <div>
                                <h3>Tambah saat sudah siap</h3>
                                <p>
                                    Mulai dari yang dibutuhkan, lalu tambahkan
                                    bagian lain.
                                </p>
                            </div>
                        </article>
                    </div>
                </div>
            </section>
            <section id="faq" className="home-section faq-section">
                <div className="section-heading">
                    <span className="sh-badge sh-badge-muted">
                        Pertanyaan umum
                    </span>
                    <h2>
                        Yang biasanya
                        <br />
                        <em>ditanyakan.</em>
                    </h2>
                </div>
                <div className="faq-list">
                    {faqs.map(([question, answer]) => (
                        <details className="sh-card" key={question}>
                            <summary>
                                {question}
                                <Plus size={18} strokeWidth={1.8} />
                            </summary>
                            <p>{answer}</p>
                        </details>
                    ))}
                </div>
            </section>
            <div
                id="central-news"
                suppressHydrationWarning
                dangerouslySetInnerHTML={{ __html: "" }}
            />
            <section id="kontak" className="contact-section">
                <div>
                    <span className="sh-badge sh-badge-dark">
                        Langkah pertama
                    </span>
                    <h2>
                        Ceritakan kebutuhan Anda.
                        <br />
                        <em>Kami bantu mulai.</em>
                    </h2>
                    <p>
                        Ceritakan pekerjaan yang ingin dibuat lebih rapi. Kami
                        bantu memilih langkah awal yang sesuai dengan kondisi
                        dan kesiapan tim Anda.
                    </p>
                </div>
                <a className="sh-button sh-button-white" href="/daftar">
                    Mulai percakapan{" "}
                    <ArrowUpRight size={17} strokeWidth={1.8} />
                </a>
            </section>
            <footer className="reference-footer">
                <div className="reference-footer-main">
                    <div className="reference-footer-brand">
                        <Image
                            src="/logo/logo-icon.png"
                            alt="Pesantren Online"
                            width={58}
                            height={58}
                        />
                        <p>
                            Platform dan pendamping digital untuk
                            <br />
                            pesantren serta lembaga Islam dan sosial.
                        </p>
                        <a href="mailto:admin@pesantren.online">
                            admin@pesantren.online
                        </a>
                    </div>
                    <div className="reference-footer-links">
                        <div>
                            <a href="#manfaat">Platform</a>
                            <a href="/keamanan-privasi">Keamanan & privasi</a>
                            <a href="#kontak">Konsultasikan kebutuhan</a>
                        </div>
                        <div>
                            <a href="#konteks">Untuk siapa</a>
                            <a href="#cara">Cara mulai</a>
                            <a href="#faq">Tanya jawab</a>
                        </div>
                    </div>
                    <div className="reference-social">
                        <a href="/blog" aria-label="Blog pusat">
                            <ArrowUpRight size={18} />
                        </a>
                    </div>
                </div>
                <div className="reference-footer-bottom">
                    <small>
                        © {new Date().getFullYear()} pesantren.online. Semua
                        hak dilindungi.
                    </small>
                    <div>
                        <a href="/syarat-layanan">Ketentuan</a>
                        <a href="/privasi">Privasi</a>
                    </div>
                </div>
            </footer>
            <div
                id="central-assistant"
                suppressHydrationWarning
                dangerouslySetInnerHTML={{ __html: "" }}
            />
        </main>
    );
}
