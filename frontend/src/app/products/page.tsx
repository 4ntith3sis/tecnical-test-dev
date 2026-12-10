import type { Metadata } from "next";
import { CatalogView } from "@/components/catalog-view";

export const metadata: Metadata = { title: "Shop all workspace essentials", description: "Explore the Deskora collection of workspace essentials and desk accessories." };
export default function ProductsPage({ searchParams }: { searchParams: Promise<Record<string,string|string[]|undefined>> }) { return <CatalogView searchParams={searchParams}/>; }
