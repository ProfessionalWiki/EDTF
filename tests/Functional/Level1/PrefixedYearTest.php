<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional\Level1;

use EDTF\Model\ExtDate;
use EDTF\Model\ExtDateTime;
use EDTF\PackagePrivate\Parser\Parser;
use EDTF\Tests\Unit\FactoryTrait;
use EDTF\Tests\UtcTimestamp;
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

	public function testLatestAcceptedYearIsReadExactly(): void {
		$this->assertSame( PHP_INT_MAX, $this->createExtDate( 'Y9223372036854775807' )->getYear() );
	}

	public function testEarliestAcceptedYearIsTheNegativeOfTheLatest(): void {
		$this->assertSame( -PHP_INT_MAX, $this->createExtDate( 'Y-9223372036854775807' )->getYear() );
	}

	public function testLatestYearThatEndsWithinTheIntRangeEndsOnItsLastSecond(): void {
		$this->assertSame(
			UtcTimestamp::of( '+292277026595-12-31T23:59:59' ),
			$this->createExtDate( 'Y292277026595' )->getMax()
		);
	}

	public function testYearThatEndsAfterTheIntRangeEndsAtTheLatestTimestamp(): void {
		$this->assertSame( PHP_INT_MAX, $this->createExtDate( 'Y292277026596' )->getMax() );
	}

	public function testEarliestYearThatStartsWithinTheIntRangeStartsOnItsFirstSecond(): void {
		$this->assertSame(
			UtcTimestamp::of( '-292277022656-01-01' ),
			$this->createExtDate( 'Y-292277022656' )->getMin()
		);
	}

	public function testYearThatStartsBeforeTheIntRangeStartsAtTheEarliestTimestamp(): void {
		$this->assertSame( PHP_INT_MIN, $this->createExtDate( 'Y-292277022657' )->getMin() );
	}
}