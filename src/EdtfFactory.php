<?php

declare( strict_types = 1 );

namespace EDTF;

use EDTF\PackagePrivate\Humanizer\Internationalization\ArrayMessageBuilder;
use EDTF\PackagePrivate\Humanizer\Internationalization\MessageBuilder;
use EDTF\PackagePrivate\Humanizer\Internationalization\TranslationsLoader\JsonFileLoader;
use EDTF\PackagePrivate\Humanizer\Internationalization\TranslationsLoader\LoaderException;
use EDTF\PackagePrivate\Humanizer\InternationalizedHumanizer;
use EDTF\PackagePrivate\Humanizer\PrivateStructuredHumanizer;
use EDTF\PackagePrivate\Humanizer\Strategy\EnglishStrategy;
use EDTF\PackagePrivate\Humanizer\Strategy\DefaultStrategy;
use EDTF\PackagePrivate\Humanizer\Strategy\LanguageStrategy;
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
		return self::newInternationalizedHumanizer( self::loadTranslations( $languageCode, $fallbackLanguageCode ) );
	}

	public static function newStructuredHumanizerForLanguage(
		string $languageCode,
		string $fallbackLanguageCode = 'en'
	): StructuredHumanizer {
		$translations = self::loadTranslations( $languageCode, $fallbackLanguageCode );

		return new PrivateStructuredHumanizer(
			self::newInternationalizedHumanizer( $translations ),
			self::newMessageBuilder( $translations )
		);
	}

	/**
	 * FIXME: catch LoaderException and fall back
	 * @throws LoaderException
	 * @return array<string, array<string, string>> Messages by language code, in lookup order, of the languages that
	 * have translations
	 */
	private static function loadTranslations( string $languageCode, string $fallbackLanguageCode ): array {
		$loader = new JsonFileLoader( __DIR__ . '/../i18n' );
		$translations = [];

		foreach ( array_unique( [ $languageCode, $fallbackLanguageCode, self::SOURCE_LANGUAGE_CODE ] ) as $code ) {
			$messages = $loader->load( $code );

			if ( $messages !== [] ) {
				$translations[$code] = $messages;
			}
		}

		return $translations;
	}

	/**
	 * @param array<string, array<string, string>> $translations
	 */
	private static function newInternationalizedHumanizer( array $translations ): InternationalizedHumanizer {
		return new InternationalizedHumanizer(
			self::newMessageBuilder( $translations ),
			self::getLanguageStrategy( array_key_first( $translations ) ?? self::SOURCE_LANGUAGE_CODE )
		);
	}

	/**
	 * @param array<string, array<string, string>> $translations
	 */
	private static function newMessageBuilder( array $translations ): MessageBuilder {
		$messages = [];

		foreach ( $translations as $languageMessages ) {
			$messages += $languageMessages;
		}

		return new ArrayMessageBuilder( $messages );
	}

	private static function getLanguageStrategy( string $languageCode ): LanguageStrategy {
		switch ( self::baseLanguageCode( $languageCode ) ) {
			case 'en':
				return new EnglishStrategy();
			default:
				return new DefaultStrategy();
		}
	}

	private static function baseLanguageCode( string $languageCode ): string {
		return strtolower( explode( '-', $languageCode )[0] );
	}
}
