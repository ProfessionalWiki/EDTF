<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate;

use EDTF\PackagePrivate\SaneParser;
use EDTF\ParsingResult;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass( SaneParser::class )]
#[CoversClass( ParsingResult::class )]
class SaneParserTest extends TestCase {

	public function testInvalidEdtfResultsInErrorMessage(): void {
		$this->assertSame(
			'Intervals can contain / only once',
			( new SaneParser() )->parse( '2000/2001/2002' )->getErrorMessage()
		);
	}

}
