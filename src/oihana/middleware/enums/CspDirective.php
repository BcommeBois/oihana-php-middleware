<?php

namespace oihana\middleware\enums ;

use oihana\reflect\traits\ConstantsTrait ;

/**
 * Canonical directive names for the `Content-Security-Policy` HTTP response header.
 *
 * Exposed for typed composition with {@see buildCspHeader()} so callers
 * can author CSP policies without scattering magic strings.
 *
 * The `-elem` and `-attr` names are the ones browsers write in their violation reports
 * (`effective-directive`, `effectiveDirective`): a refused `<script src>` is reported as
 * `script-src-elem` even when the policy only declares `script-src`.
 *
 * Covers the most commonly used CSP Level 3 directives. The list is not
 * exhaustive — when a less common directive is needed, callers can pass
 * the raw directive name as a string to `buildCspHeader()`; the enum is
 * a convenience, not a closed vocabulary.
 *
 * See the W3C Content Security Policy Level 3 specification:
 * https://www.w3.org/TR/CSP3/
 *
 * @author  Marc Alcaraz
 * @package oihana\middleware\enums
 */
class CspDirective
{
    use ConstantsTrait ;

    /**
     * `default-src` — fallback for the other fetch directives.
     */
    public const string DEFAULT_SRC = 'default-src' ;

    /**
     * `script-src` — sources for JavaScript.
     */
    public const string SCRIPT_SRC = 'script-src' ;

    /**
     * `script-src-elem` — sources for `<script>` elements. Falls back to `script-src`. The name a
     * browser gives in a violation report for a refused `<script src>`.
     */
    public const string SCRIPT_SRC_ELEM = 'script-src-elem' ;

    /**
     * `script-src-attr` — sources for inline event handlers (`onclick="…"`). Falls back to `script-src`.
     */
    public const string SCRIPT_SRC_ATTR = 'script-src-attr' ;

    /**
     * `style-src` — sources for stylesheets.
     */
    public const string STYLE_SRC = 'style-src' ;

    /**
     * `style-src-elem` — sources for `<style>` and `<link rel="stylesheet">` elements. Falls back to `style-src`.
     */
    public const string STYLE_SRC_ELEM = 'style-src-elem' ;

    /**
     * `style-src-attr` — sources for inline `style="…"` attributes. Falls back to `style-src`.
     */
    public const string STYLE_SRC_ATTR = 'style-src-attr' ;

    /**
     * `img-src` — sources for images.
     */
    public const string IMG_SRC = 'img-src' ;

    /**
     * `font-src` — sources for fonts.
     */
    public const string FONT_SRC = 'font-src' ;

    /**
     * `connect-src` — sources for XHR / fetch / WebSocket / EventSource.
     */
    public const string CONNECT_SRC = 'connect-src' ;

    /**
     * `media-src` — sources for `<audio>`, `<video>`, `<track>`.
     */
    public const string MEDIA_SRC = 'media-src' ;

    /**
     * `object-src` — sources for `<object>`, `<embed>`, `<applet>`. Setting this to `'none'` is strongly recommended.
     */
    public const string OBJECT_SRC = 'object-src' ;

    /**
     * `frame-src` — sources allowed in nested browsing contexts (`<iframe>`, `<frame>`).
     */
    public const string FRAME_SRC = 'frame-src' ;

    /**
     * `child-src` — sources for nested browsing contexts and workers, where `frame-src` or `worker-src` are absent.
     */
    public const string CHILD_SRC = 'child-src' ;

    /**
     * `worker-src` — sources for Workers, SharedWorkers, ServiceWorkers.
     */
    public const string WORKER_SRC = 'worker-src' ;

    /**
     * `manifest-src` — sources for the application manifest.
     */
    public const string MANIFEST_SRC = 'manifest-src' ;

    /**
     * `base-uri` — restricts URLs the `<base>` element can use.
     */
    public const string BASE_URI = 'base-uri' ;

    /**
     * `form-action` — restricts URLs that can be used as the target of form submissions.
     */
    public const string FORM_ACTION = 'form-action' ;

    /**
     * `frame-ancestors` — restricts which parents may embed this page. Replaces `X-Frame-Options`.
     */
    public const string FRAME_ANCESTORS = 'frame-ancestors' ;

    /**
     * `report-uri` — endpoint URL for policy violation reports. Deprecated in CSP3 (use `REPORT_TO`), kept for compatibility.
     */
    public const string REPORT_URI = 'report-uri' ;

    /**
     * `report-to` — endpoint identifier (declared via the `Report-To` header) for policy violation reports.
     */
    public const string REPORT_TO = 'report-to' ;

    /**
     * `upgrade-insecure-requests` — instructs the browser to upgrade HTTP requests to HTTPS automatically.
     */
    public const string UPGRADE_INSECURE_REQUESTS = 'upgrade-insecure-requests' ;
}
