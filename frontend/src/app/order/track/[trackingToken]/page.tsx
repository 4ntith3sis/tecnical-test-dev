import type {Metadata} from "next";
import {OrderTrackingClient} from "@/components/order-tracking-client";
export const metadata:Metadata={title:"Track your order"};
export default async function TrackingPage({params}:{params:Promise<{trackingToken:string}>}){const {trackingToken}=await params;return <OrderTrackingClient token={trackingToken}/>;}
