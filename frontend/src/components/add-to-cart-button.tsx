"use client";

import {useState} from "react";
import {useCart,cartErrorMessage} from "@/components/cart-provider";

export function AddToCartButton({productId,variantId,available,label="Add to bag"}:{productId:string;variantId?:string;available:boolean;label?:string}){
 const {add}=useCart();const [busy,setBusy]=useState(false),[message,setMessage]=useState("");
 async function submit(){setBusy(true);setMessage("");try{await add(productId,1,variantId);setMessage("Added to your bag.");}catch(e){setMessage(cartErrorMessage(e));}finally{setBusy(false);}}
 return <div><button type="button" disabled={!available||busy} onClick={()=>void submit()} className="w-full rounded-full bg-stone-900 px-6 py-4 text-xs font-semibold tracking-wide text-white transition hover:bg-amber-900 disabled:cursor-not-allowed disabled:opacity-50">{busy?"Adding…":available?label:"Currently unavailable"}</button>{message&&<p role="status" aria-live="polite" className={`mt-2 text-center text-xs ${message.startsWith("Added")?"text-emerald-800":"text-red-700"}`}>{message}</p>}</div>;
}
