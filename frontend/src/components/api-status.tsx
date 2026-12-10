"use client";
import { useEffect, useState } from "react";
import { getHealth } from "@/lib/api";
import type { ApiResponse, HealthData } from "@/types/api";

type State = { status: "loading" } | { status: "error"; message: string } | { status: "success"; result: ApiResponse<HealthData> };
export function ApiStatus() {
  const [state, setState] = useState<State>({ status: "loading" });
  useEffect(() => { getHealth().then((result) => setState({ status: "success", result })).catch((error: Error) => setState({ status: "error", message: error.message })); }, []);
  return <section className="mt-10 rounded-2xl border border-stone-200 bg-white p-6 shadow-sm" aria-live="polite">
    <h2 className="text-sm font-semibold uppercase tracking-wider text-stone-500">API connection</h2>
    {state.status === "loading" && <p className="mt-3 text-stone-600">Checking Deskora API…</p>}
    {state.status === "error" && <p className="mt-3 text-rose-700">Connection unavailable: {state.message}</p>}
    {state.status === "success" && <p className="mt-3 text-emerald-700">{state.result.data.application} API is {state.result.data.status}.</p>}
  </section>;
}
