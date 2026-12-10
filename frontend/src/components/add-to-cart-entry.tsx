"use client";
export function AddToCartEntry({available}:{available:boolean}) {
 return <div><button type="button" disabled className="w-full rounded-full bg-stone-900 px-6 py-4 text-xs font-semibold tracking-wide text-white opacity-60 disabled:cursor-not-allowed">{available?"Add to bag — coming soon":"Currently unavailable"}</button><p className="mt-2 text-center text-[10px] text-stone-500">Shopping bag functionality is coming in a future update.</p></div>;
}
