<?php

namespace EDTF\PackagePrivate\Parser;

class Timezone {

	public function __construct(
		private readonly ?int $tzHour,
		private readonly ?int $tzMinute,
		private readonly ?string $tzSign,
		private readonly ?string $tzUtc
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
