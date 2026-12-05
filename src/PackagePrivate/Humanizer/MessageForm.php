<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Humanizer;

/**
 * The form a name or year message takes where it stands, as the suffix of its key, such as edtf-april-in-date for the
 * month of a date with a day, or edtf-april-end for the month of a date at the end of a range
 */
enum MessageForm: string {

	case Base = '';
	case InDate = '-in-date';
	case Start = '-start';
	case End = '-end';

}
