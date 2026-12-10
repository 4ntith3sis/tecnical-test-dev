import type {Metadata} from "next";
import {CheckoutPageClient} from "@/components/checkout-page-client";
export const metadata:Metadata={title:"Checkout",description:"Complete your Deskora guest order."};
export default function CheckoutPage(){return <CheckoutPageClient/>;}
