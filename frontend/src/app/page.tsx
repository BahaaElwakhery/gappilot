import Link from "next/link";

export default function HomePage() {
  return (
    <main className="landing">
      <div className="landing-shell">
        <header className="landing-header">
          <Link className="brand brand-dark" href="/">
            <span className="brand-mark">G</span>
            <span>GapPilot</span>
          </Link>

          <nav className="landing-links" aria-label="Main navigation">
            <Link href="/login">Sign in</Link>
            <Link className="button button-primary" href="/register">
              Create account
            </Link>
          </nav>
        </header>

        <section className="landing-hero">
          <div className="eyebrow">WEBSITE INTELLIGENCE WORKSPACE</div>

          <h1>
            A clearer view of your
            <span> website opportunities.</span>
          </h1>

          <p>
            Organise your websites, manage analysis requests
            and build a reliable foundation for evidence-led
            SEO decisions.
          </p>

          <div className="hero-actions">
            <Link className="button button-primary" href="/register">
              Get started
              <span aria-hidden="true">→</span>
            </Link>

            <Link className="button button-outline" href="/login">
              Sign in
            </Link>
          </div>

          <div className="development-notice">
            GapPilot is in active development.
            Automated website analysis is not yet available.
          </div>
        </section>

        <section className="landing-features" aria-label="Platform features">
          <article>
            <div className="feature-number">01</div>
            <h2>Organise websites</h2>
            <p>
              Keep your projects together in a structured
              workspace.
            </p>
          </article>

          <article>
            <div className="feature-number">02</div>
            <h2>Manage analysis requests</h2>
            <p>
              Track submitted requests and their processing
              status.
            </p>
          </article>

          <article>
            <div className="feature-number">03</div>
            <h2>Build on evidence</h2>
            <p>
              Prepare for analysis grounded in observable
              website information.
            </p>
          </article>
        </section>

        <footer className="landing-footer">
          <span>© GapPilot</span>
          <span>Built for clarity.</span>
        </footer>
      </div>
    </main>
  );
}
