"use client";
import { useState } from "react";
import { ProductVisual } from "@/components/product-visual";
import { imageUrl,type ProductImage } from "@/lib/api";

export function ProductGallery({images,name}:{images:ProductImage[];name:string}) {
 const [selected,setSelected]=useState(0);
 return <div><div className="relative aspect-square overflow-hidden rounded-2xl bg-[#efeee9]"><ProductVisual src={imageUrl(images[selected]?.image_path)} alt={images[selected]?.alt_text||name} name={name} priority/></div>{images.length>1&&<div className="mt-3 flex gap-3 overflow-x-auto">{images.map((img,i)=><button key={img.id} onClick={()=>setSelected(i)} aria-label={`Show image ${i+1}`} aria-pressed={i===selected} className={`relative h-20 w-20 shrink-0 overflow-hidden rounded-lg bg-[#efeee9] ring-offset-2 focus-visible:outline focus-visible:outline-2 focus-visible:outline-amber-800 ${i===selected?"ring-2 ring-stone-900":""}`}><ProductVisual src={imageUrl(img.image_path)} alt={img.alt_text||name} name={name}/></button>)}</div>}</div>;
}
