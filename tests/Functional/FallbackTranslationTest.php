<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional;

use EDTF\EdtfFactory;
use EDTF\PackagePrivate\Humanizer\Internationalization\TranslationsLoader\JsonFileLoader;
use EDTF\PackagePrivate\Humanizer\InternationalizedHumanizer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Compares humanizations in the translated languages with each other rather than with fixed text, since
 * translatewiki.net updates their translations
 */
#[CoversClass( EdtfFactory::class )]
#[CoversClass( InternationalizedHumanizer::class )]
#[CoversClass( JsonFileLoader::class )]
class FallbackTranslationTest extends TestCase {

	public function testFallbackEnglishTranslationForMissingJson(): void {
		$this->assertSame( "January 1980", $this->humanizeJanuary1980( '404', 'en' ) );
	}

	public function testLanguageComesBeforeTheFallbackLanguage(): void {
		$this->assertHumanizesAsIn( 'fr', $this->humanizeJanuary1980( 'fr', 'de' ) );
	}

	public function testLanguageWithoutTranslationsFallsBackToTheFallbackLanguage(): void {
		$this->assertHumanizesAsIn( 'fr', $this->humanizeJanuary1980( '404', 'fr' ) );
	}

	public function testMessageMissingInTheLanguageAndTheFallbackLanguageIsInEnglish(): void {
		$this->assertSame( "January 1980", $this->humanizeJanuary1980( '404', '405' ) );
	}

	public function testMessageMissingInALanguageThatIsItsOwnFallbackIsInEnglish(): void {
		$this->assertSame( "January 1980", $this->humanizeJanuary1980( '404', '404' ) );
	}

	#[DataProvider( 'codeThatIsNotAPlainLanguageCodeProvider' )]
	public function testCodeThatIsNotAPlainLanguageCodeFallsBackToTheFallbackLanguage( string $languageCode ): void {
		$this->assertHumanizesAsIn( 'de', $this->humanizeJanuary1980( $languageCode, 'de' ) );
	}

	/**
	 * @return iterable<array{string}>
	 */
	public static function codeThatIsNotAPlainLanguageCodeProvider(): iterable {
		yield 'path to a translation file' => [ '../i18n/fr' ];
		yield 'NUL byte' => [ "fr\0" ];
	}

	public function testMessageDocumentationCodeFallsBackToTheFallbackLanguage(): void {
		$this->assertHumanizesAsIn( 'de', $this->humanizeJanuary1980( 'qqq', 'de' ) );
	}

	public function testLanguageCodeWithASubtagHasItsTranslations(): void {
		$this->assertHumanizesAsIn( 'pt-br', $this->humanizeJanuary1980( 'pt-br', 'de' ) );
	}

	public function testLanguageCodeInCapitalsHasTheTranslationsOfTheLowercaseCode(): void {
		$this->assertHumanizesAsIn( 'fr', $this->humanizeJanuary1980( 'FR', 'de' ) );
	}

	/**
	 * Catches a lost English fallback only while a shipped language lacks a message that 197X needs.
	 */
	#[DataProvider( 'shippedLanguageCodeProvider' )]
	public function testShippedLanguageThatIsItsOwnFallbackHumanizesAsWithTheDefaultFallback( string $languageCode ): void {
		$year = EdtfFactory::newParser()->parse( '197X' )->getEdtfValue();

		$this->assertSame(
			EdtfFactory::newHumanizerForLanguage( $languageCode )->humanize( $year ),
			EdtfFactory::newHumanizerForLanguage( $languageCode, $languageCode )->humanize( $year )
		);
	}

	/**
	 * @return iterable<array{string}>
	 */
	public static function shippedLanguageCodeProvider(): iterable {
		$files = glob( __DIR__ . '/../../i18n/*.json' );

		foreach ( $files === false ? [] : $files as $file ) {
			yield [ basename( $file, '.json' ) ];
		}
	}

	private function assertHumanizesAsIn( string $languageCode, string $humanized ): void {
		$humanizationInLanguage = $this->humanizeJanuary1980( $languageCode, $languageCode );

		$this->assertNotSame( 'January 1980', $humanizationInLanguage, "$languageCode humanizes January 1980 in English" );
		$this->assertSame( $humanizationInLanguage, $humanized );
	}

	private function humanizeJanuary1980( string $languageCode, string $fallbackLanguageCode ): string {
		return EdtfFactory::newHumanizerForLanguage( $languageCode, $fallbackLanguageCode )
			->humanize( EdtfFactory::newParser()->parse( '1980-01' )->getEdtfValue() );
	}
}
