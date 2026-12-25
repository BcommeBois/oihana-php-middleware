<?php

declare( strict_types = 1 );

namespace oihana\middleware\helpers\cors ;

use InvalidArgumentException ;

use Psr\Http\Message\ResponseInterface ;
use Psr\Http\Message\ServerRequestInterface ;

use oihana\enums\Char ;
use oihana\enums\http\HttpHeader ;
use oihana\enums\http\HttpMethod ;
use oihana\middleware\enums\CorsOption ;

/**
 * Applies the CORS response headers to a PSR-7 `Response`, including
 * preflight handling.
 *
 * Returns a new `ResponseInterface` (PSR-7 immutable) — the input
 * response is never mutated. The status code of the response is **not**
 * altered: callers wiring the helper inside a middleware decide whether
 * to short-circuit the preflight with a 204 or proceed to the next
 * handler.
 *
 * Algorithm:
 *
 * 1. No `allowedOrigins` (or an empty list) ⇒ the response is returned
 *    untouched.
 * 2. Resolves the `Access-Control-Allow-Origin` value:
 *    - `allowedOrigins: '*'` ⇒ `Allow-Origin: *`, no `Vary`, on every
 *      response — even to a request without an `Origin`. Throws when a
 *      CORS request meets `allowCredentials: true` (browsers reject this
 *      combination).
 *    - `allowedOrigins: ['https://app.example.com', ...]` ⇒ `Vary: Origin`
 *      on every response, plus `Allow-Origin: <origin>` when the request
 *      origin is in the list. The steps below only concern an allowed
 *      origin.
 * 3. When credentials are enabled, emits
 *    `Access-Control-Allow-Credentials: true`.
 * 4. When `exposedHeaders` is non-empty, emits
 *    `Access-Control-Expose-Headers: …`.
 * 5. If the request is a preflight (`OPTIONS` method + non-empty
 *    `Access-Control-Request-Method` header), additionally emits:
 *    - `Access-Control-Allow-Methods` from `allowedMethods` if set.
 *    - `Access-Control-Allow-Headers` from `allowedHeaders` if set,
 *      otherwise echoes back the client's
 *      `Access-Control-Request-Headers` (if any).
 *    - `Access-Control-Max-Age` from `maxAge` if a positive int.
 *
 * Why the headers of step 2 do not wait for an `Origin` : a browser keeps
 * the answer to a plain `<img>` or `<video>`, which sends none, and uses
 * it again for the same address read with the `crossorigin` attribute.
 * Without `Allow-Origin: *`, or `Vary: Origin` to tell the two apart, this
 * second reading is refused as long as the first answer is kept. Call the
 * helper on every response, not only on those of a CORS request.
 *
 * Option keys are exposed as typed constants on {@see CorsOption}.
 *
 * @example
 * ```php
 * use function oihana\middleware\helpers\cors\applyCorsHeaders;
 * use oihana\middleware\enums\CorsOption;
 *
 * $response = applyCorsHeaders( $request , $response , [
 *     CorsOption::ALLOWED_ORIGINS   => [ 'https://app.example.com' ],
 *     CorsOption::ALLOWED_METHODS   => [ 'GET', 'POST', 'DELETE' ],
 *     CorsOption::ALLOWED_HEADERS   => [ 'Authorization', 'Content-Type' ],
 *     CorsOption::ALLOW_CREDENTIALS => true,
 *     CorsOption::MAX_AGE           => 3600,
 * ]) ;
 * ```
 *
 * @param ServerRequestInterface $request The incoming PSR-7 request.
 * @param ResponseInterface $response The PSR-7 response to augment.
 * @param array<string, mixed> $options Map of CORS options keyed by {@see CorsOption} constants.
 *
 * @return ResponseInterface A new response with the CORS headers applied (or unchanged when no origin is configured).
 *
 * @throws InvalidArgumentException When a CORS request meets `allowedOrigins: '*'` combined with `allowCredentials: true`.
 *
 * @author  Marc Alcaraz
 * @package oihana\middleware\helpers\cors
 */
function applyCorsHeaders( ServerRequestInterface $request , ResponseInterface $response , array $options = [] ) :ResponseInterface
{
    $allowedOrigins = $options[ CorsOption::ALLOWED_ORIGINS   ] ?? null ;
    $credentials    = ( $options[ CorsOption::ALLOW_CREDENTIALS ] ?? false ) === true ;
    $origin         = $request->getHeaderLine( HttpHeader::ORIGIN ) ;

    // Resolve the Access-Control-Allow-Origin value.
    if ( $allowedOrigins === Char::ASTERISK )
    {
        if ( $credentials )
        {
            // Not a CORS request — the misconfiguration does not concern it.
            if ( $origin === Char::EMPTY )
            {
                return $response ;
            }

            throw new InvalidArgumentException
            (
                'CORS: `allowedOrigins: "*"` and `allowCredentials: true` cannot be combined ' .
                '— browsers reject this configuration. Either list explicit origins or drop credentials.'
            ) ;
        }

        // The same answer for everyone, with or without an `Origin`.
        $allowOriginValue = Char::ASTERISK ;
    }
    elseif ( is_array( $allowedOrigins ) && $allowedOrigins !== [] )
    {
        // The answer depends on the origin, even when this one gets nothing.
        $vary = array_map
        (
            static fn( string $name ) :string => strtolower( trim( $name ) ) ,
            explode( Char::COMMA , $response->getHeaderLine( HttpHeader::VARY ) ) ,
        ) ;

        if ( !in_array( strtolower( HttpHeader::ORIGIN ) , $vary , true ) && !in_array( Char::ASTERISK , $vary , true ) )
        {
            $response = $response->withAddedHeader( HttpHeader::VARY , HttpHeader::ORIGIN ) ;
        }

        // Not a CORS request, or origin not allowed. The caller's routing
        // logic decides the 403 / 200 outcome separately.
        if ( $origin === Char::EMPTY || !in_array( $origin , $allowedOrigins , true ) )
        {
            return $response ;
        }

        $allowOriginValue = $origin ;
    }
    else
    {
        return $response ;
    }

    $response = $response->withHeader( HttpHeader::ACCESS_CONTROL_ALLOW_ORIGIN , $allowOriginValue ) ;

    if ( $credentials )
    {
        $response = $response->withHeader( HttpHeader::ACCESS_CONTROL_ALLOW_CREDENTIALS , 'true' ) ;
    }

    $exposedHeaders = $options[ CorsOption::EXPOSED_HEADERS ] ?? [] ;

    if ( is_array( $exposedHeaders ) && $exposedHeaders !== [] )
    {
        $response = $response->withHeader
        (
            HttpHeader::ACCESS_CONTROL_EXPOSE_HEADERS ,
            implode( ', ' , $exposedHeaders ) ,
        ) ;
    }

    // Preflight: emit Allow-Methods, Allow-Headers, Max-Age.
    $isPreflight =
        $request->getMethod() === HttpMethod::OPTIONS &&
        $request->getHeaderLine( HttpHeader::ACCESS_CONTROL_REQUEST_METHOD ) !== '' ;

    if ( $isPreflight )
    {
        $allowedMethods = $options[ CorsOption::ALLOWED_METHODS ] ?? [] ;

        if ( is_array( $allowedMethods ) && $allowedMethods !== [] )
        {
            $response = $response->withHeader
            (
                HttpHeader::ACCESS_CONTROL_ALLOW_METHODS ,
                implode( ', ' , $allowedMethods ) ,
            ) ;
        }

        $allowedHeaders = $options[ CorsOption::ALLOWED_HEADERS ] ?? null ;

        if ( is_array( $allowedHeaders ) && $allowedHeaders !== [] )
        {
            $response = $response->withHeader
            (
                HttpHeader::ACCESS_CONTROL_ALLOW_HEADERS ,
                implode( ', ' , $allowedHeaders ) ,
            ) ;
        }
        else
        {
            // Echo back the client's Access-Control-Request-Headers, if any.
            $requested = $request->getHeaderLine( HttpHeader::ACCESS_CONTROL_REQUEST_HEADERS ) ;

            if ( $requested !== '' )
            {
                $response = $response->withHeader( HttpHeader::ACCESS_CONTROL_ALLOW_HEADERS , $requested ) ;
            }
        }

        $maxAge = $options[ CorsOption::MAX_AGE ] ?? null ;

        if ( is_int( $maxAge ) && $maxAge > 0 )
        {
            $response = $response->withHeader
            (
                HttpHeader::ACCESS_CONTROL_MAX_AGE ,
                (string) $maxAge ,
            ) ;
        }
    }

    return $response ;
}
