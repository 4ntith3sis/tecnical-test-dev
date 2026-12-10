import type { Metadata } from "next";
import { redirect } from "next/navigation";

export const metadata:Metadata={title:"Products",description:"Browse Deskora workspace products and filter by category."};
export default async function CategoryPage({params}:{params:Promise<{slug:string}>}){const {slug}=await params;redirect(`/products?category=${encodeURIComponent(slug)}`);}
