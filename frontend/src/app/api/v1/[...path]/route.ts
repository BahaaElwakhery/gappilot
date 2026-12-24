import { NextRequest, NextResponse } from "next/server";


type Context = {
  params: Promise<{ path: string[] }>;
};

const allowed: Array<[RegExp, string[]]> = [
  [/^auth\/csrf$/, ["GET"]],
  [/^auth\/register$/, ["POST"]],
  [/^auth\/login$/, ["POST"]],
  [/^auth\/logout$/, ["POST"]],

  [/^auth\/forgot-password$/, ["POST"]],
  [/^auth\/reset-password$/, ["POST"]],
  [/^auth\/verification-status$/, ["GET"]],
  [/^auth\/resend-verification$/, ["POST"]],
  [/^auth\/verify-email\/[0-9]+\/[0-9a-f]{40}$/, ["POST"]],

  [/^auth\/me$/, ["GET"]],
  [/^organizations$/, ["GET", "POST"]],
  [/^organizations\/[0-9a-f-]{36}\/scans$/, ["GET"]],
  [/^organizations\/[0-9a-f-]{36}$/, ["GET"]],
  [/^organizations\/[0-9a-f-]{36}\/projects$/, ["GET", "POST"]],
  [/^organizations\/[0-9a-f-]{36}\/projects\/[0-9a-f-]{36}$/, ["GET"]],
  [/^organizations\/[0-9a-f-]{36}\/projects\/[0-9a-f-]{36}\/scans$/, ["GET", "POST"]],
];

function isAllowed(path: string, method: string): boolean {
  return allowed.some(([pattern, methods]) =>
    pattern.test(path) && methods.includes(method)
  );
}

async function handler(request: NextRequest, context: Context) {
  const { path } = await context.params;
  const joined = path.join("/");

  if (!isAllowed(joined, request.method)) {
    return NextResponse.json(
      { message: "Not found." },
      { status: 404 }
    );
  }

  const MAX_BODY_BYTES = 65536;

  const contentLength = request.headers.get("content-length");

  if (contentLength !== null) {
    if (
      !/^\d+$/.test(contentLength) ||
      !Number.isSafeInteger(Number(contentLength)) ||
      Number(contentLength) > MAX_BODY_BYTES
    ) {
      return NextResponse.json(
        { message: "Request body too large." },
        { status: 413 }
      );
    }
  }

  let requestBody: Uint8Array<ArrayBuffer> | undefined;

  if (request.method !== "GET" && request.method !== "HEAD") {
    const reader = request.body?.getReader();

    if (reader) {
      const chunks: Uint8Array[] = [];
      let total = 0;

      try {
        while (true) {
          const { done, value } = await reader.read();

          if (done) break;

          total += value.byteLength;

          if (total > MAX_BODY_BYTES) {
            await reader.cancel();

            return NextResponse.json(
              { message: "Request body too large." },
              { status: 413 }
            );
          }

          chunks.push(value);
        }
      } finally {
        reader.releaseLock();
      }

      requestBody = new Uint8Array(total);

      let offset = 0;

      for (const chunk of chunks) {
        requestBody.set(chunk, offset);
        offset += chunk.byteLength;
      }
    }
  }

  const upstream = process.env.GAPPILOT_LARAVEL_API_URL;

  if (!upstream) {
    return NextResponse.json(
      { message: "API service unavailable." },
      { status: 503 }
    );
  }

  const target = new URL(
    `/api/v1/${joined}${request.nextUrl.search}`,
    upstream
  );

  const configured = new URL(upstream);

  if (
    configured.protocol !== "http:" ||
    !["127.0.0.1", "localhost", "::1"].includes(configured.hostname) ||
    configured.username ||
    configured.password ||
    configured.pathname !== "/" ||
    configured.search ||
    configured.hash
  ) {
    return NextResponse.json(
      { message: "Invalid API configuration." },
      { status: 503 }
    );
  }

  const headers = new Headers();

  for (const name of [
    "accept",
    "content-type",
    "cookie",
    "x-csrf-token",
    "x-xsrf-token",
  ]) {
    const value = request.headers.get(name);
    if (value) headers.set(name, value);
  }

  headers.set("accept", "application/json");

  const body =
    request.method === "GET" || request.method === "HEAD"
      ? undefined
      : requestBody;

  try {
    const response = await fetch(target, {
      method: request.method,
      headers,
      body,
      redirect: "manual",
      cache: "no-store",
      signal: AbortSignal.timeout(15000),
    });

    const outputHeaders = new Headers();

    for (const name of [
      "content-type",
      "cache-control",
    ]) {
      const value = response.headers.get(name);
      if (value) outputHeaders.set(name, value);
    }

    for (const cookie of response.headers.getSetCookie()) {
      outputHeaders.append("set-cookie", cookie);
    }

    outputHeaders.set("cache-control", "no-store");

    return new NextResponse(response.body, {
      status: response.status,
      headers: outputHeaders,
    });
  } catch {
    return NextResponse.json(
      { message: "API service unavailable." },
      { status: 502 }
    );
  }
}

export const GET = handler;
export const POST = handler;
