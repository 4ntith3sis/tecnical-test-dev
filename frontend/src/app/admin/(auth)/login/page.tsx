"use client";
import { FormEvent, useEffect, useState } from "react";
import { Suspense } from "react";

export default function AdminLogin() {
  return <Suspense fallback={<main className="grid min-h-screen place-items-center bg-stone-100 p-5">Loading sign-in…</main>}><AdminLoginForm /></Suspense>;
}

function AdminLoginForm() {
  const [error, setError] = useState(""); const [busy, setBusy] = useState(false);
  useEffect(() => { if (sessionStorage.getItem("deskora_admin_token")) window.location.replace("/admin"); }, []);
  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); setBusy(true); setError("");
    const data = new FormData(event.currentTarget);
    try {
      const response = await fetch(`${process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api"}/admin/auth/login`, { method: "POST", headers: { Accept: "application/json", "Content-Type": "application/json" }, body: JSON.stringify({ email: String(data.get("email") ?? "").trim(), password: data.get("password") }) });
      const result = await response.json(); if (!response.ok) {
        const details = result.errors && typeof result.errors === "object" ? Object.values(result.errors as Record<string, unknown>).flatMap(messages => Array.isArray(messages) ? messages.map(String) : []) : [];
        throw new Error(details.length ? details.join(" ") : result.message ?? "Sign in failed");
      }
      sessionStorage.setItem("deskora_admin_token", result.data.token);sessionStorage.setItem("deskora_admin_name",result.data.admin?.name??"Admin"); window.location.replace("/admin");
    } catch (e) { setError(e instanceof Error ? e.message : "Unable to sign in"); }
    finally { setBusy(false); }
  }
  return <main className="grid min-h-screen place-items-center bg-stone-100 p-5"><form onSubmit={submit} className="w-full max-w-md rounded-2xl border border-stone-200 bg-white p-8 shadow-sm">
    <p className="text-sm font-semibold text-amber-800">DESKORA ADMIN</p><h1 className="mt-2 text-3xl font-semibold">Welcome back</h1><p className="mt-2 text-sm text-stone-500">Sign in to manage your workspace catalog.</p>
    <label className="mt-7 block text-sm font-medium">Email<input required type="email" name="email" autoComplete="username" className="mt-2 w-full rounded-lg border border-stone-300 px-3 py-2.5 outline-amber-700" /></label>
    <label className="mt-4 block text-sm font-medium">Password<input required type="password" name="password" autoComplete="current-password" className="mt-2 w-full rounded-lg border border-stone-300 px-3 py-2.5 outline-amber-700" /></label>
    {error && <p role="alert" className="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">{error}</p>}<button disabled={busy} className="mt-6 w-full rounded-lg bg-stone-900 py-3 font-medium text-white disabled:opacity-60">{busy ? "Signing in…" : "Sign in"}</button>
  </form></main>;
}
