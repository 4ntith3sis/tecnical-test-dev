import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { ApiError,getProduct,getProducts,type Product } from "@/lib/api";
import { ProductGallery } from "@/components/product-gallery";
import { ProductGrid } from "@/components/product-grid";
import { ProductPurchasePanel } from "@/components/product-purchase-panel";

export async function generateMetadata({params}:{params:Promise<{slug:string}>}):Promise<Metadata>{
 const {slug}=await params;
 try {const {data:p}=await getProduct(slug);return {title:p.name,description:p.description?.slice(0,155)||`${p.name} — ${p.category.name} from Deskora Workspace Essentials.`,alternates:{canonical:`/products/${p.slug}`},openGraph:{title:p.name,description:p.description??undefined,images:p.images[0]?[{url:`/storage/${p.images[0].image_path}`}]:[]}};}catch{return {title:"Product not found"};}
}
export default async function ProductPage({params}:{params:Promise<{slug:string}>}){
 const {slug}=await params;
 let product: Product;
 try{product=(await getProduct(slug)).data;}catch(error){if(error instanceof ApiError&&error.status===404)notFound();return <main className="mx-auto max-w-5xl px-5 py-24 text-center"><h1 className="text-2xl font-medium">Product details are temporarily unavailable</h1><p className="mt-3 text-sm text-stone-500">Please try again in a little while.</p><Link className="mt-6 inline-block underline" href="/products">Back to products</Link></main>;}
 const variants=(product.variants??[]).filter(v=>v.is_active);
 let related: Product[]=[];
 try{related=(await getProducts(new URLSearchParams({category:product.category.slug,per_page:"4",sort:"created_at",direction:"desc"}))).data.filter(p=>p.id!==product.id);}catch{/* Related products are optional. */}
 return <main className="mx-auto max-w-[1440px] px-5 pb-10 pt-8 sm:px-8 lg:px-12"><nav aria-label="Breadcrumb" className="mb-7 flex flex-wrap items-center gap-2 text-[11px] text-stone-500"><Link href="/" className="hover:text-stone-900">Home</Link><span>/</span><Link href="/products" className="hover:text-stone-900">Shop</Link><span>/</span><Link href={`/products?category=${encodeURIComponent(product.category.slug)}`} className="hover:text-stone-900">{product.category.name}</Link><span>/</span><span className="text-stone-800">{product.name}</span></nav>
   <section className="grid min-w-0 gap-9 lg:grid-cols-[1.08fr_.92fr] lg:gap-16"><ProductGallery images={product.images} name={product.name}/><div className="min-w-0"><p className="eyebrow">{product.category.name}</p><h1 className="mt-3 text-3xl font-medium leading-tight tracking-[-.045em] sm:text-4xl">{product.name}</h1><p className={`mt-3 text-xs ${product.available?"text-emerald-800":"text-stone-500"}`}>{product.available?`Available · ${product.stock_quantity??0} in stock`:"Currently out of stock · 0 in stock"}</p><div className="my-7 h-px bg-stone-200"/><div className="prose prose-sm max-w-none text-sm leading-7 text-stone-600">{product.description?<p className="whitespace-pre-line">{product.description}</p>:<p>Thoughtfully selected for your workspace.</p>}</div>
   <ProductPurchasePanel productId={product.id} variants={variants} price={product.price} available={product.available} stockQuantity={product.stock_quantity??1} discountPercentage={product.discount_percentage??0} originalPrice={product.original_price}/><p className="mt-5 text-[10px] leading-5 text-stone-400">SKU {product.sku} · No customer account required.</p></div></section>
 {related.length>0&&<section className="mt-20 border-t border-stone-200 pt-12"><p className="eyebrow">Complete your setup</p><h2 className="section-title">More from {product.category.name}</h2><div className="mt-7"><ProductGrid products={related}/></div></section>}
 </main>;
}
