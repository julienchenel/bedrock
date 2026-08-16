/**
 * Minimal type definitions for the WordPress REST API responses consumed by
 * this frontend. Only the fields actually rendered are typed; the rest is
 * ignored on purpose to keep the contract narrow and stable.
 *
 * Reference: https://developer.wordpress.org/rest-api/reference/
 */

export interface WpRendered {
  /** Raw HTML, already rendered by WordPress (apply_filters 'the_content' etc.) */
  rendered: string;
  protected?: boolean;
}

export interface WpAuthor {
  /** WP author user ID */
  id: number;
  name: string;
  /** URL of the author archive page on the WordPress host */
  link: string;
}

export interface WpFeaturedImage {
  id: number;
  source_url: string;
  alt_text: string;
}

export interface WpTerm {
  id: number;
  name: string;
  slug: string;
  taxonomy: string;
  link: string;
}

export interface WpPost {
  id: number;
  date: string;
  date_gmt: string;
  modified: string;
  slug: string;
  link: string;
  title: WpRendered;
  content: WpRendered;
  excerpt: WpRendered;
  author: number;
  featured_media: number;
  sticky: boolean;
  /** Present when the request used ?_embed=1 */
  _embedded?: {
    author?: WpAuthor[];
    'wp:featuredmedia'?: WpFeaturedImage[];
    'wp:term'?: WpTerm[][];
  };
}

export interface WpSite {
  name: string;
  description: string;
  language: string;
  timezone: string;
  url: string;
}

/** Shape returned by WP REST list endpoints: an array of posts. */
export type WpPostListResponse = WpPost[];
