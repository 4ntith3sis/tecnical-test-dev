"use client";

import {useState} from "react";
import {useCart,cartErrorMessage} from "@/components/cart-provider";

export function AddToCartButton({productId,variantId,available,maxQuantity=1,label="Add to bag"}:{productId:string;variantId?:string;available:boolean;maxQuantity?:number;label?:string}){
 const {add}=useCart();const [busy,setBusy]=useState(false),[message,setMessage]=useState(""),[quantity,setQuantity]=useState(1);
 async function submit(){setBusy(true);setMessage("");try{await add(productId,quantity,variantId);setMessage(quantity===1?"Added to your bag.":`${quantity} items added to your bag.`);}catch(e){setMessage(cartErrorMessage(e));}finally{setBusy(false);}}
 return <div><div className="mb-3 flex items-center justify-between"><span className="text-xs font-medium text-stone-700">Quantity</span><div className="inline-flex items-center rounded-full border border-stone-300"><button type="button" aria-label="Decrease quantity" disabled={quantity<=1||busy} onClick={()=>setQuantity(q=>Math.max(1,q-1))} className="h-10 w-10 text-lg disabled:opacity-30">−</button><span aria-live="polite" className="min-w-8 text-center text-xs">{quantity}</span><button type="button" aria-label="Increase quantity" disabled={quantity>=maxQuantity||busy} onClick={()=>setQuantity(q=>Math.min(maxQuantity,q+1))} className="h-10 w-10 text-lg disabled:opacity-30">+</button></div></div><button type="button" disabled={!available||busy} onClick={()=>void submit()} className="w-full rounded-full bg-stone-900 px-6 py-4 text-xs font-semibold tracking-wide text-white transition hover:bg-amber-900 disabled:cursor-not-allowed disabled:opacity-50">{busy?"Adding…":available?label:"Currently unavailable"}</button>{message&&<p role="status" aria-live="polite" className={`mt-2 text-center text-xs ${message.includes("added to your bag")?"text-emerald-800":"text-red-700"}`}>{message}</p>}</div>;
}
