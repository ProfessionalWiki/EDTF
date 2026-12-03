<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate;

use EDTF\PackagePrivate\SaneParser;
use PHPUnit\Framework\TestCase;

/**
 * @covers \EDTF\PackagePrivate\SaneParser
 * @covers \EDTF\ParsingResult
 */
class SaneParserTest extends TestCase {

	/**
	 * @dataProvider errorMessageProvider
	 */
	public function testInvalidEdtfResultsInErrorMessage( string $input, string $expectedError ): void {
		$parser = new SaneParser();

		$this->assertSame(
			$expectedError,
			$parser->parse( $input )->getErrorMessage()
		);
	}

	public function errorMessageProvider(): iterable {
		yield [ '', "Can't create EDTF from empty string" ];
		yield [ "2000\n", 'EDTF cannot contain line breaks or tabs' ];
		yield [ "\t2000", 'EDTF cannot contain line breaks or tabs' ];
		yield [ '../..', 'Interval needs to have one normal side' ];
		yield [ '2001/2000', 'The start date of an interval needs to end before its end date begins' ];
		yield [ '2000/~', 'In ~, the date needs a year such as 1985 or XXXX' ];
		yield [ '{2001..2000}', 'The start date of a set range needs to end before its end date begins' ];
		yield [ '[2000}', 'In [2000}, a set that starts with [ needs to end with ]' ];
		yield [ '{2000', 'In {2000, a set that starts with { needs to end with }' ];
		yield [ '1950S2/2000', 'Interval sides cannot have significant digits' ];
		yield [ '1950S2-06', 'In 1950S2-06, only a plain year such as 1950 can have significant digits' ];
		yield [ '1950S0', 'In 1950S0, the number of significant digits needs to be at least 1' ];
		yield [ '2001-21?', 'In 2001-21?, a season cannot be uncertain or approximate' ];
		yield [
			'2001-13?',
			'Invalid season number 13 in 2001-13? is out of range. Accepted season number is between 21-41'
		];
	}

}
