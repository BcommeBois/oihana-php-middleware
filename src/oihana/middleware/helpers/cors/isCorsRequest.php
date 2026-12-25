<?php

declare( strict_types = 1 );

namespace oihana\middleware\helpers\cors ;

use Psr\Http\Message\ServerRequestInterface ;

use oihana\enums\http\HttpHeader ;

/**
 * Tells whether the incoming request carries an `Origin` header — the
 * de-facto signal of a cross-origin browser request.
 *
 * Useful to log, count or refuse the cross-origin requests. It must not
 * decide whether {@see applyCorsHeaders()} is called : that helper marks
 * every response, because a browser may use the answer to a request without
 * an origin again for one that has it. Pure predicate — no side effects, no
 * header injection.
 *
 * @example
 * ```php
 * use oihana\enums\http\HttpHeader ;
 *
 * use function oihana\middleware\helpers\cors\isCorsRequest ;
 *
 * if ( isCorsRequest( $request ) )
 * {
 *     $logger->info( 'cross-origin request' , [ 'origin' => $request->getHeaderLine( HttpHeader::ORIGIN ) ] ) ;
 * }
 * ```
 *
 * @param ServerRequestInterface $request The incoming PSR-7 request.
 *
 * @return bool `true` when the request carries an `Origin` header.
 *
 * @author  Marc Alcaraz
 * @package oihana\middleware\helpers\cors
 */
function isCorsRequest( ServerRequestInterface $request ) : bool
{
    return $request->hasHeader( HttpHeader::ORIGIN ) ;
}
