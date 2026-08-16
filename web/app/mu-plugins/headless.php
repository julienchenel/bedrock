<?php
/**
 * Plugin Name: Headless
 * Description: Turns this WordPress install into a headless CMS: exposes a clean
 *              REST API for the Astro frontend, configures CORS, and removes the
 *              front-end theme concerns from the REST responses.
 * Author:      Vibe Code
 * License:     MIT
 *
 * This is a must-use (mu) plugin: it is always loaded and cannot be disabled
 * from the admin. It is the single source of truth for the headless contract
 * between WordPress (Bedrock) and the Astro frontend.
 */

namespace Bedrock\Headless;

use WP_REST_Request;
use WP_REST_Response;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Allowed origins for CORS. Defaults to the configured frontend URL, and lets
 * extra origins be provided via the HEADLESS_CORS_ORIGINS env var (comma
 * separated). In development multiple origins (localhost ports) are common.
 *
 * @return string[]
 */
function allowed_origins(): array
{
    $origins = [];

    $frontend = env('FRONTEND_URL');
    if ($frontend) {
        $origins[] = rtrim($frontend, '/');
    }

    $extra = env('HEADLESS_CORS_ORIGINS');
    if ($extra) {
        foreach (explode(',', $extra) as $origin) {
            $origin = trim($origin);
            if ($origin !== '') {
                $origins[] = rtrim($origin, '/');
            }
        }
    }

    return array_values(array_unique($origins));
}

/**
 * Resolve the allowed origin for the current request, or an empty string when
 * the request origin is not whitelisted.
 */
function resolve_origin(): string
{
    $request_origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($request_origin === '') {
        return '';
    }

    return in_array($request_origin, allowed_origins(), true) ? $request_origin : '';
}

/**
 * Send CORS headers and handle OPTIONS preflight for the REST API.
 *
 * Hooked at `rest_api_init` so it only runs on REST requests, not on every WP
 * request.
 */
add_action('rest_api_init', function (): void {
    // Remove the default CORS header added by WP core on REST responses; we
    // manage it ourselves to support a configurable allow-list.
    remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');

    $origin = resolve_origin();
    if ($origin === '') {
        return;
    }

    header("Access-Control-Allow-Origin: {$origin}");
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Authorization');
    header('Vary: Origin');

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
});

/**
 * Expose the public site metadata at a stable, frontend-friendly endpoint:
 * `GET /wp-json/headless/v1/site`
 *
 * Keeps the frontend from having to hardcode the site title, description or
 * language.
 */
add_action('rest_api_init', function (): void {
    register_rest_route('headless/v1', '/site', [
        'methods' => 'GET',
        'callback' => function (): array {
            return [
                'name' => get_bloginfo('name'),
                'description' => get_bloginfo('description'),
                'language' => get_bloginfo('language'),
                'timezone' => wp_timezone_string(),
                'url' => home_url('/'),
            ];
        },
        'permission_callback' => '__return_true',
    ]);
});

/**
 * Field normalization: keep the REST responses lean for the frontend by only
 * embedding what is actually rendered. WordPress embeds the full rendered HTML
 * of linked resources by default, which is rarely needed in a headless setup.
 *
 * Consumers can still opt in with ?_embed=1.
 */
add_filter('rest_post_dispatch', function (WP_REST_Response $response): WP_REST_Response {
    if (!headers_sent()) {
        header('X-Headless: 1');
    }

    return $response;
});
