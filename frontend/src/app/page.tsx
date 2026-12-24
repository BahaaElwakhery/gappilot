import Link from "next/link";
import type { Metadata } from "next";

export const metadata: Metadata = {
  title: "GapPilot | Find the Opportunities Your Website Is Missing",
  description:
    "GapPilot is an SEO intelligence platform in development, designed to help teams understand website performance, identify opportunities and prioritise improvements.",
  robots: {
    index: false,
    follow: false,
  },
};

const features = [
  {
    number: "01",
    title: "Technical SEO intelligence",
    description:
      "Designed to examine the technical signals that affect how search engines discover and understand your website.",
    detail: "Planned analysis capability",
  },
  {
    number: "02",
    title: "Content opportunities",
    description:
      "Identify areas where existing pages could better answer search intent and support business objectives.",
    detail: "Planned analysis capability",
  },
  {
    number: "03",
    title: "Prioritised recommendations",
    description:
      "Turn findings into a clearer action plan, with supporting evidence and practical explanations.",
    detail: "Planned analysis capability",
  },
  {
    number: "04",
    title: "Multi-website workspaces",
    description:
      "Organise multiple websites under separate organisations and manage analysis requests from one place.",
    detail: "Workspace foundation available",
  },
];

const steps = [
  {
    number: "01",
    title: "Add your website",
    description:
      "Create a project and organise it within your workspace.",
  },
  {
    number: "02",
    title: "Request an analysis",
    description:
      "Prepare an analysis request for the website you want to examine.",
  },
  {
    number: "03",
    title: "Review the evidence",
    description:
      "Once the analysis engine is available, review findings supported by website evidence.",
  },
  {
    number: "04",
    title: "Prioritise improvements",
    description:
      "Focus on the changes most relevant to your website and business goals.",
  },
];

const questions = [
  {
    question: "What is GapPilot?",
    answer:
      "GapPilot is an SEO opportunity intelligence platform under development. It is being designed to help website owners and teams organise projects, understand findings and make more informed SEO decisions.",
  },
  {
    question: "Can GapPilot analyse my website today?",
    answer:
      "Not yet. The current development foundation supports website projects and scan requests, but automated crawling and SEO analysis are not enabled.",
  },
  {
    question: "Is GapPilot intended for agencies?",
    answer:
      "Yes. The organisation and project structure is designed to support teams managing multiple websites, including agencies and in-house marketing teams.",
  },
  {
    question: "Will GapPilot automatically improve my rankings?",
    answer:
      "No SEO platform can guarantee rankings. GapPilot is being designed to provide evidence and recommendations that help people make informed improvements.",
  },
  {
    question: "Is pricing available?",
    answer:
      "Commercial plans have not been announced. Pricing and subscription features will be introduced after the relevant product capabilities are ready.",
  },
];

function Brand() {
  return (
    <Link className="brand brand-dark" href="/" aria-label="GapPilot home">
      <span className="brand-mark" aria-hidden="true">G</span>
      <span>GapPilot</span>
    </Link>
  );
}

function SectionHeading({
  eyebrow,
  title,
  description,
}: {
  eyebrow: string;
  title: string;
  description: string;
}) {
  return (
    <div className="gp-section-heading">
      <span className="eyebrow">{eyebrow}</span>
      <h2>{title}</h2>
      <p>{description}</p>
    </div>
  );
}

export default function HomePage() {
  return (
    <div className="gp-site">
      <header className="gp-header">
        <div className="gp-container gp-header-inner">
          <Brand />

          <nav className="gp-navigation" aria-label="Main navigation">
            <a href="#features">Features</a>
            <a href="#how-it-works">How it works</a>
            <a href="#who-its-for">Who it is for</a>
            <a href="#faq">FAQ</a>
          </nav>

          <div className="gp-header-actions">
            <Link href="/login" className="gp-signin">
              Sign in
            </Link>
            <Link href="/register" className="button button-primary">
              Create workspace
            </Link>
          </div>
        </div>
      </header>

      <main>
        <section className="gp-hero">
          <div className="gp-container gp-hero-grid">
            <div className="gp-hero-content">
              <div className="gp-pill">
                <span className="gp-pill-dot" />
                SEO intelligence platform in development
              </div>

              <h1>
                Find the gaps.
                <br />
                <span>See the opportunities.</span>
              </h1>

              <p className="gp-hero-description">
                SEO decisions should be guided by evidence, not guesswork.
                GapPilot is being built to help you understand what your
                website needs, identify opportunities and focus on
                improvements that matter.
              </p>

              <div className="gp-hero-actions">
                <Link href="/register" className="button button-primary">
                  Create your workspace
                  <span aria-hidden="true">→</span>
                </Link>

                <a href="#how-it-works" className="button button-outline">
                  Explore the platform
                </a>
              </div>

              <p className="gp-hero-note">
                Early development access. Automated analysis is not yet available.
              </p>
            </div>

            <div className="gp-preview" aria-label="Illustrative product interface">
              <div className="gp-preview-top">
                <div className="gp-preview-brand">
                  <span className="gp-preview-mark">G</span>
                  <strong>GapPilot</strong>
                </div>
                <span className="gp-preview-badge">Concept preview</span>
              </div>

              <div className="gp-preview-body">
                <div className="gp-preview-label">WEBSITE INTELLIGENCE</div>
                <h2>Opportunity overview</h2>
                <p>Illustrative dashboard layout</p>

                <div className="gp-preview-metrics">
                  <div>
                    <span>Technical health</span>
                    <strong>Overview</strong>
                    <small>Planned</small>
                  </div>
                  <div>
                    <span>Content gaps</span>
                    <strong>Insights</strong>
                    <small>Planned</small>
                  </div>
                  <div>
                    <span>Priorities</span>
                    <strong>Actions</strong>
                    <small>Planned</small>
                  </div>
                </div>

                <div className="gp-preview-chart">
                  <div className="gp-preview-chart-header">
                    <strong>Opportunity intelligence</strong>
                    <span>Concept</span>
                  </div>
                  <div className="gp-preview-bars" aria-hidden="true">
                    {[42, 66, 51, 83, 63, 92, 74, 88].map((height, index) => (
                      <span
                        key={index}
                        style={{ height: `${height}%` }}
                      />
                    ))}
                  </div>
                </div>

                <div className="gp-preview-items">
                  <div>
                    <span className="gp-preview-item-icon">01</span>
                    <span>Technical opportunities</span>
                    <small>Planned</small>
                  </div>
                  <div>
                    <span className="gp-preview-item-icon">02</span>
                    <span>Content improvements</span>
                    <small>Planned</small>
                  </div>
                  <div>
                    <span className="gp-preview-item-icon">03</span>
                    <span>Prioritised actions</span>
                    <small>Planned</small>
                  </div>
                </div>
              </div>

              <div className="gp-preview-footer">
                Product concept — not actual analysis results
              </div>
            </div>
          </div>
        </section>

        <section className="gp-intro">
          <div className="gp-container gp-intro-grid">
            <div>
              <span className="eyebrow">THE PROBLEM</span>
              <h2>More SEO data does not always mean better decisions.</h2>
            </div>
            <div>
              <p>
                Website owners often face long lists of technical warnings,
                disconnected reports and recommendations without clear context.
              </p>
              <p>
                GapPilot is being designed around a simpler principle:
                connect findings to evidence, explain why they matter and
                make the next action easier to understand.
              </p>
            </div>
          </div>
        </section>

        <section id="features" className="gp-section gp-features">
          <div className="gp-container">
            <SectionHeading
              eyebrow="PLATFORM CAPABILITIES"
              title="Built around the opportunities that matter."
              description="A structured approach to technical signals, content improvements and actionable website intelligence."
            />

            <div className="gp-feature-grid">
              {features.map((feature) => (
                <article className="gp-feature-card" key={feature.number}>
                  <span className="gp-feature-number">{feature.number}</span>
                  <h3>{feature.title}</h3>
                  <p>{feature.description}</p>
                  <span className="gp-feature-detail">{feature.detail}</span>
                </article>
              ))}
            </div>
          </div>
        </section>

        <section id="how-it-works" className="gp-section gp-process">
          <div className="gp-container">
            <SectionHeading
              eyebrow="HOW IT WORKS"
              title="From website to clearer priorities."
              description="A straightforward workflow designed to make SEO analysis more useful."
            />

            <div className="gp-process-grid">
              {steps.map((step) => (
                <article className="gp-process-step" key={step.number}>
                  <span>{step.number}</span>
                  <h3>{step.title}</h3>
                  <p>{step.description}</p>
                </article>
              ))}
            </div>

            <p className="gp-process-disclaimer">
              Website registration and scan-request recording are implemented.
              Automated analysis and recommendations are planned capabilities.
            </p>
          </div>
        </section>

        <section id="who-its-for" className="gp-section gp-audience">
          <div className="gp-container gp-audience-grid">
            <div>
              <span className="eyebrow">WHO IT IS FOR</span>
              <h2>One clearer workspace. Different business needs.</h2>
              <p>
                GapPilot is designed for people responsible for improving
                websites, whether they manage one business or many projects.
              </p>
            </div>

            <div className="gp-audience-list">
              <article>
                <span>01</span>
                <div>
                  <h3>Business owners</h3>
                  <p>Understand website opportunities without unnecessary complexity.</p>
                </div>
              </article>

              <article>
                <span>02</span>
                <div>
                  <h3>Marketing teams</h3>
                  <p>Connect technical and content findings to practical priorities.</p>
                </div>
              </article>

              <article>
                <span>03</span>
                <div>
                  <h3>Agencies and consultants</h3>
                  <p>Organise websites and prepare structured analysis workflows.</p>
                </div>
              </article>
            </div>
          </div>
        </section>

        <section className="gp-section gp-principles">
          <div className="gp-container">
            <SectionHeading
              eyebrow="OUR APPROACH"
              title="Clarity before complexity."
              description="The principles guiding the development of GapPilot."
            />

            <div className="gp-principle-grid">
              <article>
                <h3>Evidence first</h3>
                <p>Recommendations should be supported by observable findings.</p>
              </article>

              <article>
                <h3>Practical explanations</h3>
                <p>Technical issues should be understandable and actionable.</p>
              </article>

              <article>
                <h3>Meaningful priorities</h3>
                <p>Not every warning deserves the same attention.</p>
              </article>
            </div>
          </div>
        </section>

        <section id="faq" className="gp-section gp-faq">
          <div className="gp-container gp-faq-grid">
            <div>
              <span className="eyebrow">COMMON QUESTIONS</span>
              <h2>Frequently asked questions.</h2>
              <p>
                What to know about GapPilot and its current development stage.
              </p>
            </div>

            <div className="gp-faq-items">
              {questions.map((item) => (
                <details key={item.question}>
                  <summary>{item.question}</summary>
                  <p>{item.answer}</p>
                </details>
              ))}
            </div>
          </div>
        </section>

        <section className="gp-final-cta">
          <div className="gp-container gp-final-cta-inner">
            <div>
              <span className="eyebrow">GAPPILOT</span>
              <h2>Build a clearer picture of your websites.</h2>
              <p>
                Create a development workspace and organise your projects
                while the analysis engine is being completed.
              </p>
            </div>

            <Link href="/register" className="button button-primary">
              Create workspace →
            </Link>
          </div>
        </section>
      </main>

      <footer className="gp-footer">
        <div className="gp-container">
          <div className="gp-footer-main">
            <div>
              <Brand />
              <p>
                Evidence-led website intelligence,
                built for clearer SEO decisions.
              </p>
            </div>

            <nav aria-label="Footer navigation">
              <a href="#features">Features</a>
              <a href="#how-it-works">How it works</a>
              <a href="#faq">FAQ</a>
              <Link href="/login">Sign in</Link>
            </nav>
          </div>

          <div className="gp-footer-bottom">
            <span>© GapPilot. All rights reserved.</span>
            <span>Platform under active development.</span>
          </div>
        </div>
      </footer>
    </div>
  );
}
