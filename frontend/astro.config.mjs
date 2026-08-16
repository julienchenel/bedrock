import { defineConfig } from 'astro/config';

// The frontend talks to WordPress over its native REST API.
// WP_URL is read at build time; for SSR you may want a runtime config instead.
const wpUrl = process.env.WP_URL ?? 'http://bedrock.local';

// https://astro.build/config
export default defineConfig({
  // In production the frontend is served on a different origin than WordPress,
  // so we point Astro's `site` at the public frontend URL for canonical URLs
  // and sitemaps.
  site: process.env.SITE_URL ?? 'http://localhost:4321',
  server: {
    host: true,
    port: 4321,
  },
  vite: {
    define: {
      // Expose the WordPress REST base to client code if needed later.
      'import.meta.env.WP_URL': JSON.stringify(wpUrl),
    },
  },
});
