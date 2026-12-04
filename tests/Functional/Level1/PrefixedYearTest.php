<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional\Level1;

use EDTF\Model\ExtDate;
use EDTF\Model\ExtDateTime;
use EDTF\PackagePrivate\Parser\Parser;
use EDTF\Tests\Unit\FactoryTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @package EDTF\Tests\Unit
 */
#[CoversClass( ExtDate::class )]
#[CoversClass( ExtDateTime::class )]
#[CoversClass( Parser::class )]
class PrefixedYearTest extends TestCase {

	use FactoryTrait;

	public function testPositiveYear(): void {
		$dateTime = $this->createExtDate( 'Y170000002' );

		$this->assertSame( 170000002, $dateTime->getYear() );
	}

	public function testNegativeYear(): void {
		$dateTime = $this->createExtDate( 'Y-170000002' );

		$this->assertSame( -170000002, $dateTime->getYear() );
	}

	public function testLatestSupportedYearEndsOnItsLastSecond(): void {
		$this->assertSame( 315569457832780799, $this->createExtDate( 'Y9999999999' )->getMax() ); // 9999999999-12-31T23:59:59Z
	}

	public function testEarliestSupportedYearStartsOnItsFirstSecond(): void {
		$this->assertSame( -315569582135596800, $this->createExtDate( 'Y-9999999999' )->getMin() ); // -9999999999-01-01T00:00:00Z
	}
}