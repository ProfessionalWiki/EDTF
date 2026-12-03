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
		return self::newInternationalizedHumanizer( $languageCode, $fallbackLanguageCode );
	}

	public static function newStructuredHumanizerForLanguage(
		string $languageCode,
		string $fallbackLanguageCode = 'en'
	): StructuredHumanizer {
		return new PrivateStructuredHumanizer(
			self::newInternationalizedHumanizer( $languageCode, $fallbackLanguageCode ),
			self::newMessageBuilder( $languageCode, $fallbackLanguageCode )
		);
	}

	private static function newInternationalizedHumanizer(
		string $languageCode,
		string $fallbackLanguageCode
	): InternationalizedHumanizer {
		return new InternationalizedHumanizer(
			self::newMessageBuilder( $languageCode, $fallbackLanguageCode ),
			self::getLanguageStrategy( $languageCode )
		);
	}

	/**
	 * FIXME: catch LoaderException and fall back
	 * @throws LoaderException
	 */
	private static function newMessageBuilder(
		string $languageCode,
		string $fallbackLanguageCode
	): MessageBuilder {
		$loader = new JsonFileLoader( __DIR__ . '/../i18n' );
		$messages = [];

		foreach ( array_unique( [ $languageCode, $fallbackLanguageCode, self::SOURCE_LANGUAGE_CODE ] ) as $code ) {
			$messages += $loader->load( $code );
		}

		return new ArrayMessageBuilder( $messages );
	}

	private static function getLanguageStrategy( string $languageCode ): LanguageStrategy {
		switch ( $languageCode ) {
			case 'en':
				return new EnglishStrategy();
			default:
				return new DefaultStrategy();
		}
	}
}
