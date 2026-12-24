"use client";

import Link from "next/link";
import { FormEvent, Suspense, useState } from "react";
import { useSearchParams } from "next/navigation";
import { apiRequest, errorMessage } from "@/lib/api";

function ResetPasswordForm() {
  const params = useSearchParams();

  const token = params.get("token") ?? "";
  const email = params.get("email") ?? "";

  const [password, setPassword] = useState("");
  const [confirmation, setConfirmation] = useState("");
  const [busy, setBusy] = useState(false);
  const [success, setSuccess] = useState("");
  const [error, setError] = useState("");

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();

    if (busy || !token || !email) return;

    setBusy(true);
    setError("");

    try {
      const result = await apiRequest<{ message: string }>(
        "auth/reset-password",
        {
          method: "POST",
          body: JSON.stringify({
            token,
            email,
            password,
            password_confirmation: confirmation,
          }),
        }
      );

      setSuccess(result.message);
      setPassword("");
      setConfirmation("");
    } catch (failure) {
      setError(errorMessage(failure));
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

        <h1>Choose a new password</h1>

        {!token || !email ? (
          <div className="alert alert-error">
            This recovery link is incomplete.
          </div>
        ) : success ? (
          <div className="alert alert-success" role="status">
            {success}
            <p>
              <Link href="/login">Continue to sign in</Link>
            </p>
          </div>
        ) : (
          <form className="form-stack" onSubmit={submit}>
            <label className="field">
              <span>New password</span>
              <input
                type="password"
                autoComplete="new-password"
                minLength={12}
                required
                value={password}
                onChange={(event) => setPassword(event.target.value)}
              />
              <small>
                At least 12 characters, including uppercase,
                lowercase and a number.
              </small>
            </label>

            <label className="field">
              <span>Confirm new password</span>
              <input
                type="password"
                autoComplete="new-password"
                required
                value={confirmation}
                onChange={(event) =>
                  setConfirmation(event.target.value)
                }
              />
            </label>

            {error && (
              <div className="alert alert-error" role="alert">
                {error}
              </div>
            )}

            <button
              type="submit"
              className="button button-primary button-full"
              disabled={busy}
            >
              {busy ? "Updating..." : "Update password"}
            </button>
          </form>
        )}

        <p className="auth-switch">
          <Link href="/login">Return to sign in</Link>
        </p>
      </div>
    </main>
  );
}

export default function ResetPasswordPage() {
  return (
    <Suspense fallback={<div className="screen-loading">Loading...</div>}>
      <ResetPasswordForm />
    </Suspense>
  );
}
