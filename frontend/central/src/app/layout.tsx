import type { Metadata } from "next";
import "./template.css";
import "./production.css";

export const metadata: Metadata = {
    title: "Pesantren Online · Kerja rapi. Layanan berarti.",
    description:
        "Satukan data, tugas, dan kabar lembaga Islam dalam satu tempat.",
    icons: { icon: "/logo/logo-icon.png" },
};

export default function RootLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    return (
        <html lang="id">
            <body>{children}</body>
        </html>
    );
}
