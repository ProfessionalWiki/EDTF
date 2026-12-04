<?php

declare( strict_types = 1 );

namespace EDTF\Model;

class IntervalSide {

	private function __construct(
		private readonly int $type,
		private readonly ExtDate|Season|null $date = null
	) {
	}

	public static function newFromDate( ExtDate|Season $date ): self {
		return new self( Interval::NORMAL, $date );
	}

	public static function newOpenInterval(): self {
		return new self( Interval::OPEN );
	}

	public static function newUnknownInterval(): self {
		return new self( Interval::UNKNOWN );
	}

	public function isNormalInterval(): bool {
		return $this->type === Interval::NORMAL;
	}

	public function isOpenInterval(): bool {
		return Interval::OPEN === $this->type;
	}

	public function isUnknownInterval(): bool {
		return Interval::UNKNOWN === $this->type;
	}

	public function getDate(): ExtDate|Season|null {
		return $this->date;
	}

}
