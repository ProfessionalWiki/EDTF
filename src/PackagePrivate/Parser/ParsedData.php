<?php

namespace EDTF\PackagePrivate\Parser;

class ParsedData {

	public function __construct(
		private Date $date,
		private Time $time,
		private Qualification $qualification,
		private Timezone $timezone
	) {
	}

	public function getDate(): Date {
		return $this->date;
	}

	public function getTime(): Time {
		return $this->time;
	}

	public function getQualification(): Qualification {
		return $this->qualification;
	}

	public function getTimezone(): Timezone {
		return $this->timezone;
	}
}
