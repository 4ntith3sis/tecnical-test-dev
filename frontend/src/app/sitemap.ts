import type {MetadataRoute} from "next";
export default function sitemap():MetadataRoute.Sitemap{return [{url:process.env.NEXT_PUBLIC_SITE_URL??"http://localhost:3001",changeFrequency:"daily",priority:1},{url:`${process.env.NEXT_PUBLIC_SITE_URL??"http://localhost:3001"}/products`,changeFrequency:"daily",priority:.8}];}
