<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Humanizer\Internationalization\TranslationsLoader;

class JsonFileLoader implements Loader {

	private const MESSAGE_DOCUMENTATION_CODE = 'qqq';

	private string $i18nPath;

	public function __construct( string $i18nPath ) {
		$this->i18nPath = $i18nPath;
	}

	/**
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