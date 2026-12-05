<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate\Humanizer;

use EDTF\EdtfFactory;
use EDTF\PackagePrivate\Humanizer\CommonEraLabel;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( CommonEraLabel::class )]
class CommonEraLabelTest extends TestCase {

	#[DataProvider( 'valueThatNeedsTheLabelProvider' )]
	public function testValueThatCrossesErasOrHoldsAnEarlyDecadeNeedsTheLabel( string $edtf ): void {
		$this->assertTrue( CommonEraLabel::isNeededFor( EdtfFactory::newParser()->parse( $edtf )->getEdtfValue() ) );
	}

	/**
	 * @return iterable<string, array{string}>
	 */
	public static function valueThatNeedsTheLabelProvider(): iterable {
		yield 'interval from a year before year 1 to one from year 1 on' => [ '-0044/0014' ];
		yield 'interval from year 0, which is 1 BCE' => [ '0000/0001' ];
		yield 'interval from a year read as year 0' => [ 'X000/2000' ];
		yield 'interval between seasons' => [ '-0044-21/0014-21' ];
		yield 'set of a year before year 1 and one from year 1 on' => [ '[-0044,0014]' ];
		yield 'set with a range that crosses' => [ '{-0001..0001}' ];
		yield 'set with an open end' => [ '[..-0044,0014]' ];
		yield 'century of years 0 to 99' => [ '00XX' ];
		yield 'decade of years 10 to 19' => [ '001X' ];
		yield 'decade of years 40 to 49' => [ '004X' ];
		yield 'decade of years 90 to 99' => [ '009X' ];
		yield 'month of a decade of years 10 to 99' => [ '004X-05' ];
		yield 'season of a decade of years 10 to 99' => [ '004X-21' ];
		yield 'interval from a decade of years 10 to 99' => [ '004X/1985' ];
		yield 'year with significant digits that reaches year 0' => [ '0050S2' ];
		yield 'month of year 1, which reads like a day' => [ '0001-01' ];
		yield 'month of year 31' => [ '0031-12' ];
		yield 'month of a year from 1 to 31 with an unspecified day' => [ '0014-04-XX' ];
		yield 'interval from a month of a year from 1 to 31' => [ '0014-04/1985' ];
	}

	#[DataProvider( 'valueThatNeedsNoLabelProvider' )]
	public function testValueWithinOneEraNeedsNoLabel( string $edtf ): void {
		$this->assertFalse( CommonEraLabel::isNeededFor( EdtfFactory::newParser()->parse( $edtf )->getEdtfValue() ) );
	}

	/**
	 * @return iterable<string, array{string}>
	 */
	public static function valueThatNeedsNoLabelProvider(): iterable {
		yield 'year from year 1 on' => [ '0042' ];
		yield 'year before year 1' => [ '-0044' ];
		yield 'interval of years before year 1' => [ '-0044/-0010' ];
		yield 'interval of years from year 1 on' => [ '0014/1985' ];
		yield 'decade of years 100 to 109' => [ '010X' ];
		yield 'decade before year 1' => [ '-004X' ];
		yield 'century of years before year 1' => [ '-00XX' ];
		yield 'interval from an unknown year' => [ 'XXXX/2000' ];
		yield 'date with a time' => [ '0014-03-05T10:00:00Z' ];
		yield 'interval with an open start' => [ '../0014' ];
		yield 'interval with an open end' => [ '0014/..' ];
		yield 'year with significant digits from year 1000 on' => [ '1950S2' ];
		yield 'month of year 32' => [ '0032-04' ];
		yield 'day of a year from 1 to 31' => [ '0014-04-12' ];
		yield 'season of a year from 1 to 31' => [ '0014-21' ];
	}

}
