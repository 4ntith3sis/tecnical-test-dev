import type { NextConfig } from "next";
const nextConfig: NextConfig = {
  distDir: process.env.NEXT_DIST_DIR ?? ".next",
  images: { remotePatterns: [
    { protocol: "http", hostname: "localhost", port: "8000", pathname: "/storage/**" },
    { protocol: "https", hostname: "deskora-api-staging.up.railway.app", pathname: "/storage/**" },
  ] },
};
export default nextConfig;
