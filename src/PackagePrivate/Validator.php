<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate;

use EDTF\EdtfValidator;
use Override;

final class Validator implements EdtfValidator {

	public static function newInstance(): self {
		return new self( new SaneParser() );
	}

	private function __construct( private readonly SaneParser $parser ) {
	}

	#[Override]
	public function isValidEdtf( string $string ): bool {
		return $this->parser->parse( $string )->isValid();
	}

}
