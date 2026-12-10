"use client";

import {createContext,useCallback,useContext,useEffect,useMemo,useState} from "react";
import {addCartItem,fetchCart,removeCartItem,updateCartItem,type Cart,ApiError} from "@/lib/api";

type CartContextValue={cart:Cart;loading:boolean;error:string;refresh:()=>Promise<void>;clear:()=>void;add:(productId:string,quantity?:number,variantId?:string)=>Promise<void>;update:(itemId:string,quantity:number)=>Promise<void>;remove:(itemId:string)=>Promise<void>};
const empty:Cart={id:null,items:[],total_quantity:0,subtotal:"0.00",total:"0.00",expires_at:null};
const CartContext=createContext<CartContextValue|null>(null);

export function CartProvider({children}:{children:React.ReactNode}){
 const [cart,setCart]=useState<Cart>(empty),[loading,setLoading]=useState(true),[error,setError]=useState("");
 const refresh=useCallback(async()=>{try{const result=await fetchCart();setCart(result.data);setError("");}catch(e){setError(e instanceof Error?e.message:"Unable to load your cart.");}finally{setLoading(false);}},[]);
 const clear=useCallback(()=>{setCart(empty);setError("");setLoading(false);},[]);
 useEffect(()=>{void refresh();},[refresh]);
 const add=useCallback(async(id:string,qty=1,variant?:string)=>{const r=await addCartItem(id,qty,variant);setCart(r.data);setError("");},[]);
 const update=useCallback(async(id:string,qty:number)=>{const r=await updateCartItem(id,qty);setCart(r.data);setError("");},[]);
 const remove=useCallback(async(id:string)=>{const r=await removeCartItem(id);setCart(r.data);setError("");},[]);
  const value=useMemo(()=>({cart,loading,error,refresh,clear,add,update,remove}),[cart,loading,error,refresh,clear,add,update,remove]);
 return <CartContext.Provider value={value}>{children}</CartContext.Provider>;
}
export function useCart(){const value=useContext(CartContext);if(!value)throw new Error("useCart must be used inside CartProvider");return value;}

export function CartFeedback({message}:{message:string}){return message?<p role="status" aria-live="polite" className="mt-2 text-xs text-emerald-800">{message}</p>:null;}
export function cartErrorMessage(error:unknown){if(error instanceof ApiError)return error.message;return error instanceof Error?error.message:"Something went wrong. Please try again.";}
