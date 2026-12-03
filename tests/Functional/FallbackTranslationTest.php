<?php

namespace EDTF\Tests\Functional;

use EDTF\EdtfFactory;
use PHPUnit\Framework\TestCase;

/**
 * @covers \EDTF\EdtfFactory
 * @covers \EDTF\PackagePrivate\Humanizer\InternationalizedHumanizer
 * @covers \EDTF\PackagePrivate\Humanizer\Internationalization\TranslationsLoader\JsonFileLoader
 */
class FallbackTranslationTest extends TestCase {

	public function testFallbackEnglishTranslationForMissingJson(): void {
		$this->assertSame( "January 1980", $this->humanizeJanuary1980( '404', 'en' ) );
	}

	public function testLanguageComesBeforeTheFallbackLanguage(): void {
		$this->assertSame( "janvier 1980", $this->humanizeJanuary1980( 'fr', 'de' ) );
	}

	public function testLanguageWithoutTranslationsFallsBackToTheFallbackLanguage(): void {
		$this->assertSame( "janvier 1980", $this->humanizeJanuary1980( '404', 'fr' ) );
	}

	public function testMessageMissingInTheLanguageAndTheFallbackLanguageIsInEnglish(): void {
		$this->assertSame( "January 1980", $this->humanizeJanuary1980( '404', '405' ) );
	}

	public function testMessageMissingInALanguageThatIsItsOwnFallbackIsInEnglish(): void {
		$this->assertSame( "January 1980", $this->humanizeJanuary1980( '404', '404' ) );
	}

	/**
	 * @dataProvider codeThatIsNotAPlainLanguageCodeProvider
	 */
	public function testCodeThatIsNotAPlainLanguageCodeFallsBackToTheFallbackLanguage( string $languageCode ): void {
		$this->assertSame( "Januar 1980", $this->humanizeJanuary1980( $languageCode, 'de' ) );
	}

	public static function codeThatIsNotAPlainLanguageCodeProvider(): iterable {
		yield 'path to a translation file' => [ '../i18n/fr' ];
		yield 'NUL byte' => [ "fr\0" ];
	}

	public function testMessageDocumentationCodeFallsBackToTheFallbackLanguage(): void {
		$this->assertSame( "Januar 1980", $this->humanizeJanuary1980( 'qqq', 'de' ) );
	}

	public function testLanguageCodeWithASubtagHasItsTranslations(): void {
		$this->assertSame( "Janeiro 1980", $this->humanizeJanuary1980( 'pt-br', 'de' ) );
	}

	public function testLanguageCodeInCapitalsHasTheTranslationsOfTheLowercaseCode(): void {
		$this->assertSame( "janvier 1980", $this->humanizeJanuary1980( 'FR', 'de' ) );
	}

	/**
	 * Catches a lost English fallback only while a shipped language lacks a message that 197X needs.
	 * @dataProvider shippedLanguageCodeProvider
	 */
	public function testShippedLanguageThatIsItsOwnFallbackHumanizesAsWithTheDefaultFallback( string $languageCode ): void {
		$year = EdtfFactory::newParser()->parse( '197X' )->getEdtfValue();

		$this->assertSame(
			EdtfFactory::newHumanizerForLanguage( $languageCode )->humanize( $year ),
			EdtfFactory::newHumanizerForLanguage( $languageCode, $languageCode )->humanize( $year )
		);
	}

	public static function shippedLanguageCodeProvider(): iterable {
		foreach ( glob( __DIR__ . '/../../i18n/*.json' ) as $file ) {
			yield [ basename( $file, '.json' ) ];
		}
	}

	private function humanizeJanuary1980( string $languageCode, string $fallbackLanguageCode ): string {
		return EdtfFactory::newHumanizerForLanguage( $languageCode, $fallbackLanguageCode )
			->humanize( EdtfFactory::newParser()->parse( '1980-01' )->getEdtfValue() );
	}
}
