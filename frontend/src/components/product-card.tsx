import Link from "next/link";
import { imageUrl, type Product } from "@/lib/api";
import { ProductVisual } from "@/components/product-visual";

export function formatPrice(value: string | number) {
  return new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", maximumFractionDigits: 0 }).format(Number(value));
}

export function ProductCard({ product }: { product: Product }) {
  const image = imageUrl(product.images?.[0]?.image_path);
  const discounted = (product.discount_percentage ?? 0) > 0;
  return <article className="group min-w-0 rounded-2xl border border-stone-200/90 bg-white p-2.5 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-stone-300 hover:shadow-md sm:p-3.5"><Link href={`/products/${product.slug}`} className="block rounded-xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-800">
    <div className="relative aspect-[4/4.7] overflow-hidden rounded-xl bg-[#efeee9]"><ProductVisual src={image} alt={product.images?.[0]?.alt_text || product.name} name={product.name}/>{discounted && <span className="absolute left-3 top-3 rounded-full bg-white/90 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-red-700">-{product.discount_percentage}%</span>}</div>
    <div className="flex min-h-[126px] flex-col pt-3.5"><p className="text-[10px] font-medium uppercase tracking-[.15em] text-stone-500">{product.category?.name}</p><h3 className="mt-1.5 line-clamp-2 text-sm font-medium leading-5 text-stone-900 group-hover:text-amber-900 sm:text-[15px]">{product.name}</h3><div className="mt-2 flex flex-wrap items-baseline gap-x-2"><span className={`text-sm font-semibold ${discounted?"text-red-700":"text-stone-900"}`}>{formatPrice(product.price)}</span>{discounted && <del className="text-xs text-stone-400">{formatPrice(product.original_price ?? Number(product.price)/(1-(product.discount_percentage??0)/100))}</del>}{!discounted&&Number(product.compare_at_price)>Number(product.price)&&<del className="text-xs text-stone-400">{formatPrice(product.compare_at_price!)}</del>}</div><p className={`text-[10px] text-stone-500 ${product.available?"mt-auto pt-2":"mt-1"}`}>{!product.available?"Out of stock":""}</p>
    </div></Link><div className="mt-2"><Link href={`/products/${product.slug}`} className="flex min-h-[42px] w-full items-center justify-center rounded-full border border-stone-300 bg-white px-4 py-3 text-center text-xs font-semibold text-stone-800 transition hover:border-stone-500 hover:bg-stone-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-800">Product details</Link></div></article>;
}
