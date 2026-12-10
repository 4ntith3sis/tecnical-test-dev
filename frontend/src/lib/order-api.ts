import { ApiError, type Cart } from "@/lib/api";

const base=process.env.NEXT_PUBLIC_API_URL??"http://localhost:8000/api";
export type CheckoutInput={full_name:string;email:string;phone:string;shipping_address:string};
export type OrderItemSnapshot={product_name:string;sku:string;product_slug:string|null;product_image:string|null;unit_price:string;quantity:number;subtotal:string};
export type CreatedOrder={id:string;order_number:string;tracking_token:string;order_status:string;payment_status:string;items:OrderItemSnapshot[];subtotal:string;shipping_fee:string;grand_total:string;created_at:string;payment_expires_at:string|null};
export type TrackedOrder={order_number:string;created_at:string;order_status:string;payment_status:string;items:OrderItemSnapshot[];subtotal:string;shipping_fee:string;grand_total:string;status_history:{status:string;note:string|null;created_at:string}[]};

async function request<T>(path:string,init:RequestInit={}):Promise<T>{
 const response=await fetch(`${base}${path}`,{...init,credentials:"include",cache:"no-store",headers:{Accept:"application/json","Content-Type":"application/json",...init.headers}});
 const payload=await response.json().catch(()=>({}));
  if(!response.ok){
    const validation=payload.errors&&typeof payload.errors==="object"
      ?Object.entries(payload.errors as Record<string,unknown>).flatMap(([field,messages])=>Array.isArray(messages)?messages.map(message=>`${field}: ${String(message)}`):[])
      :[];
    throw new ApiError(validation.length?`${payload.message??"Request failed."} — ${validation.join("; ")}`:payload.message??"Request failed.",response.status);
  }
 return payload as T;
}
export async function submitCheckout(input:CheckoutInput,key:string){const response=await request<{success:boolean;data:CreatedOrder}>("/checkout",{method:"POST",headers:{"Idempotency-Key":key},body:JSON.stringify(input)});return response.data;}
export async function fetchTrackedOrder(token:string){return (await request<{success:boolean;data:TrackedOrder}>(`/orders/track/${encodeURIComponent(token)}`)).data;}
export type PaymentMethod="bank_transfer"|"e_wallet"|"virtual_account";
export type PaymentDetail={order_id:string;order_number:string;payment_id:string;payment_status:string;order_status:string;payment_method:PaymentMethod|null;amount:string;transaction_reference:string;created_at:string;expires_at:string;paid_at:string|null;items:OrderItemSnapshot[]};
export type PaymentStatus={payment_status:string;order_status:string;expires_at:string|null;paid_at:string|null};
async function paymentRequest<T>(orderId:string,token:string,path:string,init:RequestInit={}):Promise<T>{return (await request<{success:boolean;data:T}>(`/orders/${encodeURIComponent(orderId)}/payment${path}`,{...init,headers:{...init.headers,"X-Order-Tracking-Token":token}})).data;}
export const fetchPayment=(orderId:string,token:string)=>paymentRequest<PaymentDetail>(orderId,token,"");
export const setPaymentMethod=(orderId:string,token:string,payment_method:PaymentMethod)=>paymentRequest<PaymentDetail>(orderId,token,"/method",{method:"PATCH",body:JSON.stringify({payment_method})});
export const confirmPayment=(orderId:string,token:string)=>paymentRequest<PaymentStatus>(orderId,token,"/confirm",{method:"POST",body:"{}"});
export const fetchPaymentStatus=(orderId:string,token:string)=>paymentRequest<PaymentStatus>(orderId,token,"/status");
export type CheckoutSummary=Cart;
