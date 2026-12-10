"use client";

import { useState } from "react";
import type { ProductVariant } from "@/lib/api";
import { AddToCartButton } from "@/components/add-to-cart-button";
import { formatPrice } from "@/components/product-card";

export function ProductPurchasePanel({productId,variants,price,available,stockQuantity=1,discountPercentage=0,originalPrice}:{productId:string;variants:ProductVariant[];price:string;available:boolean;stockQuantity?:number;discountPercentage?:number;originalPrice?:string|null}) {
  const [selected,setSelected]=useState<string>("");
  const chosen=variants.find(v=>v.id===selected);
  const currentPrice=chosen?.price??price;
  const canBuy=variants.length?Boolean(chosen?.available):available;
  return <>
    {variants.length>0&&<fieldset className="mt-7"><legend className="text-xs font-semibold uppercase tracking-[.12em]">Choose an option</legend><div className="mt-3 flex flex-wrap gap-2">{variants.map(v=>{const label=v.name??(Object.values(v.attributes??{}).join(" / ")||v.sku||"Option");return <button type="button" key={v.id} disabled={!v.available} aria-pressed={selected===v.id} onClick={()=>setSelected(v.id)} className={`rounded-full border px-4 py-2 text-xs transition disabled:cursor-not-allowed disabled:opacity-40 ${selected===v.id?"border-stone-900 bg-stone-900 text-white":"border-stone-300 hover:border-stone-700"}`}>{label}{!v.available?" · Sold out":""}</button>;})}</div>{!selected&&<p className="mt-2 text-xs text-stone-500">Select an available option to continue.</p>}</fieldset>}
    <div className="mt-5 flex flex-wrap items-baseline gap-3"><span className="text-lg font-semibold">{formatPrice(currentPrice)}</span>{!chosen&&discountPercentage>0&&<><del className="text-sm text-stone-400">{formatPrice(originalPrice??Number(price)/(1-discountPercentage/100))}</del><span className="rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700">-{discountPercentage}%</span></>}</div>
     <div className="mt-5"><AddToCartButton productId={productId} variantId={chosen?.id} available={canBuy} maxQuantity={chosen?.stock_quantity??stockQuantity} /></div>
  </>;
}
