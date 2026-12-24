"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { FormEvent, useState } from "react";
import { apiRequest, errorMessage } from "@/lib/api";
import type { AuthResponse } from "@/lib/types";

interface Props {
  mode: "login" | "register";
}

export function AuthForm({ mode }: Props) {
  const router = useRouter();

  const registering = mode === "register";

  const [name, setName] = useState("");
  const [organization, setOrganization] = useState("");
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [confirmation, setConfirmation] = useState("");

  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();

    if (busy) return;

    setBusy(true);
    setError("");

    try {
      const payload = registering
        ? {
            name,
            email,
            password,
            password_confirmation: confirmation,
            organization_name: organization,
          }
        : {
            email,
            password,
          };

      await apiRequest<AuthResponse>(
        registering ? "auth/register" : "auth/login",
        {
          method: "POST",
          body: JSON.stringify(payload),
        }
      );

      router.replace("/dashboard");
      router.refresh();
    } catch (failure) {
      setError(errorMessage(failure));
      setBusy(false);
    }
  }

  return (
    <div className="auth-page">
      <div className="auth-aside">
        <Link className="brand" href="/">
          <span className="brand-mark">G</span>
          <span>GapPilot</span>
        </Link>

        <div className="auth-aside-content">
          <div className="eyebrow">YOUR WORKSPACE</div>
          <h2>Better decisions start with a clearer picture.</h2>
          <p>
            Bring your websites into one organised workspace
            and prepare for evidence-led analysis.
          </p>

          <div className="auth-aside-line" />
          <span>Focused. Structured. Built to scale.</span>
        </div>

        <div className="auth-aside-footer">
          GapPilot · Private development release
        </div>
      </div>

      <main className="auth-main">
        <div className="auth-card">
          <div className="mobile-brand">
            <Link className="brand brand-dark" href="/">
              <span className="brand-mark">G</span>
              <span>GapPilot</span>
            </Link>
          </div>

          <div className="eyebrow">
            {registering ? "GET STARTED" : "WELCOME BACK"}
          </div>

          <h1>
            {registering ? "Create your account" : "Sign in to GapPilot"}
          </h1>

          <p className="auth-description">
            {registering
              ? "Set up your workspace to organise websites and analysis requests."
              : "Access your websites, projects and analysis requests."}
          </p>

          <form onSubmit={submit} className="form-stack">
            {registering && (
              <>
                <label className="field">
                  <span>Full name</span>
                  <input
                    autoComplete="name"
                    required
                    maxLength={160}
                    value={name}
                    onChange={(event) => setName(event.target.value)}
                  />
                </label>

                <label className="field">
                  <span>Organisation name</span>
                  <input
                    autoComplete="organization"
                    required
                    maxLength={160}
                    value={organization}
                    onChange={(event) => setOrganization(event.target.value)}
                  />
                </label>
              </>
            )}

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

            <label className="field">
              <span>Password</span>
              <input
                type="password"
                autoComplete={
                  registering ? "new-password" : "current-password"
                }
                required
                minLength={registering ? 12 : undefined}
                value={password}
                onChange={(event) => setPassword(event.target.value)}
              />
              {registering && (
                <small>
                  At least 12 characters, including uppercase,
                  lowercase and a number.
                </small>
              )}
            </label>

            {!registering && (
              <div style={{ textAlign: "right" }}>
                <Link
                  href="/forgot-password"
                  className="text-action"
                >
                  Forgot password?
                </Link>
              </div>
            )}

            {!registering && (
              <div style={{ textAlign: "right" }}>
                <Link
                  href="/forgot-password"
                  className="text-action"
                >
                  Forgot password?
                </Link>
              </div>
            )}

            {registering && (
              <label className="field">
                <span>Confirm password</span>
                <input
                  type="password"
                  autoComplete="new-password"
                  required
                  value={confirmation}
                  onChange={(event) => setConfirmation(event.target.value)}
                />
              </label>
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
              {busy
                ? "Please wait..."
                : registering
                  ? "Create workspace"
                  : "Sign in"}
            </button>
          </form>

          <p className="auth-switch">
            {registering ? "Already have an account?" : "New to GapPilot?"}
            {" "}
            <Link href={registering ? "/login" : "/register"}>
              {registering ? "Sign in" : "Create an account"}
            </Link>
          </p>
        </div>
      </main>
    </div>
  );
}
