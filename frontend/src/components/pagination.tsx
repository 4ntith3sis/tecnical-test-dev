"use client";

import { usePathname,useRouter,useSearchParams } from "next/navigation";

export function Pagination({ currentPage,lastPage }: {currentPage:number;lastPage:number}) {
 const router=useRouter(), pathname=usePathname(), searchParams=useSearchParams();
 const query=searchParams?.toString()??"";
 if(lastPage<2)return null;
 function go(page:number){const p=new URLSearchParams(query);if(page<=1)p.delete("page");else p.set("page",String(page));router.push(`${pathname}${p.toString()?`?${p}`:""}`,{scroll:true});}
 return <nav aria-label="Pagination" className="mt-12 flex items-center justify-center gap-2"><button disabled={currentPage<=1} onClick={()=>go(currentPage-1)} className="rounded-full border border-stone-300 px-4 py-2 text-xs disabled:opacity-40">Previous</button>{Array.from({length:lastPage},(_,i)=>i+1).filter(n=>n===1||n===lastPage||Math.abs(n-currentPage)<=1).map((n,i,a)=><span className="contents" key={n}>{i>0&&a[i-1]!==n-1&&<span className="px-1 text-stone-400">…</span>}<button aria-current={n===currentPage?"page":undefined} onClick={()=>go(n)} className={`h-9 min-w-9 rounded-full text-xs ${n===currentPage?"bg-stone-900 text-white":"border border-stone-300 hover:bg-white"}`}>{n}</button></span>)}<button disabled={currentPage>=lastPage} onClick={()=>go(currentPage+1)} className="rounded-full border border-stone-300 px-4 py-2 text-xs disabled:opacity-40">Next</button></nav>;
}
