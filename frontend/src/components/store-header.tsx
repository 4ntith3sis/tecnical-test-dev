"use client";

import Link from "next/link";
import { useState } from "react";
import type { Category } from "@/lib/api";
import { useCart } from "@/components/cart-provider";

export function StoreHeader({ categories }: { categories: Category[] }) {
  const {cart}=useCart();
  const [menuOpen, setMenuOpen] = useState(false);
  const [search, setSearch] = useState("");
  function submit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const query = search.trim();
    window.location.href = query ? `/products?search=${encodeURIComponent(query)}` : "/products";
    setMenuOpen(false);
  }
  return <header className="sticky top-0 z-40 border-b border-stone-200/80 bg-[#fbfaf7]/95 backdrop-blur">
    <div className="mx-auto flex min-h-[64px] max-w-[1440px] items-center justify-between gap-2 px-3 py-2 sm:h-[74px] sm:gap-5 sm:px-8 lg:px-12">
      <Link href="/" className="shrink-0 text-[22px] font-semibold tracking-[-0.06em] text-stone-900" aria-label="Deskora home">deskora<span className="text-amber-700">.</span><span className="ml-2 hidden text-[9px] font-medium uppercase tracking-[.19em] text-stone-500 sm:inline">Workspace Essentials</span></Link>
      <nav className="hidden items-center gap-8 text-[13px] font-medium text-stone-600 md:flex" aria-label="Main navigation">
        <Link href="/" className="transition hover:text-amber-800">Home</Link><Link href="/products" className="transition hover:text-amber-800">Shop all</Link>
        <div className="group relative"><Link href="/products" className="inline-flex items-center gap-1.5 transition hover:text-amber-800">Categories <svg aria-hidden="true" viewBox="0 0 16 16" fill="none" className="h-3.5 w-3.5 text-stone-400 transition-transform duration-200 group-hover:rotate-180 group-focus-within:rotate-180"><path d="m4 6 4 4 4-4" stroke="currentColor" strokeWidth="1.4" strokeLinecap="round" strokeLinejoin="round"/></svg></Link>
          <div className="invisible absolute left-0 top-full w-60 translate-y-2 rounded-xl border border-stone-200 bg-white p-2 opacity-0 shadow-xl transition group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100">
            {categories.map(c => <Link key={c.id} href={`/products?category=${encodeURIComponent(c.slug)}`} className="block rounded-lg px-3 py-2.5 text-sm hover:bg-stone-50 hover:text-amber-800">{c.name}</Link>)}
            {!categories.length && <span className="block px-3 py-2 text-xs text-stone-500">No categories yet</span>}
          </div>
        </div>
      </nav>
      <div className="flex shrink-0 items-center gap-1 sm:gap-3">
        <form onSubmit={submit} role="search" className="group hidden h-9 items-center gap-2 rounded-full border border-transparent px-3 text-stone-500 transition-all duration-200 hover:border-stone-200 hover:bg-white/70 focus-within:border-amber-800/40 focus-within:bg-white focus-within:text-amber-900 focus-within:shadow-[0_0_0_3px_rgba(146,64,14,.08)] sm:flex"><label className="sr-only" htmlFor="store-search">Search products</label><svg aria-hidden="true" viewBox="0 0 20 20" fill="none" className="h-4 w-4 shrink-0 transition-colors group-focus-within:text-amber-800"><circle cx="8.8" cy="8.8" r="5.8" stroke="currentColor" strokeWidth="1.5"/><path d="m13.2 13.2 4 4" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round"/></svg><input data-nav-search id="store-search" value={search} onChange={e=>setSearch(e.target.value)} placeholder="Search products" className="w-24 bg-transparent py-2 text-xs text-stone-800 outline-none ring-0 placeholder:text-stone-400 transition-[width] duration-200 focus:w-32 focus:outline-none focus:ring-0 focus-visible:outline-none focus-visible:ring-0 md:w-28 md:focus:w-40 lg:w-32 lg:focus:w-44"/><button aria-label="Submit search" className="hidden text-xs font-medium text-amber-900 hover:text-amber-700 group-focus-within:inline">Search</button></form>
        <div className="group static">
          <Link href="/cart" className="relative flex rounded-full p-2 text-stone-800 hover:bg-stone-100" aria-label={`Shopping cart, ${cart.total_quantity} items`} aria-haspopup="true"><svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="1.5"><path d="M3 4h2l2.2 11h10.9l2-8H6"/><circle cx="9" cy="19" r="1"/><circle cx="17" cy="19" r="1"/></svg>{cart.total_quantity>0&&<span aria-live="polite" className="absolute -right-0.5 -top-0.5 grid h-4 min-w-4 place-items-center rounded-full bg-amber-800 px-1 text-[9px] text-white">{cart.total_quantity}</span>}</Link>
          <div className="invisible absolute left-0 right-0 top-full z-50 flex justify-end px-3 pt-2 opacity-0 transition duration-150 group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100 sm:px-8 lg:px-12">
            <div className="rounded-xl border border-stone-200 bg-white p-4 shadow-xl">
              <div className="mb-3 flex items-center justify-between"><p className="text-sm font-semibold text-stone-900">Your cart</p><span className="text-xs text-stone-500">{cart.total_quantity} {cart.total_quantity === 1 ? "item" : "items"}</span></div>
              {cart.items.length ? <>
                <ul className="max-h-64 divide-y divide-stone-100 overflow-y-auto">{cart.items.map(item => <li key={item.id} className="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0"><div className="min-w-0"><Link href={item.product_slug ? `/products/${item.product_slug}` : "/cart"} className="line-clamp-2 text-sm font-medium text-stone-800 hover:text-amber-800">{item.product_name}</Link>{item.variant_name && <p className="mt-0.5 text-xs text-stone-500">{item.variant_name}</p>}<p className="mt-1 text-xs text-stone-500">Qty {item.quantity}</p></div><span className="shrink-0 text-xs font-medium text-stone-800">{new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", maximumFractionDigits: 0 }).format(Number(item.subtotal))}</span></li>)}</ul>
                <div className="mt-3 flex items-center justify-between border-t border-stone-200 pt-3 text-sm"><span className="text-stone-600">Subtotal</span><span className="font-semibold text-stone-900">{new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", maximumFractionDigits: 0 }).format(Number(cart.subtotal))}</span></div>
                <Link href="/cart" className="mt-3 flex min-h-10 items-center justify-center rounded-full bg-stone-900 px-4 text-xs font-semibold text-white hover:bg-amber-900">View cart &amp; checkout</Link>
              </> : <><p className="py-3 text-sm text-stone-500">Your cart is empty.</p><Link href="/products" className="mt-1 flex min-h-10 items-center justify-center rounded-full border border-stone-300 px-4 text-xs font-semibold text-stone-800 hover:bg-stone-50">Explore products</Link></>}
            </div>
          </div>
        </div>
        <button className="rounded-md p-2 text-stone-800 md:hidden" aria-label={menuOpen?"Close menu":"Open menu"} aria-expanded={menuOpen} onClick={()=>setMenuOpen(!menuOpen)}><span className="text-xl leading-none">{menuOpen?"×":"☰"}</span></button>
      </div>
    </div>
    {menuOpen && <div className="border-t border-stone-200 bg-[#fbfaf7] px-5 pb-5 pt-3 md:hidden"><form onSubmit={submit} role="search" className="group mb-3 flex items-center gap-3 rounded-xl border border-stone-200 bg-white px-4 transition focus-within:border-amber-800/50 focus-within:shadow-[0_0_0_3px_rgba(146,64,14,.08)]"><label className="sr-only" htmlFor="mobile-search">Search products</label><svg aria-hidden="true" viewBox="0 0 20 20" fill="none" className="h-4 w-4 shrink-0 text-stone-400 group-focus-within:text-amber-800"><circle cx="8.8" cy="8.8" r="5.8" stroke="currentColor" strokeWidth="1.5"/><path d="m13.2 13.2 4 4" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round"/></svg><input data-nav-search id="mobile-search" value={search} onChange={e=>setSearch(e.target.value)} placeholder="Search products" className="w-full bg-transparent py-3 text-sm text-stone-800 outline-none ring-0 placeholder:text-stone-400 focus:outline-none focus:ring-0 focus-visible:outline-none focus-visible:ring-0"/><button aria-label="Submit search" className="text-xs font-medium text-amber-900">Search</button></form><Link onClick={()=>setMenuOpen(false)} className="block rounded-lg px-3 py-3 text-sm font-medium" href="/">Home</Link><Link onClick={()=>setMenuOpen(false)} className="block rounded-lg px-3 py-3 text-sm font-medium" href="/products">Shop all</Link><p className="px-3 pb-1 pt-3 text-[10px] font-semibold uppercase tracking-[.16em] text-stone-400">Categories</p>{categories.map(c=><Link key={c.id} onClick={()=>setMenuOpen(false)} className="block rounded-lg px-3 py-2.5 text-sm text-stone-600" href={`/products?category=${encodeURIComponent(c.slug)}`}>{c.name}</Link>)}</div>}
  </header>;
}
