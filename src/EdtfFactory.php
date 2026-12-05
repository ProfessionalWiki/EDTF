<?php

declare( strict_types = 1 );

namespace EDTF;

use EDTF\PackagePrivate\Humanizer\HumanizerFactory;
use EDTF\PackagePrivate\Humanizer\Internationalization\TranslationsLoader\JsonFileLoader;
use EDTF\PackagePrivate\Humanizer\Internationalization\TranslationsLoader\LoaderException;
use EDTF\PackagePrivate\SaneParser;
use EDTF\PackagePrivate\Validator;

class EdtfFactory {

	private const SOURCE_LANGUAGE_CODE = 'en';

	public static function newParser(): EdtfParser {
		return new SaneParser();
	}

	public static function newValidator(): EdtfValidator {
		return Validator::newInstance();
	}

	/**
	 * Humanizer that returns a single string. Does not support sets.
	 * If you want set support, use the more complex StructuredHumanizer returned by @see newStructuredHumanizerForLanguage.
	 */
	public static function newHumanizerForLanguage(
		string $languageCode,
		string $fallbackLanguageCode = 'en'
	): Humanizer {
		return self::newHumanizerFactory( $languageCode, $fallbackLanguageCode )->newHumanizer();
	}

	public static function newStructuredHumanizerForLanguage(
		string $languageCode,
		string $fallbackLanguageCode = 'en'
	): StructuredHumanizer {
		return self::newHumanizerFactory( $languageCode, $fallbackLanguageCode )->newStructuredHumanizer();
	}

	private static function newHumanizerFactory( string $languageCode, string $fallbackLanguageCode ): HumanizerFactory {
		return new HumanizerFactory( self::loadTranslations( $languageCode, $fallbackLanguageCode ) );
	}

	/**
	 * @throws LoaderException
	 * @return array<string, array<string, string>> Messages by language code, in lookup order, of the languages that
	 * have translations
	 */
	private static function loadTranslations( string $languageCode, string $fallbackLanguageCode ): array {
		$loader = new JsonFileLoader( __DIR__ . '/../i18n' );
		$translations = [];

		$codes = array_map( strtolower( ... ), [ $languageCode, $fallbackLanguageCode, self::SOURCE_LANGUAGE_CODE ] );

		foreach ( array_unique( $codes ) as $code ) {
			$messages = $loader->load( $code );

			if ( $messages !== [] ) {
				$translations[$code] = $messages;
			}
		}

		return $translations;
	}
}
