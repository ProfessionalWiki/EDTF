<?php

declare( strict_types = 1 );

namespace EDTF;

interface EdtfNormalizer {

	/**
	 * Corrects spaces around the value and its separators, letter case, and "?~" for "%", such as "[2020, 2021]" to
	 * "[2020,2021]". Returns the string unchanged if that does not give valid EDTF.
	 */
	public function normalize( string $string ): string;

}
