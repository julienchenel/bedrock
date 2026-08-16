import type { WpPostListResponse, WpSite } from './types';

/**
 * Tiny typed client for the WordPress REST API.
 *
 * Kept dependency-free on purpose: `fetch` is available in both Node (>=18,
 * which Astro requires) and edge runtimes, so no extra package is needed.
 *
 * The base URL is resolved once per build/runtime from the WP_URL env var. In
 * a static (SSG) build the fetches run at build time.
 */

const WP_URL = (process.env.WP_URL ?? 'http://bedrock.local').replace(/\/$/, '');
const REST_BASE = `${WP_URL}/wp-json`;

if (!WP_URL) {
  throw new Error(
    'WP_URL is not set. Provide it in frontend/.env (see .env.example).'
  );
}

async function request<T>(path: string, searchParams?: Record<string, string>): Promise<T> {
  const url = new URL(path, REST_BASE);
  if (searchParams) {
    for (const [key, value] of Object.entries(searchParams)) {
      url.searchParams.set(key, value);
    }
  }

  const response = await fetch(url, {
    headers: {
      Accept: 'application/json',
    },
  });

  if (!response.ok) {
    throw new Error(
      `WordPress REST request failed: ${response.status} ${response.statusText} for ${url.toString()}`
    );
  }

  return (await response.json()) as T;
}

/** Fetch the most recent published posts. */
export function getPosts(perPage = 10): Promise<WpPostListResponse> {
  return request<WpPostListResponse>('/wp/v2/posts', {
    per_page: String(perPage),
    _embed: '1',
  });
}

/** Fetch the site metadata exposed by the headless mu-plugin. */
export function getSite(): Promise<WpSite> {
  return request<WpSite>('/headless/v1/site');
}
