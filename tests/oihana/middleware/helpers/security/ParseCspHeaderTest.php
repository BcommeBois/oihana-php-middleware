<?php

namespace tests\oihana\middleware\helpers\security ;

use PHPUnit\Framework\TestCase ;

use oihana\middleware\enums\CspDirective ;
use oihana\middleware\enums\CspSource ;

use function oihana\middleware\helpers\security\buildCspHeader ;
use function oihana\middleware\helpers\security\parseCspHeader ;

/**
 * Unit coverage for {@see \oihana\middleware\helpers\security\parseCspHeader()}.
 */
class ParseCspHeaderTest extends TestCase
{
    public function testEmptyValueGivesNoDirective() :void
    {
        $this->assertSame( [] , parseCspHeader( '' ) ) ;
        $this->assertSame( [] , parseCspHeader( ' ; ;  ' ) ) ;
    }

    public function testDirectivesAndTheirSourcesInOrder() :void
    {
        $this->assertSame
        (
            [
                'default-src' => [ "'self'" ] ,
                'script-src'  => [ "'self'" , 'https://cdn.example.com' ] ,
            ] ,
            parseCspHeader( "default-src 'self'; script-src 'self' https://cdn.example.com" ) ,
        ) ;
    }

    public function testADirectiveWithoutSourcesMapsToAnEmptyList() :void
    {
        $this->assertSame( [ 'upgrade-insecure-requests' => [] ] , parseCspHeader( 'upgrade-insecure-requests' ) ) ;
    }

    public function testNamesAreLowercasedAndSourcesKeptAsWritten() :void
    {
        $this->assertSame( [ 'script-src' => [ "'SELF'" , 'HTTPS://CDN.example.com' ] ] , parseCspHeader( "Script-SRC 'SELF' HTTPS://CDN.example.com" ) ) ;
    }

    /**
     * A browser ignores a directive written a second time: the first counts.
     */
    public function testTheFirstOfTwoDirectivesCounts() :void
    {
        $this->assertSame( [ 'script-src' => [ "'self'" ] ] , parseCspHeader( "script-src 'self'; SCRIPT-SRC *" ) ) ;
    }

    public function testAnyWhitespaceSeparatesAndTrailingSemicolonsAreIgnored() :void
    {
        $this->assertSame
        (
            [ 'img-src' => [ "'self'" , 'data:' , 'https:' ] , 'object-src' => [ "'none'" ] ] ,
            parseCspHeader( "  img-src\t'self'  data:\nhttps: ;object-src 'none';;  " ) ,
        ) ;
    }

    public function testSourcesAreNotJudged() :void
    {
        $this->assertSame( [ 'script-src' => [ 'https://a.example/x.js?v=1' ] ] , parseCspHeader( 'script-src https://a.example/x.js?v=1' ) ) ;
    }

    /**
     * Built, then read: the same directives come back.
     */
    public function testReadsBackWhatBuildCspHeaderWrites() :void
    {
        $directives =
        [
            CspDirective::DEFAULT_SRC               => [ CspSource::SELF ] ,
            CspDirective::SCRIPT_SRC                => [ CspSource::SELF , CspSource::UNSAFE_INLINE , CspSource::UNSAFE_EVAL , 'https://www.googletagmanager.com' ] ,
            CspDirective::STYLE_SRC                 => [ CspSource::SELF , CspSource::UNSAFE_INLINE , 'https://fonts.googleapis.com' ] ,
            CspDirective::IMG_SRC                   => [ CspSource::SELF , 'data:' , 'https:' ] ,
            CspDirective::FONT_SRC                  => [ CspSource::SELF , 'data:' , 'https://fonts.gstatic.com' ] ,
            CspDirective::FRAME_ANCESTORS           => [ CspSource::SELF ] ,
            CspDirective::OBJECT_SRC                => [ CspSource::NONE ] ,
            CspDirective::REPORT_URI                => [ '/csp-report' ] ,
            CspDirective::REPORT_TO                 => [ 'csp' ] ,
            CspDirective::UPGRADE_INSECURE_REQUESTS => [] ,
        ] ;

        $this->assertSame( $directives , parseCspHeader( buildCspHeader( $directives ) ) ) ;
    }

    /**
     * Several policies folded into one header are separated by commas: read one at a time.
     */
    public function testACommaIsNotADirectiveSeparator() :void
    {
        $this->assertSame( [ 'script-src' => [ "'self',script-src" , '*' ] ] , parseCspHeader( "script-src 'self',script-src *" ) ) ;
    }
}
