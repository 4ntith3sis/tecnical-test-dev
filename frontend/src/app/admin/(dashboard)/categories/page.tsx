"use client";
import { AdminSelect } from "@/components/admin-select";
import Link from "next/link";
import { useEffect, useState } from "react";
import { Suspense } from "react";
import { adminFetch, type AdminCategory, type ApiPage } from "@/lib/admin-api";

export default function CategoriesPage() {
 return <Suspense fallback={<p className="p-6 text-stone-500">Loading categories…</p>}><CategoriesContent /></Suspense>;
}

function CategoriesContent() {
 const [items,setItems]=useState<AdminCategory[]>([]);const [search,setSearch]=useState("");const [status,setStatus]=useState("");const [token,setToken]=useState("");const [error,setError]=useState("");const [busy,setBusy]=useState(true);
 async function load(t:string){setBusy(true);try{const q=new URLSearchParams({search,per_page:"50",sort:"name",direction:"asc"});if(status)q.set("status",status);const res=await adminFetch<ApiPage<AdminCategory>>(`/admin/categories?${q}`,t);setItems(res.data);setError("");}catch(e){setError(e instanceof Error?e.message:"Unable to load categories");}finally{setBusy(false);}}
  useEffect(()=>{const t=sessionStorage.getItem("deskora_admin_token");if(!t){window.location.replace("/admin/login");return;}setToken(t);void load(t);
  },[search,status]);
 async function remove(id:string){if(!confirm("Delete this category? Categories assigned to products cannot be deleted."))return;try{await adminFetch(`/admin/categories/${id}`,token,{method:"DELETE"});await load(token);}catch(e){alert(e instanceof Error?e.message:"Unable to delete category");}}
 return <section><div className="flex flex-wrap items-end justify-between gap-4"><div><p className="text-sm font-medium text-amber-800">CATALOG</p><h1 className="mt-1 text-3xl font-semibold">Categories</h1><p className="mt-2 text-sm text-stone-500">Organize products for your workspace catalog.</p></div><Link href="/admin/categories/create" className="rounded-lg bg-stone-900 px-4 py-2.5 text-sm font-medium text-white">Add category</Link></div>
 <div className="mt-8 rounded-xl border border-stone-200 bg-white"><div className="flex flex-wrap gap-3 border-b border-stone-200 p-4"><input value={search} onChange={e=>setSearch(e.target.value)} placeholder="Search categories…" className="w-full max-w-sm rounded-lg border border-stone-300 px-3 py-2 text-sm"/><AdminSelect value={status} onChange={e=>setStatus(e.target.value)} className="rounded-lg border border-stone-300 px-3 py-2 text-sm"><option value="">All statuses</option><option value="true">Active</option><option value="false">Inactive</option></AdminSelect></div>
 {error?<p role="alert" className="p-8 text-sm text-red-700">{error}</p>:<div className="overflow-x-auto"><table className="w-full min-w-[700px] text-left text-sm"><thead className="bg-stone-50 text-xs uppercase text-stone-500"><tr>{["Category","Slug","Products","Status","Created",""].map(x=><th key={x} className="px-4 py-3 font-medium">{x}</th>)}</tr></thead><tbody className="divide-y divide-stone-100">{busy?<tr><td colSpan={6} className="p-10 text-center text-stone-500">Loading categories…</td></tr>:items.length===0?<tr><td colSpan={6} className="p-10 text-center text-stone-500">No categories found.</td></tr>:items.map(c=><tr key={c.id}><td className="px-4 py-4 font-medium">{c.name}</td><td className="px-4 py-4 text-stone-500">{c.slug}</td><td className="px-4 py-4">{c.products_count??0}</td><td className="px-4 py-4"><span className={`rounded-full px-2.5 py-1 text-xs ${c.is_active?"bg-emerald-50 text-emerald-700":"bg-stone-100 text-stone-600"}`}>{c.is_active?"Active":"Inactive"}</span></td><td className="px-4 py-4 text-stone-500">{new Date(c.created_at).toLocaleDateString()}</td><td className="px-4 py-4"><div className="flex gap-3"><Link href={`/admin/categories/${c.id}/edit`} className="text-amber-800 hover:underline">Edit</Link><button onClick={()=>void remove(c.id)} className="text-red-700 hover:underline">Delete</button></div></td></tr>)}</tbody></table></div>}</div>
 </section>;
}
