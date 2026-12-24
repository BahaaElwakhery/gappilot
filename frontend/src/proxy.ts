import { NextRequest, NextResponse } from "next/server";

export async function proxy(request: NextRequest) {
  const upstream = process.env.GAPPILOT_LARAVEL_API_URL;

  if (!upstream) {
    return new NextResponse("Authentication service unavailable.", {
      status: 503,
      headers: {
        "Cache-Control": "no-store",
      },
    });
  }

  let destination: URL;

  try {
    destination = new URL(upstream);
  } catch {
    return new NextResponse("Invalid authentication configuration.", {
      status: 503,
    });
  }

  if (
    destination.protocol !== "http:" ||
    !["127.0.0.1", "localhost", "::1"].includes(destination.hostname) ||
    destination.username ||
    destination.password ||
    destination.pathname !== "/" ||
    destination.search ||
    destination.hash
  ) {
    return new NextResponse("Invalid authentication configuration.", {
      status: 503,
    });
  }

  const sessionCookieName =
    process.env.GAPPILOT_SESSION_COOKIE_NAME;

  if (!sessionCookieName) {
    return new NextResponse("Session configuration unavailable.", {
      status: 503,
    });
  }

  const sessionCookie = request.cookies.get(sessionCookieName);

  if (!sessionCookie) {
    return NextResponse.redirect(new URL("/login", request.url));
  }

  const cookie = `${sessionCookieName}=${sessionCookie.value}`;

  try {
    const response = await fetch(
      new URL("/api/v1/auth/me", destination),
      {
        method: "GET",
        headers: {
          Accept: "application/json",
          Cookie: cookie,
        },
        redirect: "manual",
        cache: "no-store",
        signal: AbortSignal.timeout(8000),
      }
    );

    if (response.status === 401 || response.status === 419) {
      return NextResponse.redirect(new URL("/login", request.url));
    }

    if (!response.ok) {
      return new NextResponse("Authentication verification failed.", {
        status: 503,
      });
    }

    const next = NextResponse.next();

    next.headers.set("Cache-Control", "private, no-store");

    return next;
  } catch {
    return new NextResponse("Authentication service unavailable.", {
      status: 503,
    });
  }
}

export const config = {
  matcher: ["/dashboard/:path*"],
};
