<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional;

use EDTF\EdtfFactory;
use EDTF\PackagePrivate\Humanizer\Internationalization\TranslationsLoader\JsonFileLoader;
use EDTF\PackagePrivate\Humanizer\InternationalizedHumanizer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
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
		$this->assertSame( '1981 BCE', $this->humanizeYearBeforeYearOne( '404', 'en' ) );
	}

	public function testLanguageComesBeforeTheFallbackLanguage(): void {
		$this->assertHumanizesAsIn( 'fr', $this->humanizeYearBeforeYearOne( 'fr', 'de' ) );
	}

	public function testLanguageWithoutTranslationsFallsBackToTheFallbackLanguage(): void {
		$this->assertHumanizesAsIn( 'fr', $this->humanizeYearBeforeYearOne( '404', 'fr' ) );
	}

	public function testMessageMissingInTheLanguageAndTheFallbackLanguageIsInEnglish(): void {
		$this->assertSame( '1981 BCE', $this->humanizeYearBeforeYearOne( '404', '405' ) );
	}

	public function testMessageMissingInALanguageThatIsItsOwnFallbackIsInEnglish(): void {
		$this->assertSame( '1981 BCE', $this->humanizeYearBeforeYearOne( '404', '404' ) );
	}

	#[DataProvider( 'codeThatIsNotAPlainLanguageCodeProvider' )]
	public function testCodeThatIsNotAPlainLanguageCodeFallsBackToTheFallbackLanguage( string $languageCode ): void {
		$this->assertHumanizesAsIn( 'de', $this->humanizeYearBeforeYearOne( $languageCode, 'de' ) );
	}

	/**
	 * @return iterable<array{string}>
	 */
	public static function codeThatIsNotAPlainLanguageCodeProvider(): iterable {
		yield 'path to a translation file' => [ '../i18n/fr' ];
		yield 'NUL byte' => [ "fr\0" ];
	}

	public function testMessageDocumentationCodeFallsBackToTheFallbackLanguage(): void {
		$this->assertHumanizesAsIn( 'de', $this->humanizeYearBeforeYearOne( 'qqq', 'de' ) );
	}

	public function testLanguageCodeWithASubtagHasItsTranslations(): void {
		$this->assertHumanizesAsIn( 'pt-br', $this->humanizeYearBeforeYearOne( 'pt-br', 'de' ) );
	}

	public function testLanguageCodeInCapitalsHasTheTranslationsOfTheLowercaseCode(): void {
		$this->assertHumanizesAsIn( 'fr', $this->humanizeYearBeforeYearOne( 'FR', 'de' ) );
	}

	/**
	 * Catches a lost English fallback only while a shipped language lacks a message that 197X needs.
	 */
	#[DataProviderExternal( TranslationFilesTest::class, 'languageCodeProvider' )]
	public function testShippedLanguageThatIsItsOwnFallbackHumanizesAsWithTheDefaultFallback( string $languageCode ): void {
		$year = EdtfFactory::newParser()->parse( '197X' )->getEdtfValue();

		$this->assertSame(
			EdtfFactory::newHumanizerForLanguage( $languageCode )->humanize( $year ),
			EdtfFactory::newHumanizerForLanguage( $languageCode, $languageCode )->humanize( $year )
		);
	}

	private function assertHumanizesAsIn( string $languageCode, string $humanized ): void {
		$humanizationInLanguage = $this->humanizeYearBeforeYearOne( $languageCode, $languageCode );

		$this->assertNotSame( '1981 BCE', $humanizationInLanguage, "$languageCode humanizes 1981 BCE in English" );
		$this->assertSame( $humanizationInLanguage, $humanized );
	}

	private function humanizeYearBeforeYearOne( string $languageCode, string $fallbackLanguageCode ): string {
		return EdtfFactory::newHumanizerForLanguage( $languageCode, $fallbackLanguageCode )
			->humanize( EdtfFactory::newParser()->parse( '-1980' )->getEdtfValue() );
	}
}
