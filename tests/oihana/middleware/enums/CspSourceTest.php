<?php

namespace tests\oihana\middleware\enums ;

use PHPUnit\Framework\TestCase ;
use oihana\middleware\enums\CspSource ;

/**
 * Unit coverage for {@see CspSource}.
 */
class CspSourceTest extends TestCase
{
    public function testLiteralValuesMatchTheSpec() :void
    {
        $this->assertSame( "'none'"             , CspSource::NONE             ) ;
        $this->assertSame( "'report-sample'"    , CspSource::REPORT_SAMPLE    ) ;
        $this->assertSame( "'self'"             , CspSource::SELF             ) ;
        $this->assertSame( "'strict-dynamic'"   , CspSource::STRICT_DYNAMIC   ) ;
        $this->assertSame( "'unsafe-eval'"      , CspSource::UNSAFE_EVAL      ) ;
        $this->assertSame( "'unsafe-hashes'"    , CspSource::UNSAFE_HASHES    ) ;
        $this->assertSame( "'unsafe-inline'"    , CspSource::UNSAFE_INLINE    ) ;
        $this->assertSame( "'wasm-unsafe-eval'" , CspSource::WASM_UNSAFE_EVAL ) ;
    }

    public function testEveryKeywordIsQuotedAndLowercase() :void
    {
        foreach ( CspSource::getAll() as $keyword )
        {
            $this->assertMatchesRegularExpression( "/^'[a-z-]+'\$/" , $keyword ) ;
        }
    }

    public function testGetAllExposesEveryConstantOnce() :void
    {
        $all = CspSource::getAll() ;

        $this->assertCount( 8 , $all ) ;
        $this->assertSame( array_unique( $all ) , $all , 'No duplicate value' ) ;
    }
}
