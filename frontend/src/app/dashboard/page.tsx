import type { Metadata } from "next";
import { cookies } from "next/headers";
import { connection } from "next/server";
import { Suspense } from "react";
import { redirect } from "next/navigation";
import { Workspace } from "@/components/workspace";

export const metadata: Metadata = {
  title: "Dashboard",
  robots: {
    index: false,
    follow: false,
  },
};

async function requireAuthentication() {
  const upstream = process.env.GAPPILOT_LARAVEL_API_URL;

  if (!upstream) {
    throw new Error("GapPilot authentication service is not configured.");
  }

  const destination = new URL(upstream);

  if (
    destination.protocol !== "http:" ||
    !["127.0.0.1", "localhost", "::1"].includes(destination.hostname) ||
    destination.username ||
    destination.password ||
    destination.pathname !== "/" ||
    destination.search ||
    destination.hash
  ) {
    throw new Error("Invalid internal authentication service configuration.");
  }

  const cookieStore = await cookies();

  const sessionCookieName =
    process.env.GAPPILOT_SESSION_COOKIE_NAME;

  if (!sessionCookieName) {
    throw new Error("Laravel session cookie name is not configured.");
  }

  const sessionCookie = cookieStore.get(sessionCookieName);

  const cookieHeader = sessionCookie
    ? `${sessionCookieName}=${sessionCookie.value}`
    : "";

  if (!cookieHeader) {
    redirect("/login");
  }

  let response: Response;

  try {
    response = await fetch(
      new URL("/api/v1/auth/me", destination),
      {
        headers: {
          Accept: "application/json",
          Cookie: cookieHeader,
        },
        cache: "no-store",
        redirect: "manual",
        signal: AbortSignal.timeout(8000),
      }
    );
  } catch {
    throw new Error("Unable to verify the current session.");
  }

  if (response.status === 401 || response.status === 419) {
    redirect("/login");
  }

  if (!response.ok) {
    throw new Error("Authentication verification failed.");
  }
}

async function AuthenticatedDashboard() {
  await connection();
  await requireAuthentication();

  return <Workspace />;
}

export default function DashboardPage() {
  return (
    <Suspense
      fallback={
        <div className="screen-loading" role="status">
          <span className="loading-mark">G</span>
          <p>Loading your workspace...</p>
        </div>
      }
    >
      <AuthenticatedDashboard />
    </Suspense>
  );
}
