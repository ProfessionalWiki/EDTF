<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate\Humanizer;

use EDTF\EdtfFactory;
use EDTF\EdtfValue;
use EDTF\HumanizationResult;
use EDTF\Model\Season;
use EDTF\PackagePrivate\Humanizer\HumanizerFactory;
use EDTF\PackagePrivate\Humanizer\Internationalization\Capitalizer;
use EDTF\PackagePrivate\Humanizer\InternationalizedHumanizer;
use EDTF\PackagePrivate\Humanizer\PrivateStructuredHumanizer;
use EDTF\Tests\TestDoubles\MarkedMessageBuilder;
use EDTF\Tests\TestDoubles\NullEdtfValue;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( PrivateStructuredHumanizer::class )]
#[CoversClass( HumanizationResult::class )]
class PrivateStructuredHumanizerTest extends TestCase {

	private const MESSAGES = [
		'edtf-date-season' => '$1 $2',
		'edtf-spring' => 'spring',
		'edtf-autumn' => 'autumn',
		'edtf-one-of-these' => 'one of these:',
		'edtf-list-and' => '$1 and $2',
		'edtf-list-or' => '$1 or $2',
		'edtf-season-or-later' => '$1 or a later season',
		'edtf-date-year' => '$1',
		'edtf-year-ce' => '$1 CE',
		'edtf-bc-year' => '$1 BCE',
		'edtf-set-all-years' => 'all years from $1 $2',
		'edtf-start' => '$1',
		'edtf-end' => 'to $1',
		'edtf-year-or-later' => '$1 or a later year',
	];

	public function testNotHumanized(): void {
		$result = $this->humanizeValue( new NullEdtfValue() );

		$this->assertFalse( $result->wasHumanized() );
		$this->assertSame( '', $result->getSimpleHumanization() );
	}

	public function testNonSet(): void {
		$this->assertHumanizedToSingleMessage( 'Spring 2021', $this->humanizeValue( new Season( 2021, 21 ) ) );
	}

	#[DataProvider( 'setOfUpToThreeMembersProvider' )]
	public function testSetOfUpToThreeMembersReadsAsOneMessageThatJoinsThemAsAList( string $edtf, string $humanization ): void {
		$this->assertHumanizedToSingleMessage( $humanization, $this->humanizeWithMarkedMessages( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function setOfUpToThreeMembersProvider(): iterable {
		yield 'two dates, one of which applies' => [ '[1985,1987]', '[list-or [date-year 1985] [date-year 1987]]' ];
		yield 'three dates, one of which applies' => [
			'[1985,1987,1989]',
			'[list-or [list [date-year 1985] [date-year 1987]] [date-year 1989]]'
		];
		yield 'two dates that all apply' => [ '{1985,1987}', '[list-and [date-year 1985] [date-year 1987]]' ];
		yield 'three dates that all apply' => [
			'{1985,1987,1989}',
			'[list-and [list [date-year 1985] [date-year 1987]] [date-year 1989]]'
		];
		yield 'range among the dates' => [
			'[1667,1668,1670..1672]',
			'[list-or [list [date-year 1667] [date-year 1668]] [set-one-year [date-year-start 1670] [date-year-end 1672]]]'
		];
		yield 'days, of which one has unspecified digits' => [
			'{1985-04-X5,1986-05-01}',
			'[list-and [date-day [date-year-in-date 1985] [april-in-date] [list-or [list [day-number 5] [day-number 15]] [day-number 25]]] [date-day [date-year-in-date 1986] [may-in-date] [day-number 1]]]'
		];
		yield 'years, of which one has unspecified last digits' => [
			'[197X,1985]',
			'[list-or [year-with-unspecified-last-digits 1970] [date-year 1985]]'
		];
	}

	/**
	 * @param list<string> $items
	 */
	#[DataProvider( 'setOfMembersOfDifferentPrecisionProvider' )]
	public function testSetOfMembersOfDifferentPrecisionReadsAsItemsUnderAContextMessage(
		string $edtf,
		string $contextMessage,
		array $items
	): void {
		$this->assertHumanizedToItems( $contextMessage, $items, $this->humanizeWithMarkedMessages( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string, list<string>}>
	 */
	public static function setOfMembersOfDifferentPrecisionProvider(): iterable {
		yield 'day and year' => [
			'[1985-04-12,1987]',
			'[one-of-these]',
			[ '[date-day [date-year-in-date 1985] [april-in-date] [day-number 12]]', '[date-year 1987]' ],
		];
		yield 'month and year, all of which apply' => [
			'{1985-04,1986}',
			'[all-of-these]',
			[ '[date-month [date-year-in-date 1985] [april]]', '[date-year 1986]' ],
		];
		yield 'season and month' => [
			'[1985-21,1985-04]',
			'[one-of-these]',
			[ '[date-season [spring] [date-year-in-date 1985]]', '[date-month [date-year-in-date 1985] [april]]' ],
		];
		yield 'range of years and a month' => [
			'[1985..1987,1988-04]',
			'[one-of-these]',
			[ '[set-one-year [date-year-start 1985] [date-year-end 1987]]', '[date-month [date-year-in-date 1988] [april]]' ],
		];
	}

	#[DataProvider( 'setOfMoreThanThreeMembersProvider' )]
	public function testSetOfMoreThanThreeMembersReadsAsItemsUnderAContextMessage(
		string $edtf,
		string $contextMessage
	): void {
		$this->assertHumanizedToItems(
			$contextMessage,
			[ '[date-year 1985]', '[date-year 1987]', '[date-year 1989]', '[date-year 1991]' ],
			$this->humanizeWithMarkedMessages( $edtf )
		);
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function setOfMoreThanThreeMembersProvider(): iterable {
		yield 'dates, one of which applies' => [ '[1985,1987,1989,1991]', '[one-of-these]' ];
		yield 'dates that all apply' => [ '{1985,1987,1989,1991}', '[all-of-these]' ];
	}

	/**
	 * @param list<string> $items
	 */
	#[DataProvider( 'setWithAnOpenEndProvider' )]
	public function testSetOfSeveralMembersWithAnOpenEndReadsAsItemsUnderAContextMessage(
		string $edtf,
		string $contextMessage,
		array $items
	): void {
		$this->assertHumanizedToItems( $contextMessage, $items, $this->humanizeWithMarkedMessages( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string, list<string>}>
	 */
	public static function setWithAnOpenEndProvider(): iterable {
		yield 'open start, all of which apply' => [
			'{..1980,1985}',
			'[all-of-these]',
			[ '[year-and-all-earlier [date-year 1980]]', '[date-year 1985]' ],
		];
		yield 'open end, one of which applies' => [
			'[1980,1985..]',
			'[one-of-these]',
			[ '[date-year 1980]', '[year-or-later [date-year 1985]]' ],
		];
	}

	#[DataProvider( 'setOfOneMemberProvider' )]
	public function testSetOfOneMemberReadsAsThatMember( string $edtf, string $humanization ): void {
		$this->assertHumanizedToSingleMessage( $humanization, $this->humanizeWithMarkedMessages( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function setOfOneMemberProvider(): iterable {
		yield 'date, which applies as the only one' => [ '[1985]', '[date-year 1985]' ];
		yield 'date that all apply' => [ '{1985}', '[date-year 1985]' ];
		yield 'year in a decade, as on its own rather than as the decade' => [ '[198X]', '[year-in-decade 1980]' ];
		yield 'open start' => [ '[..1985]', '[year-or-earlier [date-year 1985]]' ];
	}

	#[DataProvider( 'rangeOfOneDateProvider' )]
	public function testRangeFromADateToTheSameDateReadsAsThatDate( string $edtf, string $humanization ): void {
		$this->assertHumanizedToSingleMessage( $humanization, $this->humanizeWithMarkedMessages( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function rangeOfOneDateProvider(): iterable {
		yield 'year' => [ '{1985..1985}', '[date-year 1985]' ];
		yield 'day' => [
			'[1985-04-12..1985-04-12]',
			'[date-day [date-year-in-date 1985] [april-in-date] [day-number 12]]'
		];
	}

	#[DataProvider( 'rangeInSetProvider' )]
	public function testRangeInASetHasItsStartAndEndInTheirPositions( string $edtf, string $humanization ): void {
		$this->assertHumanizedToSingleMessage( $humanization, $this->humanizeWithMarkedMessages( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function rangeInSetProvider(): iterable {
		yield 'all years' => [ '{1985..1990}', '[set-all-years [date-year-start 1985] [date-year-end 1990]]' ];
		yield 'one month' => [
			'[1985-04..1985-06]',
			'[set-one-month [date-month-start [date-year-in-date 1985] [april-start]] [date-month-end [date-year-in-date 1985] [june-end]]]'
		];
		yield 'all days' => [
			'{1985-04-12..1985-04-14}',
			'[set-all-days [date-day-start [date-year-in-date 1985] [april-in-date] [day-number 12]] [date-day-end [date-year-in-date 1985] [april-in-date] [day-number 14]]]'
		];
	}

	public function testOneMessageStartsWithACapital(): void {
		$this->assertHumanizedToSingleMessage( 'Spring 2021 and autumn 2021', $this->humanize( '{2021-21,2021-23}' ) );
	}

	public function testItemsStartWithACapitalAndTheirContextMessageIsAsWritten(): void {
		$this->assertHumanizedToItems(
			'one of these:',
			[ 'Spring 2021', 'Autumn 2021', 'Spring 2022 or a later season' ],
			$this->humanize( '[2021-21,2021-23,2022-21..]' )
		);
	}

	#[DataProvider( 'setThatCrossesErasProvider' )]
	public function testYearsFromYear1OnOfASetThatCrossesErasReadWithTheirEra( string $edtf, string $humanization ): void {
		$this->assertHumanizedToSingleMessage( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function setThatCrossesErasProvider(): iterable {
		yield 'dates' => [ '[-0044,0014]', '45 BCE or 14 CE' ];
		yield 'range' => [ '{-0001..0001}', 'All years from 2 BCE to 1 CE' ];
		yield 'range of one date' => [ '[-0044,0014..0014]', '45 BCE or 14 CE' ];
	}

	public function testYearsFromYear1OnOfItemsThatCrossErasReadWithTheirEra(): void {
		$this->assertHumanizedToItems(
			'one of these:',
			[ '45 BCE', '14 CE or a later year' ],
			$this->humanize( '[-0044,0014..]' )
		);
	}

	private function humanize( string $edtf ): HumanizationResult {
		return $this->humanizeValue( EdtfFactory::newParser()->parse( $edtf )->getEdtfValue() );
	}

	private function humanizeValue( EdtfValue $edtf ): HumanizationResult {
		return ( new HumanizerFactory( [ 'en' => self::MESSAGES ] ) )->newStructuredHumanizer()->humanize( $edtf );
	}

	private function humanizeWithMarkedMessages( string $edtf ): HumanizationResult {
		$messageBuilder = new MarkedMessageBuilder();
		$capitalizer = new Capitalizer( 'en' );

		return ( new PrivateStructuredHumanizer(
			new InternationalizedHumanizer( $messageBuilder, $capitalizer ),
			$messageBuilder,
			$capitalizer
		) )->humanize( EdtfFactory::newParser()->parse( $edtf )->getEdtfValue() );
	}

	private function assertHumanizedToSingleMessage( string $expected, HumanizationResult $actual ): void {
		$this->assertSame(
			[ true, true, $expected, '', [] ],
			[
				$actual->wasHumanized(),
				$actual->isOneMessage(),
				$actual->getSimpleHumanization(),
				$actual->getContextMessage(),
				$actual->getStructuredHumanization(),
			]
		);
	}

	/**
	 * @param list<string> $expectedItems
	 */
	private function assertHumanizedToItems(
		string $expectedContextMessage,
		array $expectedItems,
		HumanizationResult $actual
	): void {
		$this->assertSame(
			[ true, false, $expectedContextMessage, $expectedItems ],
			[
				$actual->wasHumanized(),
				$actual->isOneMessage(),
				$actual->getContextMessage(),
				$actual->getStructuredHumanization(),
			]
		);
	}

}
