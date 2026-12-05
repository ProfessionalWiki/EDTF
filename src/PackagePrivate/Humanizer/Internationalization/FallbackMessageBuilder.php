<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Humanizer\Internationalization;

use Override;

/**
 * Builds each message in the first language that has it
 */
final class FallbackMessageBuilder implements MessageBuilder {

	/**
	 * @param ArrayMessageBuilder[] $languages In lookup order
	 */
	public function __construct( private readonly array $languages ) {
	}

	/**
	 * @throws UnknownMessageKey
	 */
	#[Override]
	public function buildMessage( string $messageKey, string ...$arguments ): string {
		foreach ( $this->languages as $language ) {
			if ( $language->has( $messageKey ) ) {
				return $language->buildMessage( $messageKey, ...$arguments );
			}
		}

		throw new UnknownMessageKey( "Translation for key '$messageKey' was not found" );
	}

}
