<?php

declare( strict_types = 1 );

namespace oihana\middleware\helpers\security ;

use oihana\middleware\enums\CspSource ;

/**
 * Tells whether a string is one well-written source of a `Content-Security-Policy` directive.
 *
 * Follows the source grammar of CSP Level 3 (https://www.w3.org/TR/CSP3/#framework-directive-source-list):
 *
 * - a **keyword**, single quotes included: one of the {@see CspSource} constants, in any case;
 * - a **nonce** or a **hash**: `'nonce-<base64>'`, `'sha256-<base64>'`, `'sha384-<base64>'`,
 *   `'sha512-<base64>'`;
 * - a **scheme** alone: `https:`, `data:`, `blob:`;
 * - a **host**, with an optional scheme, port and path: `example.com`, `*.example.com`,
 *   `https://cdn.example.com:8443/js/`, `*`. The port may be `*`. A `*` stands only for the
 *   whole host, or for its first label (`*.example.com`).
 *
 * Refused: an empty string, any whitespace, a `;` or a `,` (they end a source, a directive or a
 * policy), a quote outside a keyword, a nonce or a hash, a `?` or a `#` (a source has no query
 * and no fragment), a `*` anywhere else, a host that is not ASCII (write it in punycode).
 *
 * It says whether a source is **written** right, not whether it is **prudent**: `*`,
 * `https:` and `'unsafe-eval'` are well written. Which sources a policy should refuse is the
 * caller's decision.
 *
 * A bare `self` is well written too: it is a host named "self", not the page's origin. Use
 * {@see CspSource::SELF} for that.
 *
 * Examples:
 * ```php
 * isCspSource( "'self'" ) ;                        // true
 * isCspSource( 'https://www.youtube.com' ) ;       // true
 * isCspSource( '*.googleapis.com' ) ;              // true
 * isCspSource( 'https:' ) ;                        // true
 * isCspSource( 'https://example.com/a.js?v=2' ) ;  // false: a query
 * isCspSource( 'https://a.com https://b.com' ) ;   // false: two sources
 * isCspSource( 'example.com;' ) ;                  // false
 * ```
 *
 * @param string $source The source to check.
 *
 * @return bool Whether it is one well-written source.
 *
 * @author  Marc Alcaraz
 * @package oihana\middleware\helpers\security
 */
function isCspSource( string $source ) :bool
{
    if ( $source === '' )
    {
        return false ;
    }

    if ( in_array( strtolower( $source ) , CspSource::getAll() , true ) )
    {
        return true ;
    }

    // 'nonce-…' and 'sha256-…' / 'sha384-…' / 'sha512-…': a base64 value, at most two '=' at its end.

    if ( preg_match( "/^'(?:nonce|sha256|sha384|sha512)-[A-Za-z0-9+\/_-]+={0,2}'\$/i" , $source ) === 1 )
    {
        return true ;
    }

    // A scheme alone: `https:`, `data:`.

    if ( preg_match( '/^[A-Za-z][A-Za-z0-9+.-]*:$/' , $source ) === 1 )
    {
        return true ;
    }

    // A host, with an optional scheme, port and path. The path takes printable ASCII but for
    // the characters that end a source, a directive or a policy, the quotes, and `?` and `#`.

    return preg_match
    (
        '/^(?:[A-Za-z][A-Za-z0-9+.-]*:\/\/)?(?:\*|(?:\*\.)?[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)*)(?::(?:[0-9]+|\*))?(?:\/[\x21-\x7E]*)?$/' ,
        $source
    ) === 1
    && strpbrk( $source , ";,'\"?#" ) === false ;
}
