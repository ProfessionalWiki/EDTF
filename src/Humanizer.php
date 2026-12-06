<?php

declare( strict_types = 1 );

namespace EDTF;

/**
 * Humanizer that returns a single line, for a set too: "1667, 1668, a year from 1670 to 1672 or 1680".
 * The @see StructuredHumanizer shows some sets, such as those of more than three members, as a list of their members
 * under a heading.
 */
interface Humanizer {

	/**
	 * Returns a natural language version of the EDTF value,
	 * or an empty string if the EDTF value is not supported.
	 */
	public function humanize( EdtfValue $edtf ): string;

}
