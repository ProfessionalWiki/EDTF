<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate\Parser;

use EDTF\Model\ExtDate;
use EDTF\Model\Interval;
use EDTF\PackagePrivate\Parser\Parser;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @package EDTF\Tests\Unit
 */
#[CoversClass( Parser::class )]
class ParserTest extends TestCase {

	public function testCreatingEdtfObjects(): void {
		$parser = new Parser();
		$this->assertInstanceOf( ExtDate::class, $parser->createEdtf( '2016-03-01' ) );
		$this->assertInstanceOf( Interval::class, $parser->createEdtf( '2016/2019' ) );
	}

	public function testThrowExceptionWhenCreatingEdtfFromEmptyString(): void {
		$parser = new Parser();
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessage( "Can't create EDTF from empty string" );
		$parser->createEdtf( '' );
	}

	public function testThrowExceptionOnInvalidDataFormat(): void {
		$parser = new Parser();
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessage( 'Invalid edtf format foo' );
		$parser->createEdtf( 'foo' );
	}

	public function testThrowExceptionOnLowerCaseLetters(): void {
		$parser = new Parser();
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessage( 'In 196x, letters need to be upper case' );
		$parser->createEdtf( '196x' );
	}

	public function testThrowExceptionWithOneLinePerProblemOfTheDate(): void {
		$parser = new Parser();
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessage(
			"In 1950S0-06, only a plain year such as 1950 can have significant digits\n"
				. 'In 1950S0-06, the number of significant digits needs to be at least 1'
		);
		$parser->createEdtf( '1950S0-06' );
	}

	#[DataProvider( 'setOpenMiddlePrecisionMismatch' )]
	public function testThrowExceptionWhenCreatingOpenMiddleSetWithPrecisionMismatch( string $invalidOpenMiddleSet ): void {
		$parser = new Parser();
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessage( 'The precision of dates in a set range needs to be the same' );
		$parser->createEdtf( $invalidOpenMiddleSet );
	}

	/**
	 * @return array<array{string}>
	 */
	public static function setOpenMiddlePrecisionMismatch(): array {
		return [
			[ '{1990..1991-02}' ],
			[ '{1990..1991-02-25}' ],
			[ '{1990-01..1991}' ],
			[ '{1990-01..1991-02-10}' ],
			[ '{1990-01-02..2005}' ],
			[ '{1990-01-20..2000-02}' ]
		];
	}

	#[DataProvider( 'setOpenMiddleNonExtDateValues' )]
	public function testThrowExceptionWhenCreatingOpenMiddleSetWithNonExtDateValues( string $invalidOpenMiddleSet, string $exceptionMessage ): void {
		$parser = new Parser();
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessage( $exceptionMessage );
		$parser->createEdtf( $invalidOpenMiddleSet );
	}

	/**
	 * @return array<array{string, string}>
	 */
	public static function setOpenMiddleNonExtDateValues(): array {
		return [
			[ "{1980-25..1981}", "Ranges in sets can only contain dates" ],
			[ "{2000..2001-27}", "Ranges in sets can only contain dates" ],
			[ "{2000?..2001}", "Dates in set ranges cannot be uncertain" ],
			[ "{2000~..2001-02}", "Dates in set ranges cannot be approximate" ],
			[ "{2000%..2000-02}", "Dates in set ranges cannot be uncertain" ],
		];
	}

	#[DataProvider( 'provideCombinedUncertainAndApproximateQualifiers' )]
	public function testThrowExceptionWhenUsedCombinedUncertainAndApproximateQualifiers( string $combinedUncertainAndApproximate ): void {
		$parser = new Parser();
		$this->expectException( InvalidArgumentException::class );
		$this->expectExceptionMessage( 'Invalid edtf format ' . $combinedUncertainAndApproximate );
		$parser->createEdtf( $combinedUncertainAndApproximate );
	}

	/**
	 * @return array<array{string}>
	 */
	public static function provideCombinedUncertainAndApproximateQualifiers(): array {
		return [
			[ '1990?~' ],
			[ '1990~?' ],
			[ '?~1990' ],
			[ '~?1990' ],
			[ '1990-02~?' ],
			[ '1990-?~02' ],
			[ '1990-?~02~?-03' ],
			[ '1990-02-~?03' ],
			[ '1990-02-03?~' ],
		];
	}
}
