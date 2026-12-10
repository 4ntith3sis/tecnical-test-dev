import Link from "next/link";
export function StoreFooter() {
  return <footer className="mt-24 bg-[#24241f] text-stone-200"><div className="mx-auto grid max-w-[1440px] gap-10 px-5 py-14 sm:px-8 md:grid-cols-[1.5fr_1fr_1.3fr] lg:px-12">
    <div><Link href="/" className="text-2xl font-semibold tracking-[-.06em] text-white">deskora<span className="text-amber-400">.</span></Link><p className="mt-4 max-w-xs text-sm leading-6 text-stone-400">Workspace essentials and accessories, thoughtfully selected for better everyday work.</p><p className="mt-4 text-xs tracking-wide text-stone-500">Make Your Workspace Better.</p></div>
    <div><h2 className="text-xs font-semibold uppercase tracking-[.16em] text-stone-300">Explore</h2><div className="mt-4 grid gap-3 text-sm text-stone-400"><Link className="hover:text-white" href="/">Home</Link><Link className="hover:text-white" href="/products">Shop all</Link><Link className="hover:text-white" href="/cart">Shopping bag</Link></div></div>
  </div><div className="border-t border-white/10"><div className="mx-auto max-w-[1440px] px-5 py-5 text-xs text-stone-500 sm:px-8 lg:px-12">© {new Date().getFullYear()} Deskora. Workspace Essentials & Accessories.</div></div></footer>;
}
