import Link from "next/link";
import { ProductCard } from "@/components/product-card";
import type { Product } from "@/lib/api";

export function ProductGrid({ products }: { products: Product[] }) {
  if (!products.length) return <div className="rounded-2xl border border-dashed border-stone-300 bg-white/60 px-6 py-16 text-center"><span className="text-2xl">⌕</span><h2 className="mt-3 text-lg font-medium text-stone-800">Nothing here just yet</h2><p className="mx-auto mt-2 max-w-sm text-sm leading-6 text-stone-500">Try another search or explore the full collection of workspace essentials.</p><Link href="/products" className="mt-5 inline-flex rounded-full bg-stone-900 px-5 py-2.5 text-xs font-medium text-white hover:bg-amber-900">Browse all products</Link></div>;
  return <div className="grid grid-cols-2 gap-x-4 gap-y-9 sm:gap-x-6 sm:gap-y-11 lg:grid-cols-3 xl:grid-cols-4">{products.map(p=><ProductCard key={p.id} product={p}/>)}</div>;
}
