import type { Metadata } from "next";
import "./styles/globals.css";

export const metadata: Metadata = {
    title: "Custom Lead Capture Form",
    description: "Custom lead capture form with WordPress API integration."
};

export default function RootLayout({children,}: Readonly<{children: React.ReactNode;}>) {
    return (
        <html lang="en">
            <body>{children}</body>
        </html>
    );
}
