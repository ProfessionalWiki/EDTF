<?php

namespace EDTF\Tests\Unit\PackagePrivate\Parser;

use EDTF\PackagePrivate\Parser\Qualification;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass( Qualification::class )]
class QualificationTest extends TestCase {

	public function testCreateQualification(): void {
		$yearOpenFlag = '?';
		$monthOpenFlag = null;
		$dayOpenFlag = '~';
		$yearCloseFlag = null;
		$monthCloseFlag = '%';
		$dayCloseFlag = null;

		$qualification = new Qualification(
			$yearOpenFlag,
			$monthOpenFlag,
			$dayOpenFlag,
			$yearCloseFlag,
			$monthCloseFlag,
			$dayCloseFlag
		);

		$this->assertSame( '?', $qualification->getYearOpenFlag() );
		$this->assertNull( $qualification->getMonthOpenFlag() );
		$this->assertSame( '~', $qualification->getDayOpenFlag() );
		$this->assertNull( $qualification->getYearCloseFlag() );
		$this->assertSame( '%', $qualification->getMonthCloseFlag() );
		$this->assertNull( $qualification->getDayCloseFlag() );
	}
}