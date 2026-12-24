export class ApiError extends Error {
  constructor(
    public status: number,
    message: string,
    public errors?: Record<string, string[]>
  ) {
    super(message);
    this.name = "ApiError";
  }
}

let csrfToken: string | null = null;

export async function initializeCsrf(): Promise<void> {
  const response = await fetch("/api/v1/auth/csrf", {
    credentials: "same-origin",
    cache: "no-store",
  });

  if (!response.ok) {
    throw new ApiError(
      response.status,
      "Unable to initialise your session."
    );
  }

  const data = await response.json();

  if (typeof data.csrf_token !== "string") {
    throw new ApiError(500, "Invalid session response.");
  }

  csrfToken = data.csrf_token;
}

export function clearCsrf(): void {
  csrfToken = null;
}

export async function apiRequest<T>(
  path: string,
  options: RequestInit = {}
): Promise<T> {
  if (
    path.startsWith("/") ||
    path.includes("..") ||
    path.includes("?") ||
    path.includes("#")
  ) {
    throw new ApiError(400, "Invalid API path.");
  }

  const method = (options.method ?? "GET").toUpperCase();

  const mutating = !["GET", "HEAD"].includes(method);

  if (mutating && !csrfToken) {
    await initializeCsrf();
  }

  const headers = new Headers(options.headers);

  headers.set("Accept", "application/json");

  if (options.body) {
    headers.set("Content-Type", "application/json");
  }

  if (mutating && csrfToken) {
    headers.set("X-CSRF-TOKEN", csrfToken);
  }

  const response = await fetch(`/api/v1/${path}`, {
    ...options,
    method,
    headers,
    credentials: "same-origin",
    cache: "no-store",
  });

  const data = await response.json().catch(() => ({}));

  if (response.status === 419) {
    clearCsrf();

    throw new ApiError(
      419,
      "Your session has expired. Please try again."
    );
  }

  if (!response.ok) {
    throw new ApiError(
      response.status,
      typeof data.message === "string"
        ? data.message
        : "The request could not be completed.",
      data.errors
    );
  }

  if (
    path === "auth/login" ||
    path === "auth/register" ||
    path === "auth/logout"
  ) {
    clearCsrf();
  }

  return data as T;
}

export function errorMessage(error: unknown): string {
  if (error instanceof ApiError) {
    if (error.errors) {
      const first = Object.values(error.errors).flat()[0];
      if (first) return first;
    }

    return error.message;
  }

  return "Something went wrong. Please try again.";
}
