<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Humanizer;

/**
 * The form a name or year message takes where it stands, as the suffix of its key, such as edtf-april-in-date for the
 * month of a date with a day
 */
enum MessageForm: string {

	case Base = '';
	case InDate = '-in-date';

}
