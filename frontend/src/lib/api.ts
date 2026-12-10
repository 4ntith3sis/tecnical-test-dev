import type { ApiResponse } from "@/types/api";
import type { HealthData } from "@/types/api";

const API_URL = process.env.INTERNAL_API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api";

export interface Category {
  id: string; name: string; slug: string; description: string | null; image: string | null;
  is_active?: boolean; products_count?: number;
}
export interface ProductImage { id: string; image_path: string; alt_text: string | null; sort_order: number; }
export interface ProductVariant {
  id: string; name?: string; sku?: string; attributes?: Record<string, string>; price?: string | null;
   is_active: boolean; available: boolean; stock_quantity?: number;
}
export interface Product {
  id: string; name: string; slug: string; sku: string; description: string | null;
   price: string; original_price?: string | null; discount_percentage?: number; compare_at_price: string | null; is_active: boolean; available: boolean; category: Category;
   images: ProductImage[]; variants?: ProductVariant[]; stock_quantity?: number;
}
export interface PageMeta { current_page: number; last_page: number; per_page: number; total: number; }
export interface Paginated<T> { success: boolean; message: string; data: T[]; meta: PageMeta; }
export interface CartItem { id:string; product_id:string; product_variant_id:string|null; product_name:string; product_slug:string|null; variant_name:string|null; image:string|null; sku:string|null; unit_price:string; quantity:number; subtotal:string; available:boolean; stock_quantity:number; quantity_exceeds_stock:boolean; price_changed:boolean; }
export interface Cart { id:string|null; items:CartItem[]; total_quantity:number; subtotal:string; total:string; expires_at:string|null; }
export interface CartResponse { success:boolean; message:string; data:Cart; }

export class ApiError extends Error {
  constructor(message: string, public readonly status?: number) { super(message); this.name = "ApiError"; }
}

async function get<T>(path: string, revalidate = 0): Promise<T> {
  let response: Response;
  try { response = await fetch(`${API_URL}${path}`, { next: { revalidate } }); }
  catch { throw new ApiError("Deskora catalog is temporarily unavailable."); }
  if (!response.ok) {
    let message = `Catalog request failed (${response.status}).`;
    try { message = (await response.json()).message ?? message; } catch { /* Keep safe fallback. */ }
    throw new ApiError(message, response.status);
  }
  return response.json() as Promise<T>;
}

// Categories are used in navigation and slugs must reflect recent admin changes immediately.
export const getCategories = () => get<ApiResponse<Category[]>>("/categories", 0);
export async function getHealth(): Promise<ApiResponse<HealthData>> {
  const response = await fetch(`${API_URL}/health`, { cache: "no-store" });
  if (!response.ok) throw new ApiError(`API request failed (${response.status})`, response.status);
  return response.json() as Promise<ApiResponse<HealthData>>;
}
export const getProducts = (params: URLSearchParams | string = "") => {
  const query = params instanceof URLSearchParams ? params.toString() : params;
  return get<Paginated<Product>>(`/products${query ? `?${query}` : ""}`, 0);
};
export const getProduct = (slug: string) => get<ApiResponse<Product>>(`/products/${encodeURIComponent(slug)}`, 0);
const cartRequest=async(path:string,init:RequestInit={}):Promise<CartResponse>=>{
  const url=`${process.env.NEXT_PUBLIC_API_URL??"http://localhost:8000/api"}${path}`;
  const response=await fetch(url,{...init,credentials:"include",headers:{Accept:"application/json","Content-Type":"application/json",...init.headers}});
  const body=await response.json();if(!response.ok)throw new ApiError(body.message??"Cart request failed.",response.status);return body as CartResponse;
};
export const fetchCart=()=>cartRequest("/cart");
export const addCartItem=(product_id:string,quantity=1,product_variant_id?:string)=>cartRequest("/cart/items",{method:"POST",body:JSON.stringify({product_id,quantity,...(product_variant_id?{product_variant_id}:{})})});
export const updateCartItem=(id:string,quantity:number)=>cartRequest(`/cart/items/${id}`,{method:"PATCH",body:JSON.stringify({quantity})});
export const removeCartItem=(id:string)=>cartRequest(`/cart/items/${id}`,{method:"DELETE"});
export const clearCart=()=>cartRequest("/cart/items",{method:"DELETE"});
export const imageUrl = (path: string | null | undefined): string | null => {
  if (!path) return null;
  if (/^https?:\/\//i.test(path)) return path;
  const origin = (process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api").replace(/\/api\/?$/, "");
  return `${origin}/storage/${path.replace(/^\//, "")}`;
};
