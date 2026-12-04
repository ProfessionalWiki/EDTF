<?php

namespace EDTF\PackagePrivate\Parser;

class Timezone {

	public function __construct(
		private ?int $tzHour,
		private ?int $tzMinute,
		private ?string $tzSign,
		private ?string $tzUtc
	) {
	}

	public function getTzSign(): ?string {
		return $this->tzSign;
	}

	public function getTzMinute(): ?int {
		return $this->tzMinute;
	}

	public function getTzHour(): ?int {
		return $this->tzHour;
	}

	public function getTzUtc(): ?string {
		return $this->tzUtc;
	}
}
