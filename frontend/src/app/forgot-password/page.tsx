"use client";

import Link from "next/link";
import { FormEvent, useState } from "react";
import { apiRequest, errorMessage } from "@/lib/api";

export default function ForgotPasswordPage() {
  const [email, setEmail] = useState("");
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState("");
  const [error, setError] = useState("");

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();

    if (busy) return;

    setBusy(true);
    setError("");
    setMessage("");

    try {
      const result = await apiRequest<{ message: string }>(
        "auth/forgot-password",
        {
          method: "POST",
          body: JSON.stringify({ email }),
        }
      );

      setMessage(result.message);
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
          ACCOUNT RECOVERY
        </div>

        <h1>Reset your password</h1>

        <p className="auth-description">
          Enter your account email address. If an account exists,
          we will send password recovery instructions.
        </p>

        <form className="form-stack" onSubmit={submit}>
          <label className="field">
            <span>Email address</span>
            <input
              type="email"
              autoComplete="email"
              required
              value={email}
              onChange={(event) => setEmail(event.target.value)}
            />
          </label>

          {message && (
            <div className="alert alert-success" role="status">
              {message}
            </div>
          )}

          {error && (
            <div className="alert alert-error" role="alert">
              {error}
            </div>
          )}

          <button
            className="button button-primary button-full"
            type="submit"
            disabled={busy}
          >
            {busy ? "Please wait..." : "Send recovery instructions"}
          </button>
        </form>

        <p className="auth-switch">
          <Link href="/login">Return to sign in</Link>
        </p>
      </div>
    </main>
  );
}
