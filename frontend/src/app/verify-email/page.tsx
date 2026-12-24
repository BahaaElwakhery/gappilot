"use client";

import Link from "next/link";
import { Suspense, useState } from "react";
import { useSearchParams } from "next/navigation";

function VerificationContent() {
  const params = useSearchParams();
  const path = params.get("path");
  const query = params.get("query");

  const values = new URLSearchParams(query ?? "");

  const valid =
    typeof path === "string" &&
    /^\/api\/v1\/auth\/verify-email\/[0-9]+\/[0-9a-f]{40}$/.test(path) &&
    typeof query === "string" &&
    /^\d+$/.test(values.get("expires") ?? "") &&
    /^[0-9a-f]{64}$/.test(values.get("signature") ?? "") &&
    Array.from(values.keys()).every(
      (key) => ["expires", "signature"].includes(key)
    ) &&
    values.size === 2;

  const [busy, setBusy] = useState(false);
  const [result, setResult] = useState<{
    success: boolean;
    message: string;
  } | null>(null);

  async function confirm() {
    if (!valid || !path || busy || result?.success) return;

    setBusy(true);
    setResult(null);

    try {
      const csrfResponse = await fetch("/api/v1/auth/csrf", {
        credentials: "same-origin",
        cache: "no-store",
      });

      if (!csrfResponse.ok) {
        throw new Error("Unable to initialise verification.");
      }

      const csrfData = await csrfResponse.json();

      if (typeof csrfData.csrf_token !== "string") {
        throw new Error("Invalid verification session.");
      }

      const response = await fetch(
        `${path}?${values.toString()}`,
        {
          method: "POST",
          credentials: "same-origin",
          cache: "no-store",
          headers: {
            Accept: "application/json",
            "X-CSRF-TOKEN": csrfData.csrf_token,
          },
        }
      );

      const data = await response.json().catch(() => ({}));

      if (!response.ok) {
        throw new Error(
          typeof data.message === "string"
            ? data.message
            : "Verification failed."
        );
      }

      setResult({
        success: true,
        message: "Your email address has been verified.",
      });
    } catch (error) {
      setResult({
        success: false,
        message:
          error instanceof Error
            ? error.message
            : "Verification failed.",
      });
    } finally {
      setBusy(false);
    }
  }

  return (
    <main className="auth-main" style={{ minHeight: "100vh" }}>
      <div className="auth-card">
        <Link className="brand brand-dark" href="/">
          <span className="brand-mark">G</span>
          GapPilot
        </Link>

        <div className="eyebrow" style={{ marginTop: 45 }}>
          ACCOUNT SECURITY
        </div>

        <h1>Verify your email address</h1>

        {!valid ? (
          <p role="alert">
            This verification link is incomplete or invalid.
          </p>
        ) : result ? (
          <>
            <p role={result.success ? "status" : "alert"}>
              {result.message}
            </p>

            {result.success ? (
              <Link
                className="button button-primary button-full"
                href="/dashboard"
              >
                Continue to dashboard
              </Link>
            ) : (
              <button
                className="button button-primary button-full"
                type="button"
                onClick={confirm}
                disabled={busy}
              >
                Try again
              </button>
            )}
          </>
        ) : (
          <>
            <p>
              Confirm that you want to verify the email address
              associated with your GapPilot account.
            </p>

            <button
              className="button button-primary button-full"
              type="button"
              onClick={confirm}
              disabled={busy}
            >
              {busy ? "Verifying..." : "Confirm email address"}
            </button>
          </>
        )}

        <p className="auth-switch">
          <Link href="/login">Return to sign in</Link>
        </p>
      </div>
    </main>
  );
}

export default function VerifyEmailPage() {
  return (
    <Suspense fallback={<main>Loading verification...</main>}>
      <VerificationContent />
    </Suspense>
  );
}
