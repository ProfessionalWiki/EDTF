<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate\Humanizer\Internationalization;

use EDTF\PackagePrivate\Humanizer\Internationalization\Capitalizer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( Capitalizer::class )]
class CapitalizerTest extends TestCase {

	#[DataProvider( 'firstLetterProvider' )]
	public function testOnlyTheFirstLetterIsCapitalized( string $text, string $capitalized ): void {
		$this->assertSame( $capitalized, ( new Capitalizer( 'fr' ) )->capitalizeFirstCharacter( $text ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function firstLetterProvider(): iterable {
		yield 'letter of one byte' => [ 'printemps (hémisphère Nord)', 'Printemps (hémisphère Nord)' ];
		yield 'letter of several bytes' => [ 'été (hémisphère Nord)', 'Été (hémisphère Nord)' ];
	}

	public function testFirstLetterTakesItsTitleCaseSoGeorgianKeepsItsLetters(): void {
		$this->assertSame( 'გაზაფხული 2021', ( new Capitalizer( 'ka' ) )->capitalizeFirstCharacter( 'გაზაფხული 2021' ) );
	}

	#[DataProvider( 'dottedCapitalILanguageProvider' )]
	public function testCapitalOfIIsDottedInTurkicLanguages( string $languageCode ): void {
		$this->assertSame( 'İlkbahar 2021', ( new Capitalizer( $languageCode ) )->capitalizeFirstCharacter( 'ilkbahar 2021' ) );
	}

	/**
	 * @return iterable<string, array{string}>
	 */
	public static function dottedCapitalILanguageProvider(): iterable {
		yield 'Turkish' => [ 'tr' ];
		yield 'Crimean Tatar in Latin script' => [ 'crh-latn' ];
	}

	public function testOtherLettersInTurkicLanguagesTakeTheirUsualCapital(): void {
		$this->assertSame( 'Yaz 2021', ( new Capitalizer( 'tr' ) )->capitalizeFirstCharacter( 'yaz 2021' ) );
	}

	public function testCapitalOfIIsUndottedInOtherLanguages(): void {
		$this->assertSame( 'Ilkbahar 2021', ( new Capitalizer( 'de' ) )->capitalizeFirstCharacter( 'ilkbahar 2021' ) );
	}

}
