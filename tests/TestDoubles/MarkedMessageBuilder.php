<?php

declare( strict_types = 1 );

namespace EDTF\Tests\TestDoubles;

use EDTF\PackagePrivate\Humanizer\Internationalization\MessageBuilder;
use EDTF\PackagePrivate\Humanizer\Internationalization\UnknownMessageKey;
use Override;

/**
 * Builds each message as its key, without the edtf- prefix, and its arguments in brackets, such as
 * "[date-month [date-year-in-date 1985] [april]]", so that a humanization shows which message and form each part uses
 */
class MarkedMessageBuilder implements MessageBuilder {

	/**
	 * @param list<string> $missingKeys Keys of messages the language lacks
	 */
	public function __construct( private readonly array $missingKeys = [] ) {
	}

	#[Override]
	public function buildMessage( string $messageKey, string ...$arguments ): string {
		if ( !$this->has( $messageKey ) ) {
			throw new UnknownMessageKey( $messageKey );
		}

		return '[' . implode( ' ', [ substr( $messageKey, strlen( 'edtf-' ) ), ...$arguments ] ) . ']';
	}

	#[Override]
	public function has( string $messageKey ): bool {
		return !in_array( $messageKey, $this->missingKeys, true );
	}

}
