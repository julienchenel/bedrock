# Headless WordPress + Astro

This repository is configured as a **headless WordPress** setup:

- **Back-end**: [Bedrock](https://roots.io/bedrock/) (WordPress managed with
  Composer). It exposes data through the native WordPress REST API.
- **Front-end**: an [Astro](https://astro.build/) app in `frontend/` that
  fetches the REST API at build time and renders the public site.

```
┌─────────────────────┐        REST (JSON)        ┌──────────────────────┐
│  WordPress (Bedrock)│  /wp-json/wp/v2/*  ──────▶│   Astro frontend     │
│  PHP + MySQL        │  /wp-json/headless/v1/*    │   Static / SSR build │
│  admin + content    │                            │   public site        │
└─────────────────────┘                            └──────────────────────┘
   web/  (Bedrock)                                    frontend/ (Astro)
```

## Repository layout

| Path | Purpose |
| --- | --- |
| `web/app/mu-plugins/headless.php` | Headless contract: CORS allow-list, REST headers, `headless/v1/site` endpoint. |
| `web/app/themes/headless/` | Minimal fallback theme. Redirects direct WP host visits to the frontend. |
| `config/`, `web/`, `composer.json` | Standard Bedrock structure (unchanged). |
| `frontend/` | Astro app consuming the REST API. |
| `frontend/src/lib/wp.ts` | Dependency-free typed REST client (`fetch`). |
| `frontend/src/lib/types.ts` | Minimal types for the WP REST responses. |
| `frontend/src/pages/` | `index.astro` (post list) and `blog/[slug].astro` (single post). |
| `.github/workflows/frontend.yml` | Type-check CI for the Astro app. |

## Back-end setup (WordPress / Bedrock)

1. Follow the standard
   [Bedrock installation](https://roots.io/bedrock/docs/installation/):
   ```bash
   composer install
   cp .env.example .env
   # Fill in DB_* and the salts (https://roots.io/salts.html)
   ```
2. Configure the headless values in `.env`:
   ```dotenv
   WP_HOME='http://bedrock.local'
   FRONTEND_URL='http://localhost:4321'
   # Optional extra CORS origins:
   # HEADLESS_CORS_ORIGINS='http://localhost:4321,http://localhost:3000'
   ```
3. Activate the headless theme and install WordPress:
   ```bash
   wp theme activate headless
   wp core install --url="$WP_HOME" --title="Headless" --admin_user=admin \
       --admin_password=secret --admin_email=admin@example.com
   ```
4. Create a couple of sample posts from the admin or with WP-CLI so the
   frontend has content to render:
   ```bash
   wp post create --post_type=post --post_title="Hello headless" \
       --post_content="First post" --post_status=publish
   ```

The REST API is then available at `http://bedrock.local/wp-json/wp/v2/posts`
and `http://bedrock.local/wp-json/headless/v1/site`.

### How the headless contract works

`web/app/mu-plugins/headless.php` is a must-use plugin, so it is always loaded
and cannot be disabled from the admin. It:

- Replaces WordPress core's permissive CORS header with a configurable
  allow-list built from `FRONTEND_URL` and `HEADLESS_CORS_ORIGINS`.
- Answers CORS `OPTIONS` preflight requests with `204 No Content`.
- Exposes `GET /wp-json/headless/v1/site` returning the site name,
  description, language and timezone so the frontend does not hardcode them.
- Adds an `X-Headless: 1` header to every REST response.

## Front-end setup (Astro)

```bash
cd frontend
cp .env.example .env      # WP_URL=http://bedrock.local
npm install
npm run dev               # http://localhost:4321
```

To produce a static build (requires WordPress to be reachable):

```bash
npm run build
npm run preview
```

### Environment variables

| Var | Where | Example | Purpose |
| --- | --- | --- | --- |
| `WP_URL` | `frontend/.env` | `http://bedrock.local` | Base URL of the WordPress REST API. |
| `SITE_URL` | `frontend/.env` | `http://localhost:4321` | Public frontend URL (canonical links, sitemap). |
| `FRONTEND_URL` | `.env` (Bedrock) | `http://localhost:4321` | Origin allowed by CORS. |
| `HEADLESS_CORS_ORIGINS` | `.env` (Bedrock) | `http://localhost:4321,...` | Extra allowed origins. |

### Type checking

```bash
cd frontend && npm run check
```

This runs `astro check` (TypeScript diagnostics for `.astro`/`.ts` files) and
is also what the `Frontend CI` workflow runs on every push/PR touching
`frontend/`.

## Deployment notes

- Serve the WordPress host on a subdomain or path (e.g. `cms.example.com`)
  and the Astro build on the main domain (e.g. `www.example.com`).
- The current Astro config is `output: 'static'`. For on-demand rendering
  (e.g. preview drafts), switch to the `server` adapter and read `WP_URL` at
  request time instead of build time.
- The static build fetches the REST API at build time, so it needs network
  access to WordPress during `npm run build`. The CI job intentionally only
  type-checks, because there is no WordPress instance in CI.
