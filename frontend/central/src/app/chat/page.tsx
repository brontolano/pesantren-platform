import CentralChat from "../../components/CentralChat";

export default function PublicChatPage() {
  return (
    <main className="home-shell central-info-page" style={{ minHeight: "100vh" }}>
      <section className="central-info-content" style={{ maxWidth: 900, margin: "0 auto", padding: "64px 24px" }}>
        <a href="/">← Kembali ke Pesantren.Online</a>
        <p className="dashboard-eyebrow" style={{ marginTop: 36 }}>LAYANAN PELANGGAN PESANTREN.ONLINE</p>
        <h1>Live Chat AI</h1>
        <p>Tanyakan manfaat platform, rekomendasi modul, atau langkah pendaftaran. Jangan kirim data santri, kata sandi, atau rahasia lembaga.</p>
        <div style={{ marginTop: 28 }}><CentralChat /></div>
      </section>
    </main>
  );
}
