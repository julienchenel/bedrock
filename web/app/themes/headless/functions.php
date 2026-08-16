<?php

/**
 * Theme Name: Headless
 * Description: Minimal theme for a headless WordPress install. It only renders
 *              a fallback page directing visitors (and crawlers) to the Astro
 *              frontend. All actual rendering is done by Astro.
 * Author:      Vibe Code
 * License:     MIT
 *
 * This theme is intentionally empty: the site is served by the Astro frontend
 * in `frontend/`. It exists only so WordPress has a valid active theme, and to
 * provide a sensible fallback for direct visits to the WordPress host.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Render a minimal fallback page. Used only when a request reaches the theme
 * renderer (e.g. direct access to a WP URL), not for REST API calls.
 */
add_action('template_redirect', function (): void {
    if (defined('REST_REQUEST') && REST_REQUEST) {
        return;
    }

    $frontend = function_exists('Env\env') ? \Env\env('FRONTEND_URL') : '';
    $frontend = $frontend ?: home_url('/');

    http_response_code(302);
    header('Location: ' . $frontend);
    exit;
});
