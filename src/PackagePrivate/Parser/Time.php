<?php

namespace EDTF\PackagePrivate\Parser;

class Time {

	public function __construct(
		private readonly ?int $hour,
		private readonly ?int $minute,
		private readonly ?int $second
	) {
	}

	public function getHour(): ?int {
		return $this->hour;
	}

	public function getMinute(): ?int {
		return $this->minute;
	}

	public function getSecond(): ?int {
		return $this->second;
	}
}
