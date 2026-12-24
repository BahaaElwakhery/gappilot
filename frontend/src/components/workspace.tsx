"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import {
  FormEvent,
  useCallback,
  useEffect,
  useRef,
  useState,
} from "react";

import {
  apiRequest,
  clearCsrf,
  errorMessage,
  ApiError,
} from "@/lib/api";

import type {
  ApiData,
  AuthResponse,
  Organization,
  Project,
  Scan,
  User,
} from "@/lib/types";

type View = "overview" | "projects" | "scans" | "settings";

export function Workspace() {
  const router = useRouter();

  const [user, setUser] = useState<User | null>(null);
  const [organizations, setOrganizations] = useState<Organization[]>([]);
  const [selectedId, setSelectedId] = useState("");
  const [projects, setProjects] = useState<Project[]>([]);
  const [scans, setScans] = useState<Scan[]>([]);
  const [scanPage, setScanPage] = useState(1);
  const [scanLastPage, setScanLastPage] = useState(1);
  const [scanTotal, setScanTotal] = useState(0);
  const [queuedTotal, setQueuedTotal] = useState(0);

  const organizationGeneration = useRef(0);
  const selectedOrganizationRef = useRef("");

  const [view, setView] = useState<View>("overview");
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState(false);
  const [menuOpen, setMenuOpen] = useState(false);

  const [message, setMessage] = useState("");
  const [error, setError] = useState("");

  const [showOrganizationForm, setShowOrganizationForm] = useState(false);
  const [showProjectForm, setShowProjectForm] = useState(false);

  const [organizationName, setOrganizationName] = useState("");
  const [projectName, setProjectName] = useState("");
  const [websiteUrl, setWebsiteUrl] = useState("");

  const selectedOrganization = organizations.find(
    (organization) => organization.id === selectedId
  );

  const handleFailure = useCallback(
    (failure: unknown) => {
      if (failure instanceof ApiError && failure.status === 401) {
        clearCsrf();
        router.replace("/login");
        return;
      }

      setError(errorMessage(failure));
    },
    [router]
  );

  const loadProjects = useCallback(
    async (organizationId: string, generation: number) => {
      const result = await apiRequest<ApiData<Project[]>>(
        `organizations/${organizationId}/projects`
      );

      if (organizationGeneration.current === generation) {
        setProjects(result.data);
      }
    },
    []
  );

  const loadScans = useCallback(
    async (
      organizationId: string,
      page = 1,
      generation = organizationGeneration.current
    ) => {
      const response = await apiRequest<{
        data: Scan[];
        summary: {
          total: number;
          queued: number;
        };
        meta: {
          current_page: number;
          last_page: number;
          total: number;
        };
      }>(`organizations/${organizationId}/scans?page=${page}`);

      if (organizationGeneration.current !== generation) {
        return;
      }

      setScans(response.data);
      setScanPage(response.meta.current_page);
      setScanLastPage(response.meta.last_page);
      setScanTotal(response.summary.total);
      setQueuedTotal(response.summary.queued);
    },
    []
  );

  useEffect(() => {
    let cancelled = false;

    async function initialise() {
      try {
        const profile = await apiRequest<AuthResponse>("auth/me");

        if (cancelled) return;

        setUser(profile.user);

        const response = await apiRequest<ApiData<Organization[]>>(
          "organizations"
        );

        if (cancelled) return;

        setOrganizations(response.data);

        const first = response.data[0];

        if (first) {
          selectedOrganizationRef.current = first.id;
          const generation = ++organizationGeneration.current;

          setSelectedId(first.id);

          await Promise.all([
            loadProjects(first.id, generation),
            loadScans(first.id, 1, generation),
          ]);
        }
      } catch (failure) {
        if (!cancelled) handleFailure(failure);
      } finally {
        if (!cancelled) setLoading(false);
      }
    }

    void initialise();

    return () => {
      cancelled = true;
    };
  }, [handleFailure, loadProjects, loadScans]);

  async function changeOrganization(id: string) {
    if (!id || id === selectedId) return;

    selectedOrganizationRef.current = id;
    const generation = ++organizationGeneration.current;

    setSelectedId(id);
    setProjects([]);
    setScans([]);
    setScanPage(1);
    setScanTotal(0);
    setQueuedTotal(0);
    setError("");
    setMessage("");
    setLoading(true);

    try {
      await Promise.all([
        loadProjects(id, generation),
        loadScans(id, 1, generation),
      ]);
    } catch (failure) {
      handleFailure(failure);
    } finally {
      setLoading(false);
    }
  }

  async function createOrganization(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();

    if (busy) return;

    setBusy(true);
    setError("");
    setMessage("");

    try {
      const result = await apiRequest<ApiData<Organization>>(
        "organizations",
        {
          method: "POST",
          body: JSON.stringify({ name: organizationName }),
        }
      );

      const newOrganization = {
        ...result.data,
        is_owner: true,
      };

      setOrganizations((current) => [...current, newOrganization]);
      selectedOrganizationRef.current = newOrganization.id;
      ++organizationGeneration.current;

      setSelectedId(newOrganization.id);
      setProjects([]);
      setScans([]);
      setScanPage(1);
      setScanTotal(0);
      setQueuedTotal(0);
      setOrganizationName("");
      setShowOrganizationForm(false);
      setMessage("Organisation created successfully.");
      setView("overview");
    } catch (failure) {
      handleFailure(failure);
    } finally {
      setBusy(false);
    }
  }

  async function createProject(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();

    if (busy || !selectedId) return;

    setBusy(true);
    setError("");
    setMessage("");

    try {
      await apiRequest<ApiData<Project>>(
        `organizations/${selectedId}/projects`,
        {
          method: "POST",
          body: JSON.stringify({
            name: projectName,
            website_url: websiteUrl,
          }),
        }
      );

      await loadProjects(
        selectedId,
        organizationGeneration.current
      );

      setProjectName("");
      setWebsiteUrl("");
      setShowProjectForm(false);
      setMessage("Website project added.");
      setView("projects");
    } catch (failure) {
      handleFailure(failure);
    } finally {
      setBusy(false);
    }
  }

  async function requestScan(project: Project) {
    if (busy || !selectedId) return;

    setBusy(true);
    setError("");
    setMessage("");

    try {
      await apiRequest<ApiData<Scan>>(
        `organizations/${selectedId}/projects/${project.id}/scans`,
        {
          method: "POST",
          body: JSON.stringify({}),
        }
      );

      await loadScans(
        selectedId,
        1,
        organizationGeneration.current
      );

      setMessage(
        "Scan request recorded. Automated crawling is not yet enabled."
      );

      setView("scans");
    } catch (failure) {
      handleFailure(failure);
    } finally {
      setBusy(false);
    }
  }

  async function logout() {
    if (busy) return;

    setBusy(true);
    setError("");

    try {
      await apiRequest<{ message: string }>("auth/logout", {
        method: "POST",
        body: JSON.stringify({}),
      });

      clearCsrf();
      router.replace("/login");
      router.refresh();
    } catch (failure) {
      handleFailure(failure);
      setBusy(false);
    }
  }

  function navigate(next: View) {
    setView(next);
    setMenuOpen(false);
    setError("");
    setMessage("");
  }

  const allScans = scans;

  const scanCount = scanTotal;
  const queuedCount = queuedTotal;

  const navigation: Array<{ id: View; label: string; icon: string }> = [
    { id: "overview", label: "Overview", icon: "◫" },
    { id: "projects", label: "Websites", icon: "▤" },
    { id: "scans", label: "Scan requests", icon: "◎" },
    { id: "settings", label: "Account", icon: "⚙" },
  ];

  if (loading && !user) {
    return (
      <div className="screen-loading" role="status">
        <span className="loading-mark">G</span>
        <p>Loading your workspace...</p>
      </div>
    );
  }

  if (!user) {
    return (
      <div className="screen-loading">
        <p>{error || "Checking your session..."}</p>
        <Link href="/login">Return to sign in</Link>
      </div>
    );
  }

  return (
    <div className="workspace">
      <aside className={`sidebar ${menuOpen ? "sidebar-open" : ""}`}>
        <Link className="brand" href="/">
          <span className="brand-mark">G</span>
          <span>GapPilot</span>
        </Link>

        <div className="sidebar-section-label">WORKSPACE</div>

        <nav className="sidebar-nav" aria-label="Workspace navigation">
          {navigation.map((item) => (
            <button
              key={item.id}
              type="button"
              className={`nav-item ${view === item.id ? "nav-active" : ""}`}
              onClick={() => navigate(item.id)}
              aria-current={view === item.id ? "page" : undefined}
            >
              <span className="nav-icon" aria-hidden="true">
                {item.icon}
              </span>
              <span>{item.label}</span>
            </button>
          ))}
        </nav>

        <div className="sidebar-bottom">
          <div className="sidebar-info">
            <span className="sidebar-info-dot" />
            Development workspace
          </div>

          <button
            type="button"
            className="sidebar-signout"
            onClick={logout}
            disabled={busy}
          >
            Sign out
            <span aria-hidden="true">↗</span>
          </button>
        </div>
      </aside>

      {menuOpen && (
        <button
          className="mobile-overlay"
          type="button"
          aria-label="Close navigation"
          onClick={() => setMenuOpen(false)}
        />
      )}

      <div className="workspace-main">
        <header className="topbar">
          <div className="topbar-left">
            <button
              type="button"
              className="mobile-menu-button"
              onClick={() => setMenuOpen(true)}
              aria-label="Open navigation"
            >
              ☰
            </button>

            <span className="breadcrumb-root">Workspace</span>
            <span className="breadcrumb-separator">/</span>
            <span className="breadcrumb-current">
              {navigation.find((item) => item.id === view)?.label}
            </span>
          </div>

          <div className="topbar-right">
            <span className="topbar-user-name">{user.name}</span>
            <span className="avatar" aria-label={user.name}>
              {user.name.slice(0, 1).toUpperCase()}
            </span>
          </div>
        </header>

        <main className="workspace-content">
          <div className="content-heading">
            <div>
              <div className="eyebrow">GAPPILOT WORKSPACE</div>
              <h1>
                {view === "overview" && "Overview"}
                {view === "projects" && "Website projects"}
                {view === "scans" && "Scan requests"}
                {view === "settings" && "Account"}
              </h1>
              <p>
                {view === "overview" &&
                  "A clear picture of your websites and activity."}
                {view === "projects" &&
                  "Manage the websites in your organisation."}
                {view === "scans" &&
                  "Review analysis requests and their current status."}
                {view === "settings" &&
                  "Your account and workspace information."}
              </p>
            </div>

            {view !== "settings" && (
              <div className="heading-actions">
                <label className="organization-select">
                  <span>Organisation</span>
                  <select
                    value={selectedId}
                    onChange={(event) =>
                      void changeOrganization(event.target.value)
                    }
                    disabled={loading}
                  >
                    {organizations.map((organization) => (
                      <option key={organization.id} value={organization.id}>
                        {organization.name}
                      </option>
                    ))}
                  </select>
                </label>

                <button
                  type="button"
                  className="button button-outline"
                  onClick={() => setShowOrganizationForm(true)}
                >
                  + Organisation
                </button>
              </div>
            )}
          </div>

          {error && (
            <div className="alert alert-error" role="alert">
              {error}
            </div>
          )}

          {message && (
            <div className="alert alert-success" role="status">
              {message}
            </div>
          )}

          {loading && (
            <div className="alert alert-info" role="status">
              Loading workspace data...
            </div>
          )}

          {view === "overview" && (
            <>
              <div className="stats-grid">
                <div className="stat-card">
                  <div className="stat-label">Website projects</div>
                  <div className="stat-value">{projects.length}</div>
                  <div className="stat-description">
                    In selected organisation
                  </div>
                </div>

                <div className="stat-card">
                  <div className="stat-label">Scan requests</div>
                  <div className="stat-value">{scanCount}</div>
                  <div className="stat-description">
                    Recorded requests
                  </div>
                </div>

                <div className="stat-card">
                  <div className="stat-label">Awaiting processing</div>
                  <div className="stat-value">{queuedCount}</div>
                  <div className="stat-description">
                    Crawling not yet active
                  </div>
                </div>
              </div>

              <div className="content-grid">
                <section className="panel">
                  <div className="panel-heading">
                    <div>
                      <h2>Your websites</h2>
                      <p>Projects in the selected organisation</p>
                    </div>
                    <button
                      type="button"
                      className="text-action"
                      onClick={() => navigate("projects")}
                    >
                      View all →
                    </button>
                  </div>

                  {projects.length ? (
                    <div className="project-list">
                      {projects.slice(0, 5).map((project) => (
                        <div className="project-row" key={project.id}>
                          <div className="project-icon">
                            {project.name.slice(0, 1).toUpperCase()}
                          </div>

                          <div className="project-info">
                            <strong>{project.name}</strong>
                            <span>{project.website_url}</span>
                          </div>

                          <button
                            type="button"
                            className="text-action"
                            onClick={() => navigate("projects")}
                          >
                            Open →
                          </button>
                        </div>
                      ))}
                    </div>
                  ) : (
                    <EmptyState
                      title="No websites yet"
                      description="Add your first website to begin organising your projects."
                      action="Add website"
                      onAction={() => setShowProjectForm(true)}
                    />
                  )}
                </section>

                <section className="panel panel-highlight">
                  <div className="panel-heading">
                    <div>
                      <h2>Getting started</h2>
                      <p>Your next steps</p>
                    </div>
                  </div>

                  <div className="steps">
                    <div className="step">
                      <span className="step-number">01</span>
                      <div>
                        <strong>Create your workspace</strong>
                        <p>Organise your projects under an organisation.</p>
                      </div>
                      <span className="step-status">✓</span>
                    </div>

                    <div className="step">
                      <span className="step-number">02</span>
                      <div>
                        <strong>Add a website</strong>
                        <p>Register the website you want to analyse.</p>
                      </div>
                      <span className="step-status">
                        {projects.length ? "✓" : "○"}
                      </span>
                    </div>

                    <div className="step">
                      <span className="step-number">03</span>
                      <div>
                        <strong>Prepare a scan</strong>
                        <p>
                          Submit a request. Automated processing
                          is coming later.
                        </p>
                      </div>
                      <span className="step-status">
                        {scanCount ? "✓" : "○"}
                      </span>
                    </div>
                  </div>
                </section>
              </div>
            </>
          )}

          {view === "projects" && (
            <section className="panel">
              <div className="panel-heading">
                <div>
                  <h2>Websites</h2>
                  <p>{projects.length} registered projects</p>
                </div>

                <button
                  type="button"
                  className="button button-primary"
                  onClick={() => setShowProjectForm(true)}
                >
                  + Add website
                </button>
              </div>

              {projects.length ? (
                <div className="table-scroll">
                  <table className="data-table">
                    <thead>
                      <tr>
                        <th>Website</th>
                        <th>URL</th>
                        <th>Analysis</th>
                        <th>Action</th>
                      </tr>
                    </thead>

                    <tbody>
                      {projects.map((project) => (
                        <tr key={project.id}>
                          <td>
                            <strong>{project.name}</strong>
                          </td>
                          <td className="table-muted">
                            {project.website_url}
                          </td>
                          <td>Not yet available</td>
                          <td>
                            <button
                              type="button"
                              className="text-action"
                              disabled={busy}
                              onClick={() => void requestScan(project)}
                            >
                              Request scan →
                            </button>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              ) : (
                <EmptyState
                  title="Your first website starts here"
                  description="Add a website to create your first GapPilot project."
                  action="Add website"
                  onAction={() => setShowProjectForm(true)}
                />
              )}
            </section>
          )}

          {view === "scans" && (
            <>
              <div className="alert alert-info">
                Scan requests are recorded, but automated crawling
                and SEO analysis are not yet enabled.
              </div>

              <section className="panel">
                <div className="panel-heading">
                  <div>
                    <h2>Request history</h2>
                    <p>{scanCount} requests recorded</p>
                  </div>
                </div>

                {allScans.length ? (
                  <div className="table-scroll">
                    <table className="data-table">
                      <thead>
                        <tr>
                          <th>Website</th>
                          <th>Requested URL</th>
                          <th>Status</th>
                        </tr>
                      </thead>

                      <tbody>
                        {allScans.map((scan) => (
                          <tr key={scan.id}>
                            <td>
                              <strong>{scan.project_name}</strong>
                            </td>
                            <td className="table-muted">
                              {scan.requested_url}
                            </td>
                            <td>
                              <span className={`status status-${scan.status}`}>
                                {scan.status}
                              </span>
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                ) : (
                  <EmptyState
                    title="No scan requests"
                    description="Add a website and submit a scan request to see it here."
                    action="View websites"
                    onAction={() => navigate("projects")}
                  />
                )}
                {scanLastPage > 1 && (
                  <div className="pagination-controls">
                    <button
                      className="button button-outline"
                      disabled={loading || scanPage <= 1}
                      onClick={() =>
                        void loadScans(selectedId, scanPage - 1).catch(handleFailure)
                      }
                    >
                      Previous
                    </button>
                    <span>
                      Page {scanPage} of {scanLastPage}
                    </span>
                    <button
                      className="button button-outline"
                      disabled={loading || scanPage >= scanLastPage}
                      onClick={() =>
                        void loadScans(selectedId, scanPage + 1).catch(handleFailure)
                      }
                    >
                      Next
                    </button>
                  </div>
                )}
              </section>
            </>
          )}

          {view === "settings" && (
            <div className="settings-grid">
              <section className="panel">
                <div className="panel-heading">
                  <div>
                    <h2>Your profile</h2>
                    <p>Account information</p>
                  </div>
                </div>

                <div className="details-list">
                  <div>
                    <span>Name</span>
                    <strong>{user.name}</strong>
                  </div>

                  <div>
                    <span>Email address</span>
                    <strong>{user.email}</strong>
                  </div>
                </div>
              </section>

              <section className="panel">
                <div className="panel-heading">
                  <div>
                    <h2>Workspace access</h2>
                    <p>Organisation memberships</p>
                  </div>
                </div>

                <div className="details-list">
                  {organizations.map((organization) => (
                    <div key={organization.id}>
                      <span>{organization.name}</span>
                      <strong>
                        {organization.is_owner ? "Owner" : "Member"}
                      </strong>
                    </div>
                  ))}
                </div>
              </section>
            </div>
          )}

          <footer className="workspace-footer">
            <span>GapPilot · Development release</span>
            <span>
              {selectedOrganization?.name ?? "Workspace"}
            </span>
          </footer>
        </main>
      </div>

      {showOrganizationForm && (
        <Modal
          title="Create organisation"
          description="Create a separate workspace for your websites."
          onClose={() => setShowOrganizationForm(false)}
        >
          <form onSubmit={createOrganization} className="form-stack">
            <label className="field">
              <span>Organisation name</span>
              <input
                required
                autoFocus
                maxLength={160}
                value={organizationName}
                onChange={(event) =>
                  setOrganizationName(event.target.value)
                }
              />
            </label>

            <div className="modal-actions">
              <button
                type="button"
                className="button button-outline"
                onClick={() => setShowOrganizationForm(false)}
              >
                Cancel
              </button>

              <button
                type="submit"
                className="button button-primary"
                disabled={busy}
              >
                {busy ? "Creating..." : "Create organisation"}
              </button>
            </div>
          </form>
        </Modal>
      )}

      {showProjectForm && (
        <Modal
          title="Add website"
          description="Register a public website under your organisation."
          onClose={() => setShowProjectForm(false)}
        >
          <form onSubmit={createProject} className="form-stack">
            <label className="field">
              <span>Project name</span>
              <input
                required
                autoFocus
                maxLength={160}
                value={projectName}
                onChange={(event) => setProjectName(event.target.value)}
              />
            </label>

            <label className="field">
              <span>Website URL</span>
              <input
                type="url"
                required
                placeholder="https://example.com"
                value={websiteUrl}
                onChange={(event) => setWebsiteUrl(event.target.value)}
              />
              <small>Enter a public HTTP or HTTPS website URL.</small>
            </label>

            <div className="modal-actions">
              <button
                type="button"
                className="button button-outline"
                onClick={() => setShowProjectForm(false)}
              >
                Cancel
              </button>

              <button
                type="submit"
                className="button button-primary"
                disabled={busy}
              >
                {busy ? "Adding..." : "Add website"}
              </button>
            </div>
          </form>
        </Modal>
      )}
    </div>
  );
}

function EmptyState({
  title,
  description,
  action,
  onAction,
}: {
  title: string;
  description: string;
  action: string;
  onAction: () => void;
}) {
  return (
    <div className="empty-state">
      <div className="empty-icon" aria-hidden="true">◇</div>
      <h3>{title}</h3>
      <p>{description}</p>
      <button
        type="button"
        className="button button-primary"
        onClick={onAction}
      >
        {action}
      </button>
    </div>
  );
}

function Modal({
  title,
  description,
  children,
  onClose,
}: {
  title: string;
  description: string;
  children: React.ReactNode;
  onClose: () => void;
}) {
  const dialogRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const previousFocus = document.activeElement as HTMLElement | null;

    const dialog = dialogRef.current;

    if (!dialog) return;

    const focusableSelector =
      'button:not([disabled]), input:not([disabled]), ' +
      'select:not([disabled]), textarea:not([disabled]), ' +
      'a[href], [tabindex]:not([tabindex="-1"])';

    const first = dialog.querySelector<HTMLElement>(
      focusableSelector
    );

    first?.focus();

    function handleKeyDown(event: KeyboardEvent) {
      if (event.key === "Escape") {
        event.preventDefault();
        onClose();
        return;
      }

      if (event.key !== "Tab" || !dialog) return;

      const focusable = Array.from(
        dialog.querySelectorAll<HTMLElement>(focusableSelector)
      );

      if (!focusable.length) {
        event.preventDefault();
        return;
      }

      const firstElement = focusable[0];
      const lastElement = focusable[focusable.length - 1];

      if (
        event.shiftKey &&
        document.activeElement === firstElement
      ) {
        event.preventDefault();
        lastElement.focus();
      } else if (
        !event.shiftKey &&
        document.activeElement === lastElement
      ) {
        event.preventDefault();
        firstElement.focus();
      }
    }

    document.addEventListener("keydown", handleKeyDown);

    return () => {
      document.removeEventListener("keydown", handleKeyDown);
      previousFocus?.focus();
    };
  }, [onClose]);

  return (
    <div className="modal-backdrop">
      <div
        ref={dialogRef}
        className="modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-title"
        aria-describedby="modal-description"
      >
        <div className="modal-heading">
          <div>
            <h2 id="modal-title">{title}</h2>
            <p id="modal-description">{description}</p>
          </div>

          <button
            type="button"
            className="modal-close"
            onClick={onClose}
            aria-label="Close dialog"
          >
            ×
          </button>
        </div>

        {children}
      </div>
    </div>
  );
}
