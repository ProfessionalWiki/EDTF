<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional;

use EDTF\EdtfFactory;
use EDTF\ExampleData\ValidEdtfStrings;
use EDTF\PackagePrivate\Normalizer;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( Normalizer::class )]
#[CoversClass( EdtfFactory::class )]
class EdtfNormalizerTest extends TestCase {

	#[DataProvider( 'spacesProvider' )]
	public function testRemovesSpacesAroundTheValueAndItsSeparators( string $input, string $expected ): void {
		$this->assertNormalizesTo( $expected, $input );
	}

	private function assertNormalizesTo( string $expected, string $input ): void {
		$this->assertSame( $expected, EdtfFactory::newNormalizer()->normalize( $input ) );
	}

	/**
	 * @return Generator<string, array{string, string}>
	 */
	public static function spacesProvider(): Generator {
		yield 'around the value' => [ ' 1985-04 ', '1985-04' ];
		yield 'after a comma' => [ '[2020, 2021]', '[2020,2021]' ];
		yield 'before a comma' => [ '[2020 ,2021]', '[2020,2021]' ];
		yield 'between a comma and a minus sign' => [ '[-0050, -0044]', '[-0050,-0044]' ];
		yield 'inside square brackets' => [ '[ 2020,2021 ]', '[2020,2021]' ];
		yield 'inside curly brackets' => [ '{ 2020,2021 }', '{2020,2021}' ];
		yield 'around ..' => [ '{1984-10-10 .. 1984-11-01}', '{1984-10-10..1984-11-01}' ];
		yield 'around a slash' => [ '1985 / 1990', '1985/1990' ];
		yield 'several in a row' => [ '[2020,   2021]', '[2020,2021]' ];
		yield 'no-break space' => [ "[2020,\u{00A0}2021]", '[2020,2021]' ];
	}

	#[DataProvider( 'lowercaseProvider' )]
	public function testWritesLettersInUpperCase( string $input, string $expected ): void {
		$this->assertNormalizesTo( $expected, $input );
	}

	/**
	 * @return Generator<string, array{string, string}>
	 */
	public static function lowercaseProvider(): Generator {
		yield 'unspecified digits' => [ '20xx', '20XX' ];
		yield 'exponential year' => [ 'y-17e7', 'Y-17E7' ];
		yield 'significant digits' => [ '1950s2', '1950S2' ];
		yield 'time and time zone' => [ '1985-04-12t23:20:30z', '1985-04-12T23:20:30Z' ];
	}

	#[DataProvider( 'formerQualifierProvider' )]
	public function testReplacesFormerQualifierForUncertainAndApproximate( string $input, string $expected ): void {
		$this->assertNormalizesTo( $expected, $input );
	}

	/**
	 * @return Generator<string, array{string, string}>
	 */
	public static function formerQualifierProvider(): Generator {
		yield 'after a year' => [ '1950?~', '1950%' ];
		yield 'after an unspecified digit' => [ '19XX?~', '19XX%' ];
		yield 'after a month and before a day' => [ '2004-06?~-11', '2004-06%-11' ];
	}

	public function testMakesAllCorrectionsInOneValue(): void {
		$this->assertNormalizesTo( '{19XX%,1985-04..}', '{ 19xx?~ , 1985-04 .. }' );
	}

	#[DataProvider( 'validEdtfProvider' )]
	public function testKeepsValidEdtf( string $validEdtf ): void {
		$this->assertNormalizesTo( $validEdtf, $validEdtf );
	}

	/**
	 * @return Generator<int, array{string}>
	 */
	public static function validEdtfProvider(): Generator {
		foreach ( ValidEdtfStrings::allFromStandard() as $value ) {
			yield [ $value ];
		}
	}

	#[DataProvider( 'unclearInputProvider' )]
	public function testKeepsInputThatCorrectionsDoNotMakeValid( string $input ): void {
		$this->assertNormalizesTo( $input, $input );
	}

	/**
	 * @return Generator<string, array{string}>
	 */
	public static function unclearInputProvider(): Generator {
		yield 'space between digits' => [ '20 00' ];
		yield 'spaces around a hyphen, which can stand for a range' => [ '2001 - 10' ];
		yield 'space after a tilde, which without it applies to the year only' => [ '~ 2004-06-11' ];
		yield 'space before a question mark, which can apply to both years' => [ '1985/1990 ?' ];
		yield 'line break between values' => [ "1985/\n1990" ];
		yield 'null byte' => [ "1985\0" ];
		yield 'tilde and question mark after a year, which can stand for a range with an unknown end' => [ '1950~?' ];
		yield 'question mark and tilde before a year, which can stand for a range with an unknown start' => [ '?~1950' ];
		yield 'year of fewer than four digits' => [ '-2' ];
		yield 'long year without Y' => [ '170000004' ];
		yield 'decade' => [ '1950s' ];
		yield 'list without brackets' => [ '2020, 2021' ];
		yield 'set in which only the space can be corrected' => [ '{1960, 100}' ];
		yield 'text' => [ ' not edtf ' ];
		yield 'invalid UTF-8' => [ "1985\xFF " ];
	}

}
