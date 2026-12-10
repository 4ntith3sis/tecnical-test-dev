import { Suspense } from "react";
import { getCategories,getProducts,type Category } from "@/lib/api";
import { CatalogControls } from "@/components/catalog-controls";
import { ProductGrid } from "@/components/product-grid";
import { Pagination } from "@/components/pagination";

export async function CatalogView({ searchParams, categorySlug }: { searchParams: Promise<Record<string,string|string[]|undefined>>; categorySlug?: string }) {
  const params=await searchParams;
  const category=typeof params.category==="string"?params.category:(categorySlug??"");
  const query=new URLSearchParams();
  for(const key of ["search","sort","direction","page","per_page"])if(typeof params[key]==="string")query.set(key,params[key] as string);
  if(category)query.set("category",category);
  const [categoriesResult,productsResult]=await Promise.allSettled([getCategories(),getProducts(query)]);
  const categories=categoriesResult.status==="fulfilled"?categoriesResult.value.data:[];
  const selected=categories.find(c=>c.slug===category);
  const products=productsResult.status==="fulfilled"?productsResult.value.data:[];
  const meta=productsResult.status==="fulfilled"?productsResult.value.meta:null;
  const error=productsResult.status==="rejected";
  return <><section className="mx-auto max-w-[1440px] px-5 pb-20 pt-12 sm:px-8 sm:pt-16 lg:px-12"><div className="mb-9"><p className="eyebrow">{category?"Filter by category":"The Deskora collection"}</p><h1 className="mt-3 text-3xl font-medium tracking-[-.045em] text-stone-900 sm:text-4xl">{selected?.name??"Workspace essentials"}</h1><p className="mt-3 max-w-2xl text-sm leading-6 text-stone-500">Browse the collection and narrow products by category, search, and price.</p></div>
  {categoriesResult.status==="rejected"&&<div role="status" className="mb-5 rounded-xl bg-amber-50 p-4 text-sm text-amber-900">Category navigation is temporarily unavailable.</div>}
  <Suspense fallback={<div className="mb-7 h-24 animate-pulse rounded-xl bg-stone-100"/>}><CatalogControls categories={categories} selectedCategory={category}/></Suspense>
   {error?<div role="alert" className="rounded-2xl border border-red-200 bg-red-50 p-8 text-center"><h2 className="font-medium text-red-900">We couldn’t load the collection</h2><p className="mt-2 text-sm text-red-800">The catalog service may be temporarily unavailable. Please try again.</p><a className="mt-4 inline-block text-sm underline" href={`/products${category?`?category=${encodeURIComponent(category)}`:""}`}>Try again</a></div>:<><div className="mb-4 flex justify-between text-xs text-stone-500"><span>{meta?.total??0} {meta?.total===1?"piece":"pieces"}</span>{params.search&&typeof params.search==="string"&&<span>Results for “{params.search}”</span>}</div><ProductGrid products={products}/>{meta&&<Suspense><Pagination currentPage={meta.current_page} lastPage={meta.last_page}/></Suspense>}</>}
  </section></>;
}
