# Headless theme

Minimal WordPress theme used only so the headless install has a valid active
theme. The actual front-end is rendered by the Astro app in `../../frontend/`.

Direct visits to the WordPress host are redirected to the configured
`FRONTEND_URL` via `template_redirect` in `functions.php`.
