import type { Metadata } from "next";
import Link from "next/link";
import { CartPageClient } from "@/components/cart-page-client";
export const metadata:Metadata={title:"Shopping bag",description:"Your Deskora shopping bag."};
export default function CartPage(){void Link;return <CartPageClient/>;}
