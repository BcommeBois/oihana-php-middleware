<?php

declare( strict_types = 1 );

namespace oihana\middleware\helpers\security ;

/**
 * Reads the value of a `Content-Security-Policy` header into its directives.
 *
 * The reverse of {@see buildCspHeader()}: where the builder writes a policy, this reads the one a
 * server sends, so that it can be compared with what was meant.
 *
 * Read as a browser reads it (CSP Level 3, "parse a serialized CSP"):
 * - directives are split on `;`, a directive's name from its sources on whitespace;
 * - **names are lowercased**: a browser matches them without case;
 * - **a directive written twice: the first counts**, the second is ignored, as a browser does;
 * - a directive without sources (`upgrade-insecure-requests`) maps to an empty list;
 * - sources are kept as written, in their order, without being judged: see
 *   {@see isCspSource()} for that.
 *
 * One policy. A header holding several policies separated by `,` (two headers folded into one)
 * is split on `,` first, each part read by itself.
 *
 * Examples:
 * ```php
 * parseCspHeader( "default-src 'self'; script-src 'self' https://cdn.example.com; upgrade-insecure-requests" ) ;
 * // [ 'default-src' => [ "'self'" ] , 'script-src' => [ "'self'" , 'https://cdn.example.com' ] , 'upgrade-insecure-requests' => [] ]
 *
 * parseCspHeader( "Script-Src 'self'; script-src *" ) ;
 * // [ 'script-src' => [ "'self'" ] ]
 *
 * parseCspHeader( '' ) ;
 * // []
 * ```
 *
 * @param string $value The value of the header, without its name.
 *
 * @return array<string, list<string>> Directive name => its sources.
 *
 * @author  Marc Alcaraz
 * @package oihana\middleware\helpers\security
 */
function parseCspHeader( string $value ) :array
{
    $directives = [] ;

    foreach ( explode( ';' , $value ) as $directive )
    {
        $tokens = preg_split( '/[\t\n\f\r ]+/' , trim( $directive , " \t\n\f\r" ) , -1 , PREG_SPLIT_NO_EMPTY ) ?: [] ;

        if ( $tokens === [] )
        {
            continue ;
        }

        $name = strtolower( array_shift( $tokens ) ) ;

        if ( array_key_exists( $name , $directives ) )
        {
            continue ;
        }

        $directives[ $name ] = $tokens ;
    }

    return $directives ;
}
