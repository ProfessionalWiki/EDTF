<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Humanizer;

final class HumanizedSetDates {

	/**
	 * @param string[] $humanizedDates
	 */
	public function __construct( public readonly array $humanizedDates ) {
	}

	public function shouldUseList(): bool {
		$allText = implode( '', $this->humanizedDates );

		if ( str_contains( $allText, ',' ) ) {
			return true;
		}

		return strlen( $allText ) > 50
			&& !ctype_digit( $allText );
	}

}
