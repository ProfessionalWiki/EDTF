<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional\Level2;

use EDTF\PackagePrivate\Parser\Parser;
use EDTF\PackagePrivate\Parser\YearNumber;
use EDTF\Tests\Unit\FactoryTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @package EDTF\Tests\Functional
 */
#[CoversClass( Parser::class )]
#[CoversClass( YearNumber::class )]
class ExponentialYearTest extends TestCase {

	use FactoryTrait;

	public function testWithNegativeExponential(): void {
		$d = $this->createExtDate( 'Y-17E7' );
		$this->assertSame( -170000000, $d->getYear() );
	}

	public function testWithPositiveExponential(): void {
		$d = $this->createExtDate( 'Y17E4' );
		$this->assertSame( 170000, $d->getYear() );
	}

	public function testYearWithMoreDigitsThanAFloatHoldsIsExact(): void {
		$this->assertSame( 123456789012345670, $this->createExtDate( 'Y12345678901234567E1' )->getYear() );
	}
}