<?php

namespace tests\oihana\middleware\helpers\security ;

use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

use oihana\middleware\enums\CspSource ;

use function oihana\middleware\helpers\security\isCspSource ;

/**
 * Unit coverage for {@see \oihana\middleware\helpers\security\isCspSource()}.
 */
class IsCspSourceTest extends TestCase
{
    /**
     * @return array<string, array{0: string}>
     */
    public static function wellWritten() :array
    {
        return
        [
            'self'                       => [ "'self'" ] ,
            'none'                       => [ "'none'" ] ,
            'unsafe-inline'              => [ "'unsafe-inline'" ] ,
            'a keyword in capitals'      => [ "'SELF'" ] ,
            'a nonce'                    => [ "'nonce-r4nd0m+/_-=='" ] ,
            'a sha256 hash'              => [ "'sha256-B2yPHKaXnvFWtRChIbabYmUBFZdVfKKXHbWtWidDVF8='" ] ,
            'a sha384 hash'              => [ "'sha384-abc'" ] ,
            'a sha512 hash'              => [ "'sha512-abc'" ] ,
            'https:'                     => [ 'https:' ] ,
            'data:'                      => [ 'data:' ] ,
            'blob:'                      => [ 'blob:' ] ,
            'a scheme with + - .'        => [ 'chrome-extension:' ] ,
            'a host'                     => [ 'example.com' ] ,
            'a host with its scheme'     => [ 'https://www.youtube.com' ] ,
            'a wildcard first label'     => [ '*.googleapis.com' ] ,
            'a wildcard with scheme'     => [ 'https://*.example.com' ] ,
            'the whole host'             => [ '*' ] ,
            'a port'                     => [ 'https://cdn.example.com:8443' ] ,
            'any port'                   => [ 'https://cdn.example.com:*' ] ,
            'a path'                     => [ 'https://cdn.example.com/js/' ] ,
            'a file'                     => [ 'https://cdn.example.com/js/app.min.js' ] ,
            'a port and a path'          => [ 'https://cdn.example.com:8443/a/b' ] ,
            'a percent-encoded path'     => [ 'https://example.com/a%20b' ] ,
            'a bare self, a host'        => [ 'self' ] ,
            'a host with a dash'         => [ 'www.my-site.example' ] ,
            'a wss host'                 => [ 'wss://socket.example.com' ] ,
        ] ;
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function badlyWritten() :array
    {
        return
        [
            'empty'                      => [ '' ] ,
            'two sources'                => [ 'https://a.example https://b.example' ] ,
            'a leading space'            => [ ' https://a.example' ] ,
            'a tab'                      => [ "https://a.example\t" ] ,
            'a semicolon'                => [ 'example.com;' ] ,
            'a semicolon in the path'    => [ 'https://example.com/a;b' ] ,
            'a comma'                    => [ 'example.com,' ] ,
            'a query'                    => [ 'https://example.com/a.js?v=2' ] ,
            'a fragment'                 => [ 'https://example.com/a#b' ] ,
            'a quote in the path'        => [ "https://example.com/a'b" ] ,
            'a double quote'             => [ 'https://example.com/"' ] ,
            'an unknown keyword'         => [ "'selfish'" ] ,
            'a keyword without quotes end' => [ "'self" ] ,
            'a nonce without value'      => [ "'nonce-'" ] ,
            'a hash of an unknown kind'  => [ "'md5-abc'" ] ,
            'a hash with a space'        => [ "'sha256-a b'" ] ,
            'a nonce with three ='       => [ "'nonce-abc==='" ] ,
            'a wildcard in the middle'   => [ 'www.*.example.com' ] ,
            'a wildcard at the end'      => [ 'example.*' ] ,
            'a scheme without host'      => [ 'https://' ] ,
            'a port that is not a number' => [ 'https://example.com:abc' ] ,
            'a non-ASCII host'           => [ 'https://café.example' ] ,
            'an underscore in the host'  => [ 'my_host.example' ] ,
            'an empty label'             => [ 'example..com' ] ,
            'a path without its slash'   => [ 'https://example.com:80abc' ] ,
        ] ;
    }

    #[DataProvider( 'wellWritten' )]
    public function testAWellWrittenSourceIsAccepted( string $source ) :void
    {
        $this->assertTrue( isCspSource( $source ) , $source ) ;
    }

    #[DataProvider( 'badlyWritten' )]
    public function testABadlyWrittenSourceIsRefused( string $source ) :void
    {
        $this->assertFalse( isCspSource( $source ) , $source ) ;
    }

    public function testEveryKeywordOfTheEnumIsAccepted() :void
    {
        foreach ( CspSource::getAll() as $keyword )
        {
            $this->assertTrue( isCspSource( $keyword ) , $keyword ) ;
        }
    }

    /**
     * Written right is not the same as prudent: refusing `*` or `https:` in a directive is the
     * caller's decision.
     */
    public function testWideSourcesAreWellWritten() :void
    {
        $this->assertTrue( isCspSource( '*' ) ) ;
        $this->assertTrue( isCspSource( 'https:' ) ) ;
        $this->assertTrue( isCspSource( CspSource::UNSAFE_EVAL ) ) ;
    }
}
