"use client";

import type { SelectHTMLAttributes } from "react";

export function AdminSelect({ className = "", children, ...props }: SelectHTMLAttributes<HTMLSelectElement>) {
  return <span className="relative inline-flex max-w-full items-center">
    <select {...props} className={`appearance-none rounded-lg border border-stone-300 bg-white py-2 pl-3 pr-9 text-sm text-stone-800 shadow-sm outline-none transition-colors hover:border-stone-400 focus:border-amber-800 focus:ring-2 focus:ring-amber-800/10 disabled:cursor-not-allowed disabled:bg-stone-50 ${className}`}>
      {children}
    </select>
    <svg aria-hidden="true" viewBox="0 0 16 16" fill="none" className="pointer-events-none absolute right-3 h-4 w-4 text-stone-500">
      <path d="m4.5 6.25 3.5 3.5 3.5-3.5" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" />
    </svg>
  </span>;
}
