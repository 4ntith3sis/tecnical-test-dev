"use client";

import { usePathname } from "next/navigation";
import { CartProvider } from "@/components/cart-provider";
import { StoreHeader } from "@/components/store-header";
import { StoreFooter } from "@/components/store-footer";
import type { Category } from "@/lib/api";

export function AppShell({ children, categories }: { children: React.ReactNode; categories: Category[] }) {
  const pathname = usePathname() ?? "";

  if (pathname === "/admin" || pathname.startsWith("/admin/")) return <>{children}</>;

  return <CartProvider><StoreHeader categories={categories} />{children}<StoreFooter /></CartProvider>;
}
