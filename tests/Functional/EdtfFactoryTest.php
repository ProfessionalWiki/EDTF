<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional;

use EDTF\EdtfFactory;
use EDTF\Model\ExtDate;
use EDTF\Model\Season;
use EDTF\Model\Set;
use EDTF\PackagePrivate\Humanizer\HumanizerFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( EdtfFactory::class )]
#[CoversClass( HumanizerFactory::class )]
class EdtfFactoryTest extends TestCase {

	public function testHumanizationEnglish(): void {
		$this->assertSame(
			'Spring 2021',
			EdtfFactory::newHumanizerForLanguage( 'en' )->humanize( new Season( 2021, 21 ) )
		);
	}

	public function testHumanizationFallback(): void {
		$this->assertSame(
			'Spring 2021',
			EdtfFactory::newHumanizerForLanguage( '404' )->humanize( new Season( 2021, 21 ) )
		);
	}

	#[DataProvider( 'englishHumanizationProvider' )]
	public function testHumanizationInEnglishHasEnglishOrdinalsAndCapitals(
		string $languageCode,
		string $fallbackLanguageCode
	): void {
		$this->assertSame(
			'April 12th, 1985 to May 1986',
			EdtfFactory::newHumanizerForLanguage( $languageCode, $fallbackLanguageCode )->humanize(
				EdtfFactory::newParser()->parse( '1985-04-12/1986-05' )->getEdtfValue()
			)
		);
	}

	/**
	 * @return iterable<array{string, string}>
	 */
	public static function englishHumanizationProvider(): iterable {
		yield 'English in capitals' => [ 'EN', 'en' ];
		yield 'English with a region, which has no translations' => [ 'en-gb', 'en' ];
		yield 'language and fallback language without translations' => [ '404', '405' ];
	}

	#[DataProvider( 'frenchHumanizationProvider' )]
	public function testHumanizationInFrenchHasNoEnglishOrdinals( string $languageCode, string $fallbackLanguageCode ): void {
		$this->assertStringNotContainsString(
			'12th',
			EdtfFactory::newHumanizerForLanguage( $languageCode, $fallbackLanguageCode )->humanize(
				new ExtDate( 1985, 4, 12 )
			)
		);
	}

	/**
	 * @return iterable<array{string, string}>
	 */
	public static function frenchHumanizationProvider(): iterable {
		yield 'French with an English fallback' => [ 'fr', 'en' ];
		yield 'language without translations with a French fallback' => [ 'en-gb', 'fr' ];
	}

	public function testNewValidator(): void {
		$this->assertTrue( EdtfFactory::newValidator()->isValidEdtf( '2021-02-15' ) );
		$this->assertFalse( EdtfFactory::newValidator()->isValidEdtf( '~[,,_,,]:3' ) );
	}

	public function testNewParser(): void {
		$this->assertTrue( EdtfFactory::newParser()->parse( '2021-02-15' )->isValid() );
		$this->assertFalse( EdtfFactory::newParser()->parse( '~[,,_,,]:3' )->isValid() );
	}

	public function testStructuredHumanizerHumanizesInItsLanguage(): void {
		$date = new ExtDate( 1985, 4, 3 );

		$this->assertSame(
			EdtfFactory::newHumanizerForLanguage( 'fr' )->humanize( $date ),
			EdtfFactory::newStructuredHumanizerForLanguage( 'fr' )->humanize( $date )->getSimpleHumanization()
		);
	}

	public function testNewStructuredHumanizer(): void {
		$humanizer = EdtfFactory::newStructuredHumanizerForLanguage( 'en' );

		$this->assertSame(
			'Spring 2021',
			$humanizer->humanize( new Season( 2021, 21 ) )->getSimpleHumanization()
		);

		$this->assertSame(
			[
				'February 14th, 2021',
				'February 15th, 2021',
			],
			$humanizer->humanize(
				new Set(
					[
						new ExtDate( 2021, 2, 14 ),
						new ExtDate( 2021, 2, 15 ),
					],
					true
				)
			)->getStructuredHumanization()
		);
	}

}
