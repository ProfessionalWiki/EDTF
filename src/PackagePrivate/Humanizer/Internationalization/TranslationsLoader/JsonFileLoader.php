<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Humanizer\Internationalization\TranslationsLoader;

final class JsonFileLoader {

	private const MESSAGE_DOCUMENTATION_CODE = 'qqq';

	public function __construct( private readonly string $i18nPath ) {
	}

	/**
	 * @return array<string, string>
	 * @throws LoaderException
	 */
	public function load( string $languageCode ): array {
		$code = strtolower( $languageCode );
		$file = $this->i18nPath . "/$code.json";

		if ( !$this->isTranslationLanguageCode( $code ) || !file_exists( $file ) ) {
			return [];
		}

		$json = file_get_contents( $file );
		if ( $json === false ) {
			throw new LoaderException( "Failed to load translations from file $file" );
		}

		/** @var array<string, string> $translations */
		$translations = json_decode( $json, true );

		return $translations;
	}

	private function isTranslationLanguageCode( string $code ): bool {
		return preg_match( '/^[a-z0-9]+(-[a-z0-9]+)*\z/', $code ) === 1
			&& $code !== self::MESSAGE_DOCUMENTATION_CODE;
	}
}