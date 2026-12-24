export default function Home() {
  return (
    <main className="min-h-screen bg-[#08111f] text-white">
      <div className="mx-auto flex min-h-screen max-w-6xl flex-col px-6 py-10">
        <header className="flex items-center justify-between">
          <div className="text-2xl font-bold tracking-tight">
            Gap<span className="text-emerald-400">Pilot</span>
          </div>

          <span className="rounded-full border border-white/15 px-4 py-2 text-xs text-slate-300">
            Platform Foundation
          </span>
        </header>

        <section className="flex flex-1 flex-col justify-center py-20">
          <div className="mb-8 w-fit rounded-full border border-emerald-400/20 bg-emerald-400/10 px-4 py-2 text-sm text-emerald-300">
            SEO Opportunity Intelligence
          </div>

          <h1 className="max-w-4xl text-5xl font-semibold leading-tight tracking-tight md:text-7xl">
            Find the opportunities your competitors are missing.
          </h1>

          <p className="mt-8 max-w-2xl text-lg leading-8 text-slate-400">
            GapPilot helps businesses discover content gaps, understand
            their competitors and identify their next SEO opportunities.
          </p>

          <div className="mt-10 flex flex-wrap gap-4">
            <span className="rounded-xl bg-emerald-400 px-6 py-3 font-semibold text-slate-950">
              Platform in development
            </span>

            <span className="rounded-xl border border-white/15 px-6 py-3 text-slate-300">
              Next.js + Laravel
            </span>
          </div>
        </section>

        <footer className="border-t border-white/10 pt-6 text-sm text-slate-500">
          © 2026 GapPilot. A Net Pear project.
        </footer>
      </div>
    </main>
  );
}
