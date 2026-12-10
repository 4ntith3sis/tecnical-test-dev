"use client";

import Image from "next/image";
import { useState } from "react";

const tones = ["from-[#ddd5c7] to-[#a68d70]", "from-[#d7d8d2] to-[#8a9085]", "from-[#e2d8c9] to-[#b99872]", "from-[#d7d4cd] to-[#8f8980]"];

export function ProductVisual({ src, alt, name, priority = false, className = "" }: { src: string | null; alt: string; name: string; priority?: boolean; className?: string }) {
  const [failed,setFailed]=useState(false);
  if (!src || failed) return <div className={`relative grid h-full w-full place-items-center overflow-hidden bg-gradient-to-br ${tones[(name.length||0)%tones.length]} ${className}`}><div className="absolute h-[56%] w-[66%] rotate-[-8deg] rounded-2xl border border-white/40 bg-white/30 shadow-[0_25px_50px_-20px_rgba(55,45,35,.5)]"/><div className="absolute bottom-[17%] right-[16%] h-[31%] w-[27%] rounded-lg border border-white/30 bg-stone-800/15 shadow-xl"/><span className="absolute bottom-4 left-4 max-w-[70%] text-[9px] font-medium uppercase tracking-[.17em] text-stone-800/65">{name}</span></div>;
  return <Image src={src} alt={alt} fill unoptimized sizes="(max-width: 640px) 48vw, (max-width: 1024px) 30vw, 24vw" priority={priority} className={`object-cover transition duration-500 group-hover:scale-[1.035] ${className}`} onError={()=>setFailed(true)}/>;
}
