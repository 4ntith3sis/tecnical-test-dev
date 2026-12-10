export type ApiPage<T> = { success: boolean; message: string; data: T[]; meta?: { current_page: number; last_page: number; per_page: number; total: number } };
const base = process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api";

export async function adminFetch<T>(path: string, token: string, init: RequestInit = {}): Promise<T> {
  const response = await fetch(`${base}${path}`, {
    ...init,
    headers: { Accept: "application/json", Authorization: `Bearer ${token}`, ...(init.body instanceof FormData ? {} : { "Content-Type": "application/json" }), ...init.headers },
    cache: "no-store",
  });
  const payload = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error(payload.message ?? `Request failed (${response.status})`);
  return payload as T;
}

export type AdminCategory = { id: string; name: string; slug: string; description: string | null; image: string | null; is_active: boolean; products_count?: number; created_at: string };
export type AdminProduct = { id: string; name: string; slug: string; sku: string; price: string; discount_percentage?: number; description: string | null; is_active: boolean; category: AdminCategory; images: { id: string; image_path: string; url: string; sort_order: number }[]; inventory: { id: string; quantity: number } | null; created_at: string };
