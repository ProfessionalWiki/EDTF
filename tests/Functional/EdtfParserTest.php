<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional;

use EDTF\ExampleData\ValidEdtfStrings;
use EDTF\PackagePrivate\Parser\Parser;
use EDTF\PackagePrivate\Parser\ParserValidator;
use EDTF\PackagePrivate\SaneParser;
use EDTF\ParsingResult;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\TestCase;
use TypeError;

#[CoversClass( SaneParser::class )]
#[CoversClass( ParsingResult::class )]
#[CoversClass( ValidEdtfStrings::class )]
#[CoversClass( Parser::class )]
#[CoversClass( ParserValidator::class )]
class EdtfParserTest extends TestCase {

	public function testisValidReturnsFalseForNonEdtf(): void {
		$this->assertFalse( $this->newParser()->parse( 'not edtf' )->isValid() );

		// TODO: test more invalid cases
	}

	private function newParser(): SaneParser {
		return new SaneParser();
	}

	#[DataProvider( 'validValueProvider' )]
	public function testisValidReturnsTrueForValidEdtf( string $validEdtf ): void {
		$this->assertTrue( $this->newParser()->parse( $validEdtf )->isValid() );
	}

	public static function validValueProvider(): Generator {
		foreach ( ValidEdtfStrings::all() as $key => $value ) {
			yield $key => [ $value ];
		}
	}

	#[DataProvider( 'validValueProvider' )]
	public function testGetInputReturnsInputValue( string $validEdtf ): void {
		$this->assertSame(
			$validEdtf,
			$this->newParser()->parse( $validEdtf )->getInput()
		);
	}

	public function testGetInputReturnsInputValueEvenWhenNotEdtf(): void {
		$this->assertSame(
			'not edtf',
			$this->newParser()->parse( 'not edtf' )->getInput()
		);
	}

	public function testGetDateTimeCausesErrorForInvalidEdtf(): void {
		$this->expectException( TypeError::class );
		$this->newParser()->parse( 'not edtf' )->getEdtfValue();
	}

	#[DataProvider( 'validValueProvider' )]
	#[DoesNotPerformAssertions]
	public function testGetDateTimeReturnsObjectForValidEdtf( string $validEdtf ): void {
		$this->newParser()->parse( $validEdtf )->getEdtfValue();
	}

}
