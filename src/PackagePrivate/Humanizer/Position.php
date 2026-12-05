<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Humanizer;

/**
 * Where a date stands in a humanization: on its own, or at the start or end of a range, such as an interval. The
 * suffix of the variant of a date's message for the position, such as edtf-date-day-end.
 */
enum Position: string {

	case Standalone = '';
	case Start = '-start';
	case End = '-end';

	/**
	 * The form of the month and season names in the variant of a date's message for the position
	 */
	public function nameForm(): MessageForm {
		return match ( $this ) {
			self::Standalone => MessageForm::Base,
			self::Start => MessageForm::Start,
			self::End => MessageForm::End,
		};
	}

}
