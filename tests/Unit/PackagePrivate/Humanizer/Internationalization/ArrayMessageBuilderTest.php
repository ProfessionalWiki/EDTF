<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate\Humanizer\Internationalization;

use EDTF\PackagePrivate\Humanizer\Internationalization\ArrayMessageBuilder;
use EDTF\PackagePrivate\Humanizer\Internationalization\UnknownMessageKey;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( ArrayMessageBuilder::class )]
class ArrayMessageBuilderTest extends TestCase {

	public function testMessageOfAnotherKeyIsUnknown(): void {
		$builder = $this->newBuilder( [ 'right-key' => 'Right result' ] );

		$this->expectException( UnknownMessageKey::class );
		$builder->buildMessage( 'unknown-message' );
	}

	public function testBuildsTheMessageOfItsKey(): void {
		$builder = $this->newBuilder( [
			'wrong-key' => 'Wrong result',
			'right-key' => 'Right result',
			'another-wrong-key' => 'Another wrong result',
		] );

		$this->assertSame( 'Right result', $builder->buildMessage( 'right-key' ) );
	}

	public function testHasTheMessageOfItsKey(): void {
		$this->assertTrue( $this->newBuilder( [ 'key' => 'message' ] )->has( 'key' ) );
	}

	public function testLacksTheMessageOfAnotherKey(): void {
		$this->assertFalse( $this->newBuilder( [ 'key' => 'message' ] )->has( 'another-key' ) );
	}

	public function testEachParameterTakesItsArgument(): void {
		$this->assertSame(
			'This was written by Jeroen De Dauw on 2021-02-21 (2021-02-21)',
			$this->buildMessage( 'This was written by $2 on $1 ($1)', '2021-02-21', 'Jeroen De Dauw' )
		);
	}

	public function testTenthParameterIsTheTenthArgument(): void {
		$this->assertSame(
			'first, tenth',
			$this->buildMessage(
				'$1, $10',
				'first', 'second', 'third', 'fourth', 'fifth', 'sixth', 'seventh', 'eighth', 'ninth', 'tenth'
			)
		);
	}

	public function testArgumentIsInsertedAsWritten(): void {
		$this->assertSame( '$2 and $1', $this->buildMessage( '$1 and $2', '$2', '$1' ) );
	}

	public function testEachPluralCountsByItsOwnParameter(): void {
		$this->assertSame(
			'day 1 and 3 months',
			$this->buildMessage( 'day{{PLURAL:$1||s}} $1 and $2 month{{PLURAL:$2||s}}', '1', '3' )
		);
	}

	#[DataProvider( 'countProvider' )]
	public function testPluralTakesTheFirstFormForOneAndTheLastForAnyOtherCount( string $count, string $form ): void {
		$this->assertSame( $form, $this->buildMessage( '{{PLURAL:$1|one|few|other}}', $count ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function countProvider(): iterable {
		yield 'one' => [ '1', 'one' ];
		yield 'zero' => [ '0', 'other' ];
		yield 'two' => [ '2', 'other' ];
		yield 'eleven' => [ '11', 'other' ];
	}

	public function testEmptyLastFormIsAForm(): void {
		$this->assertSame( '3 avril', $this->buildMessage( '$1{{PLURAL:$1|er|}} avril', '3' ) );
	}

	public function testSingleFormIsTheFormOfEveryCount(): void {
		$this->assertSame( 'only', $this->buildMessage( '{{PLURAL:$1|only}}', '5' ) );
	}

	public function testExplicitNumberFormWinsOverTheCategoryForm(): void {
		$this->assertSame( 'twelve', $this->buildMessage( '{{PLURAL:$1|one|12=twelve|other}}', '12' ) );
	}

	public function testExplicitNumberFormIsNoCategoryForm(): void {
		$this->assertSame( 'other', $this->buildMessage( '{{PLURAL:$1|12=twelve|one|other}}', '2' ) );
	}

	public function testOnlyExplicitFormsGiveNothingForAnotherCount(): void {
		$this->assertSame( '2', $this->buildMessage( '$1{{PLURAL:$1|1=er}}', '2' ) );
	}

	#[DataProvider( 'pluralSpellingProvider' )]
	public function testPluralIsReadInEachSpellingMediaWikiAccepts( string $message ): void {
		$this->assertSame( '1er jour', $this->buildMessage( $message, '1' ) );
	}

	/**
	 * @return iterable<string, array{string}>
	 */
	public static function pluralSpellingProvider(): iterable {
		yield 'in lowercase' => [ '$1{{plural:$1|er|e}} jour' ];
		yield 'with spaces around the word and the parameter' => [ '$1{{ PLURAL: $1 |er|e}} jour' ];
		yield 'with spaces around the forms' => [ '$1{{PLURAL:$1| 1=er | e }} jour' ];
	}

	private function buildMessage( string $message, string ...$arguments ): string {
		return $this->newBuilder( [ 'key' => $message ] )->buildMessage( 'key', ...$arguments );
	}

	/**
	 * @param array<string, string> $messages
	 */
	private function newBuilder( array $messages ): ArrayMessageBuilder {
		return new ArrayMessageBuilder( $messages );
	}

}
