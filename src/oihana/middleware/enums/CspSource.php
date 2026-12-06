<?php

namespace oihana\middleware\enums ;

use oihana\reflect\traits\ConstantsTrait ;

/**
 * The keyword sources of a `Content-Security-Policy`, single quotes included.
 *
 * A keyword is written between single quotes: `'self'` is the page's own origin, while a bare
 * `self` is a host named "self". Writing them from these constants keeps the quotes right.
 *
 * Used as the sources of {@see buildCspHeader()}, and recognised by {@see isCspSource()}.
 *
 * See the W3C Content Security Policy Level 3 specification, "keyword-source":
 * https://www.w3.org/TR/CSP3/#grammardef-keyword-source
 *
 * @author  Marc Alcaraz
 * @package oihana\middleware\enums
 */
class CspSource
{
    use ConstantsTrait ;

    /**
     * `'none'` — nothing is allowed. Alone in its directive.
     */
    public const string NONE = "'none'" ;

    /**
     * `'report-sample'` — a violation report carries the first characters of the refused code.
     */
    public const string REPORT_SAMPLE = "'report-sample'" ;

    /**
     * `'self'` — the page's own origin (scheme, host and port).
     */
    public const string SELF = "'self'" ;

    /**
     * `'strict-dynamic'` — a script trusted by a nonce or a hash may load further scripts.
     */
    public const string STRICT_DYNAMIC = "'strict-dynamic'" ;

    /**
     * `'unsafe-eval'` — allows `eval()` and the like.
     */
    public const string UNSAFE_EVAL = "'unsafe-eval'" ;

    /**
     * `'unsafe-hashes'` — lets a hash allow an inline event handler or `style` attribute.
     */
    public const string UNSAFE_HASHES = "'unsafe-hashes'" ;

    /**
     * `'unsafe-inline'` — allows inline `<script>`, `<style>`, event handlers and `style` attributes.
     */
    public const string UNSAFE_INLINE = "'unsafe-inline'" ;

    /**
     * `'wasm-unsafe-eval'` — allows WebAssembly compilation, and nothing else of `eval()`.
     */
    public const string WASM_UNSAFE_EVAL = "'wasm-unsafe-eval'" ;
}
