<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Humanizer\Internationalization;

use Override;
use RuntimeException;

final class ArrayMessageBuilder implements MessageBuilder {

	/**
	 * @param array<string, string> $messages The messages of one language
	 */
	public function __construct( private readonly array $messages ) {
	}

	/**
	 * @throws UnknownMessageKey
	 */
	#[Override]
	public function buildMessage( string $messageKey, string ...$arguments ): string {
		$message = $this->messages[$messageKey]
			?? throw new UnknownMessageKey( "Translation for key '$messageKey' was not found" );
		$arguments = array_values( $arguments );

		return $this->replaceParameters( $this->replacePlurals( $message, $arguments ), $arguments );
	}

	/**
	 * Runs before the parameters are replaced, so that no argument is read as message syntax
	 *
	 * @param list<string> $arguments
	 */
	private function replacePlurals( string $message, array $arguments ): string {
		// Most messages have no {{PLURAL}}, and the check is faster than the regular expression
		if ( !str_contains( $message, '{{' ) ) {
			return $message;
		}

		return preg_replace_callback(
			'/{{\s*PLURAL:\s*\$(\d+)\s*\|([^{}]*)}}/i',
			fn ( array $matches ): string => $this->pluralForm(
				(int)( $arguments[(int)$matches[1] - 1] ?? 0 ),
				array_map( trim( ... ), explode( '|', $matches[2] ) )
			),
			$message
		) ?? throw new RuntimeException( preg_last_error_msg() );
	}

	/**
	 * The form for an explicit number that matches the count, such as 1=er; else the first form for 1 and the last form
	 * for any other count, as English reads them. Other languages' plural forms are left to translators, who write an
	 * explicit number where they need one.
	 *
	 * @param list<string> $forms
	 */
	private function pluralForm( int $count, array $forms ): string {
		$formsWithoutNumber = [];

		foreach ( $forms as $form ) {
			if ( preg_match( '/^(\d+)=(.*)$/s', $form, $explicitForm ) !== 1 ) {
				$formsWithoutNumber[] = $form;
			} elseif ( $explicitForm[1] === (string)$count ) {
				return $explicitForm[2];
			}
		}

		if ( $formsWithoutNumber === [] ) {
			return '';
		}

		return $count === 1 ? $formsWithoutNumber[0] : $formsWithoutNumber[count( $formsWithoutNumber ) - 1];
	}

	/**
	 * @param list<string> $arguments
	 */
	private function replaceParameters( string $text, array $arguments ): string {
		// Many messages have no parameters, and the check is faster than the regular expression
		if ( !str_contains( $text, '$' ) ) {
			return $text;
		}

		return preg_replace_callback(
			'/\$(\d+)/',
			static fn ( array $matches ): string => $arguments[(int)$matches[1] - 1] ?? $matches[0],
			$text
		) ?? throw new RuntimeException( preg_last_error_msg() );
	}

	#[Override]
	public function has( string $messageKey ): bool {
		return array_key_exists( $messageKey, $this->messages );
	}

}
