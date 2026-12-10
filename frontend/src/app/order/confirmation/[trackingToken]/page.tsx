import type {Metadata} from "next";
import {OrderTrackingClient} from "@/components/order-tracking-client";
export const metadata:Metadata={title:"Order confirmation"};
export default async function ConfirmationPage({params}:{params:Promise<{trackingToken:string}>}){const {trackingToken}=await params;return <OrderTrackingClient token={trackingToken} confirmation/>;}
