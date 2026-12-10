import type { Metadata } from "next";
import { AppShell } from "@/components/app-shell";
import { ApiError, getCategories, type Category } from "@/lib/api";
import "./globals.css";

export const metadata: Metadata = {
  metadataBase: new URL(process.env.NEXT_PUBLIC_SITE_URL ?? "http://localhost:3001"),
  title: { default: "Deskora — Workspace Essentials & Accessories", template: "%s | Deskora" },
  description: "Thoughtfully selected workspace essentials designed to make your everyday work more comfortable, organized, and productive.",
};

export default async function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  let categories: Category[] = [];
  try { categories = (await getCategories()).data; } catch (error) { if (!(error instanceof ApiError)) throw error; }
  // Browser extensions may add attributes (e.g. `location`) to <body> before hydration.
  return <html lang="en"><body suppressHydrationWarning><AppShell categories={categories}>{children}</AppShell></body></html>;
}
