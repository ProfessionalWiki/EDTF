<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\Model;

use EDTF\Model\Qualification;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @package EDTF\Tests\Unit
 */
#[CoversClass( Qualification::class )]
class QualificationTest extends TestCase {

	public function testUncertain(): void {
		$q = new Qualification( Qualification::UNCERTAIN, Qualification::UNDEFINED, Qualification::UNDEFINED );
		$this->assertTrue( $q->yearIsUncertain() );
	}

	public function testUncertainWithNullPart(): void {
		$q = Qualification::newFullyKnown();
		$this->assertFalse( $q->isUncertain() );

		$q = new Qualification( Qualification::UNCERTAIN, Qualification::UNDEFINED, Qualification::UNDEFINED );
		$this->assertTrue( $q->isUncertain() );
	}

	public function testApproximateWithNullPart(): void {
		$q = new Qualification( Qualification::UNDEFINED, Qualification::APPROXIMATE, Qualification::UNDEFINED );
		$this->assertTrue( $q->isApproximate() );
		$this->assertFalse( $q->yearIsApproximate() );
		$this->assertTrue( $q->monthIsApproximate() );
		$this->assertFalse( $q->dayIsApproximate() );
	}

	#[DataProvider( 'approximatePartProvider' )]
	public function testQualificationWithAnApproximatePartIsApproximate( Qualification $qualification ): void {
		$this->assertTrue( $qualification->isApproximate() );
	}

	/**
	 * @return iterable<array{Qualification}>
	 */
	public static function approximatePartProvider(): iterable {
		yield 'approximate year' => [
			new Qualification( Qualification::APPROXIMATE, Qualification::UNDEFINED, Qualification::UNDEFINED )
		];
		yield 'uncertain and approximate day' => [
			new Qualification( Qualification::UNDEFINED, Qualification::UNDEFINED, Qualification::UNCERTAIN_AND_APPROXIMATE )
		];
	}

	public function testQualificationWithOnlyUncertainPartsIsNotApproximate(): void {
		$qualification = new Qualification( Qualification::UNCERTAIN, Qualification::UNCERTAIN, Qualification::UNCERTAIN );

		$this->assertFalse( $qualification->isApproximate() );
	}

	/**
	 * @param array<string, bool> $known
	 */
	#[DataProvider( 'oneQualifiedPartProvider' )]
	public function testOnlyThePartsWithoutAQualifierAreKnown( Qualification $qualification, array $known ): void {
		$this->assertSame(
			$known,
			[
				'year' => $qualification->yearIsKnown(),
				'month' => $qualification->monthIsKnown(),
				'day' => $qualification->dayIsKnown()
			]
		);
	}

	/**
	 * @return iterable<array{Qualification, array<string, bool>}>
	 */
	public static function oneQualifiedPartProvider(): iterable {
		yield 'uncertain year' => [
			new Qualification( Qualification::UNCERTAIN, Qualification::UNDEFINED, Qualification::UNDEFINED ),
			[ 'year' => false, 'month' => true, 'day' => true ]
		];
		yield 'approximate month' => [
			new Qualification( Qualification::UNDEFINED, Qualification::APPROXIMATE, Qualification::UNDEFINED ),
			[ 'year' => true, 'month' => false, 'day' => true ]
		];
		yield 'uncertain and approximate day' => [
			new Qualification( Qualification::UNDEFINED, Qualification::UNDEFINED, Qualification::UNCERTAIN_AND_APPROXIMATE ),
			[ 'year' => true, 'month' => true, 'day' => false ]
		];
	}

	public function testQualificationWithTheSameQualifierOnEveryPartIsUniform(): void {
		$qualification = new Qualification( Qualification::UNCERTAIN, Qualification::UNCERTAIN, Qualification::UNCERTAIN );

		$this->assertTrue( $qualification->isUniform() );
	}

	#[DataProvider( 'oneDifferentlyQualifiedPartProvider' )]
	public function testQualificationWithAPartQualifiedDifferentlyIsNotUniform( Qualification $qualification ): void {
		$this->assertFalse( $qualification->isUniform() );
	}

	/**
	 * @return iterable<array{Qualification}>
	 */
	public static function oneDifferentlyQualifiedPartProvider(): iterable {
		yield 'year' => [ new Qualification( Qualification::APPROXIMATE, Qualification::UNCERTAIN, Qualification::UNCERTAIN ) ];
		yield 'month' => [ new Qualification( Qualification::UNCERTAIN, Qualification::APPROXIMATE, Qualification::UNCERTAIN ) ];
		yield 'day' => [ new Qualification( Qualification::UNCERTAIN, Qualification::UNCERTAIN, Qualification::APPROXIMATE ) ];
	}

	public function testMonthAndYearWithTheSameQualifierHaveTheSameQualificationWhateverTheDay(): void {
		$qualification = new Qualification( Qualification::UNCERTAIN, Qualification::UNCERTAIN, Qualification::APPROXIMATE );

		$this->assertTrue( $qualification->monthAndYearHaveTheSameQualification() );
	}

	public function testMonthQualifiedDifferentlyFromTheYearDoesNotHaveTheSameQualification(): void {
		$qualification = new Qualification( Qualification::UNCERTAIN, Qualification::APPROXIMATE, Qualification::UNCERTAIN );

		$this->assertFalse( $qualification->monthAndYearHaveTheSameQualification() );
	}

	public function testUncertainAndApproximate(): void {
		$q = new Qualification( Qualification::UNCERTAIN_AND_APPROXIMATE, Qualification::UNDEFINED, Qualification::UNDEFINED );
		$this->assertTrue( $q->yearIsUncertain() );
		$this->assertTrue( $q->yearIsApproximate() );
	}

	public function testIsFullyKnown(): void {
		$qualification = new Qualification(
			Qualification::UNDEFINED,
			Qualification::UNDEFINED,
			Qualification::UNDEFINED
		);

		$this->assertTrue( $qualification->isFullyKnown() );
	}

	#[DataProvider( 'notFullyKnownProvider' )]
	public function testIsNotFullyKnown( Qualification $qualification ): void {
		$this->assertFalse( $qualification->isFullyKnown() );
	}

	/**
	 * @return iterable<array{Qualification}>
	 */
	public static function notFullyKnownProvider(): iterable {
		yield [
			new Qualification(
				Qualification::UNCERTAIN,
				Qualification::UNDEFINED,
				Qualification::UNDEFINED
			)
		];

		yield [
			new Qualification(
				Qualification::UNDEFINED,
				Qualification::APPROXIMATE,
				Qualification::UNDEFINED
			)
		];

		yield [
			new Qualification(
				Qualification::UNDEFINED,
				Qualification::UNDEFINED,
				Qualification::UNCERTAIN_AND_APPROXIMATE
			)
		];
	}

	#[DataProvider( 'invalidQualificationProvider' )]
	public function testInvalidQualificationOfAnyPartIsRejected( int $year, int $month, int $day ): void {
		$this->expectException( InvalidArgumentException::class );

		new Qualification( $year, $month, $day );
	}

	/**
	 * @return iterable<array{int, int, int}>
	 */
	public static function invalidQualificationProvider(): iterable {
		yield 'year' => [ 4, Qualification::UNDEFINED, Qualification::UNDEFINED ];
		yield 'month' => [ Qualification::UNDEFINED, 4, Qualification::UNDEFINED ];
		yield 'day' => [ Qualification::UNDEFINED, Qualification::UNDEFINED, 4 ];
		yield 'negative' => [ -1, Qualification::UNDEFINED, Qualification::UNDEFINED ];
	}

}
