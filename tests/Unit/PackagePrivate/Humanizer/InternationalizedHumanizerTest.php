<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate\Humanizer;

use EDTF\EdtfFactory;
use EDTF\EdtfValue;
use EDTF\Model\ExtDate;
use EDTF\Model\UnspecifiedDigit;
use EDTF\PackagePrivate\Humanizer\Internationalization\ArrayMessageBuilder;
use EDTF\PackagePrivate\Humanizer\Internationalization\Capitalizer;
use EDTF\PackagePrivate\Humanizer\InternationalizedHumanizer;
use EDTF\Tests\TestDoubles\MarkedMessageBuilder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( InternationalizedHumanizer::class )]
class InternationalizedHumanizerTest extends TestCase {

	#[DataProvider( 'yearProvider' )]
	public function testYearIsWordedByTheMessageOfItsKind( string $edtf, string $humanization ): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function yearProvider(): iterable {
		yield 'year from year 1 on' => [ '0042', '[date-year 42]' ];
		yield 'year 0, which is 1 BCE' => [ '0000', '[bc-year 1]' ];
		yield 'year before year 1' => [ '-0044', '[bc-year 45]' ];
		yield 'earliest year, one more BCE than an int holds' => [ 'Y-9223372036854775807', '[bc-year 9223372036854775808]' ];
		yield 'year with every digit unspecified' => [ 'XXXX', '[unknown-year]' ];
		yield 'decade' => [ '197X', '[year-in-decade 1970]' ];
		yield 'century' => [ '19XX', '[year-in-century 1900]' ];
		yield 'millennium' => [ '1XXX', '[year-in-millennium 1000]' ];
		yield 'decade of years 10 to 99, with its era' => [ '004X', '[year-in-decade-ce 40]' ];
		yield 'qualified century, which keeps its qualifier' => [ '19XX~', '[circa [year-with-unspecified-last-digits 1900]]' ];
		yield 'years reaching before year 1' => [ '-19XX', '[year-range [bc-year 2000] [bc-year 1901]]' ];
		yield 'years of both eras, with the era of the later ones' => [ '00XX', '[year-range [bc-year 1] [year-ce 99]]' ];
		yield 'significant digits' => [
			'1950S2',
			'[year-with-significant-digits [date-year 1900] [date-year 1999] [date-year 1950]]'
		];
		yield 'significant digits reaching before year 1' => [
			'0050S2',
			'[year-with-significant-digits [bc-year 1] [year-ce 99] [year-ce 50]]'
		];
	}

	public function testYearWithMoreUnspecifiedLastDigitsThanAMillenniumIsWordedWithoutAPeriod(): void {
		$this->assertSame(
			'[year-with-unspecified-last-digits 10000]',
			$this->humanizeValue( new ExtDate( 10000, null, null, null, new UnspecifiedDigit( '1XXXX' ) ) )
		);
	}

	#[DataProvider( 'yearInIntervalProvider' )]
	public function testBothSidesOfAnIntervalTakeTheEraDecidedForTheWholeInterval(
		string $edtf,
		string $humanization
	): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function yearInIntervalProvider(): iterable {
		yield 'years from year 1 on' => [ '0014/1985', '[interval [date-year-start 14] [date-year-end 1985]]' ];
		yield 'decade among years from year 1 on' => [
			'197X/1985',
			'[interval [year-with-unspecified-last-digits-start 1970] [date-year-end 1985]]'
		];
		yield 'from a year before year 1' => [ '-0044/0014', '[interval [bc-year-start 45] [year-ce-end 14]]' ];
		yield 'from a decade of years 10 to 99' => [
			'004X/0060',
			'[interval [year-with-unspecified-last-digits-ce-start 40] [year-ce-end 60]]'
		];
		yield 'to a date' => [
			'-0044/0014-03',
			'[interval [bc-year-start 45] [date-month-end [year-ce-in-date 14] [march-end]]]'
		];
	}

	#[DataProvider( 'dateInRangeProvider' )]
	public function testDateAtTheStartOrEndOfARangeTakesTheVariantOfItsMessageForThatPosition(
		string $edtf,
		string $humanization
	): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function dateInRangeProvider(): iterable {
		yield 'years' => [ '1985/1990', '[interval [date-year-start 1985] [date-year-end 1990]]' ];
		yield 'years before year 1' => [ '-0100/-0044', '[interval [bc-year-start 101] [bc-year-end 45]]' ];
		yield 'years with unspecified last digits' => [
			'1985/19XX',
			'[interval [date-year-start 1985] [year-with-unspecified-last-digits-end 1900]]'
		];
		yield 'unknown year' => [ 'XXXX/1985', '[interval [unknown-year-start] [date-year-end 1985]]' ];
		yield 'months, with their names in the form for the position' => [
			'1985-04/1986-05',
			'[interval [date-month-start [date-year-in-date 1985] [april-start]] [date-month-end [date-year-in-date 1986] [may-end]]]'
		];
		yield 'months a date can be in' => [
			'1985/1986-1X',
			'[interval [date-year-start 1985] [date-month-end [date-year-in-date 1986] [month-range [october-end] [december-end]]]]'
		];
		yield 'days, with their months in the in-date form' => [
			'1985-04-12/1986-05-13',
			'[interval [date-day-start [date-year-in-date 1985] [april-in-date] [day-number 12]] [date-day-end [date-year-in-date 1986] [may-in-date] [day-number 13]]]'
		];
		yield 'seasons, with their names in the form for the position' => [
			'2021-21/2022-22',
			'[interval [date-season-start [spring-start] [date-year-in-date 2021]] [date-season-end [summer-end] [date-year-in-date 2022]]]'
		];
		yield 'seasons of a hemisphere, which keep the season in its position' => [
			'2021-25/2022-30',
			'[interval [northern-hemisphere [date-season-start [spring-start] [date-year-in-date 2021]]] [southern-hemisphere [date-season-end [summer-end] [date-year-in-date 2022]]]]'
		];
	}

	#[DataProvider( 'dateWithoutVariantsInRangeProvider' )]
	public function testDateAtTheStartOrEndOfARangeWhoseMessageHasNoVariantsIsWrappedInTheMessageOfThePosition(
		string $edtf,
		string $humanization
	): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function dateWithoutVariantsInRangeProvider(): iterable {
		yield 'years reaching before year 1' => [
			'-19XX/1985',
			'[interval [start [year-range [bc-year 2000] [bc-year 1901]]] [year-ce-end 1985]]'
		];
		yield 'month of an unknown year' => [
			'1985/XXXX-12',
			'[interval [date-year-start 1985] [end [of-unknown-year [december]]]]'
		];
		yield 'season of an unknown year' => [
			'XXXX-21/1985',
			'[interval [start [of-unknown-year [spring]]] [date-year-end 1985]]'
		];
		yield 'season of a hemisphere of an unknown year' => [
			'XXXX-25/1985',
			'[interval [northern-hemisphere [start [of-unknown-year [spring]]]] [date-year-end 1985]]'
		];
		yield 'day of a month of an unknown year' => [
			'1985/XXXX-12-25',
			'[interval [date-year-start 1985] [end [of-unknown-year [date-day-no-year [december-in-date] [day-number 25]]]]]'
		];
		yield 'day of an unknown month' => [
			'1985/2004-XX-25',
			'[interval [date-year-start 1985] [end [date-day-of-unknown-month [date-year-in-date 2004] [day-number 25]]]]'
		];
		yield 'day of several months' => [
			'1985-1X-15/1986',
			'[interval [start [date-day-in-several-months [date-year-in-date 1985] [month-range [october-in-date] [december-in-date]] [day-number 15]]] [date-year-end 1986]]'
		];
		yield 'day whose possible days differ between its possible months' => [
			'1985-X1-3X/1986',
			'[interval [start [date-day-in-two-month-groups [date-year-in-date 1985] [january-in-date] [day-range [day-number 30] [day-number 31]] [november-in-date] [day-number 30]]] [date-year-end 1986]]'
		];
	}

	#[DataProvider( 'variantMissingInLanguageProvider' )]
	public function testLanguageThatLacksTheVariantOfADateForItsPositionWrapsTheDateInTheMessageOfThePosition(
		string $edtf,
		string $missingKey,
		string $humanization
	): void {
		$this->assertSame( $humanization, $this->humanize( $edtf, $missingKey ) );
	}

	/**
	 * @return iterable<string, array{string, string, string}>
	 */
	public static function variantMissingInLanguageProvider(): iterable {
		yield 'year at the start' => [
			'1985/1990',
			'edtf-date-year-start',
			'[interval [start [date-year 1985]] [date-year-end 1990]]'
		];
		yield 'year at the end' => [
			'1985/1990',
			'edtf-date-year-end',
			'[interval [date-year-start 1985] [end [date-year 1990]]]'
		];
		yield 'month, with its name in the base form' => [
			'1985/1986-05',
			'edtf-date-month-end',
			'[interval [date-year-start 1985] [end [date-month [date-year-in-date 1986] [may]]]]'
		];
		yield 'season, with its name in the base form' => [
			'2021-21/2022',
			'edtf-date-season-start',
			'[interval [start [date-season [spring] [date-year-in-date 2021]]] [date-year-end 2022]]'
		];
		yield 'approximate date' => [
			'1985~/1990',
			'edtf-circa-start',
			'[interval [start [circa [date-year 1985]]] [date-year-end 1990]]'
		];
		yield 'date with a qualified part' => [
			'2004?-06-11/2005',
			'edtf-qualified-date-start',
			'[interval [start [qualified-date [date-day [date-year-in-date 2004] [june-in-date] [day-number 11]] [year-uncertain]]] [date-year-end 2005]]'
		];
	}

	public function testLanguageThatLacksTheFormOfANameForAPositionTakesTheNameWithoutIt(): void {
		$this->assertSame(
			'[interval [date-season-start [spring] [date-year-in-date 2021]] [date-year-end 2022]]',
			$this->humanize( '2021-21/2022', 'edtf-spring-start' )
		);
	}

	#[DataProvider( 'yearInDateProvider' )]
	public function testYearInADateTakesItsInDateForm( string $edtf, string $humanization ): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function yearInDateProvider(): iterable {
		yield 'year from year 1 on' => [ '0014-03-05', '[date-day [date-year-in-date 14] [march-in-date] [day-number 5]]' ];
		yield 'year before year 1' => [ '-0044-03', '[date-month [bc-year-in-date 45] [march]]' ];
		yield 'year from 1 to 31 of a month, with its era' => [ '0014-03', '[date-month [year-ce-in-date 14] [march]]' ];
		yield 'years with unspecified last digits' => [
			'198X-05',
			'[date-month [year-with-unspecified-last-digits-in-date 1980] [may]]'
		];
		yield 'decade of years 10 to 99' => [
			'004X-21',
			'[date-season [spring] [year-with-unspecified-last-digits-ce-in-date 40]]'
		];
		yield 'years reaching before year 1' => [
			'-09XX-21',
			'[date-season [spring] [year-range [bc-year-in-date 1000] [bc-year-in-date 901]]]'
		];
	}

	#[DataProvider( 'formMissingInLanguageProvider' )]
	public function testLanguageThatLacksTheInDateFormOfAMessageTakesTheMessageWithoutIt(
		string $edtf,
		string $missingKey,
		string $humanization
	): void {
		$this->assertSame( $humanization, $this->humanize( $edtf, $missingKey ) );
	}

	/**
	 * @return iterable<string, array{string, string, string}>
	 */
	public static function formMissingInLanguageProvider(): iterable {
		yield 'year from year 1 on' => [
			'0014-03-05',
			'edtf-date-year-in-date',
			'[date-day [date-year 14] [march-in-date] [day-number 5]]'
		];
		yield 'year before year 1' => [ '-0044-03', 'edtf-bc-year-in-date', '[date-month [bc-year 45] [march]]' ];
		yield 'years with unspecified last digits' => [
			'198X-05',
			'edtf-year-with-unspecified-last-digits-in-date',
			'[date-month [year-with-unspecified-last-digits 1980] [may]]'
		];
		yield 'month' => [
			'1985-04-12',
			'edtf-april-in-date',
			'[date-day [date-year-in-date 1985] [april] [day-number 12]]'
		];
	}

	#[DataProvider( 'dateProvider' )]
	public function testDateIsWordedFromItsParts( string $edtf, string $humanization ): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function dateProvider(): iterable {
		yield 'month' => [ '1985-04', '[date-month [date-year-in-date 1985] [april]]' ];
		yield 'day, with the month in its in-date form' => [
			'1985-04-12',
			'[date-day [date-year-in-date 1985] [april-in-date] [day-number 12]]'
		];
		yield 'season' => [ '1985-21', '[date-season [spring] [date-year-in-date 1985]]' ];
		yield 'quarter' => [ '1985-33', '[date-season [quarter-1] [date-year-in-date 1985]]' ];
		yield 'quadrimester' => [ '1985-38', '[date-season [quadrimester-2] [date-year-in-date 1985]]' ];
		yield 'semester' => [ '1985-41', '[date-season [semester-2] [date-year-in-date 1985]]' ];
		yield 'season of the Northern Hemisphere' => [
			'1985-25',
			'[northern-hemisphere [date-season [spring] [date-year-in-date 1985]]]'
		];
		yield 'season of the Southern Hemisphere' => [
			'1985-31',
			'[southern-hemisphere [date-season [autumn] [date-year-in-date 1985]]]'
		];
	}

	#[DataProvider( 'dateOfUnknownYearProvider' )]
	public function testDateOfAnUnknownYearSaysSo( string $edtf, string $humanization ): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function dateOfUnknownYearProvider(): iterable {
		yield 'month' => [ 'XXXX-12', '[of-unknown-year [december]]' ];
		yield 'day' => [ 'XXXX-12-25', '[of-unknown-year [date-day-no-year [december-in-date] [day-number 25]]]' ];
		yield 'season' => [ 'XXXX-21', '[of-unknown-year [spring]]' ];
		yield 'season of a hemisphere' => [ 'XXXX-25', '[northern-hemisphere [of-unknown-year [spring]]]' ];
		yield 'day of an unknown month' => [ 'XXXX-XX-25', '[date-day-of-unknown-month-and-year [day-number 25]]' ];
		yield 'day whose possible days differ between its possible months' => [
			'XXXX-X1-3X',
			'[of-unknown-year [date-day-in-two-month-groups-no-year [january-in-date] [day-range [day-number 30] [day-number 31]] [november-in-date] [day-number 30]]]'
		];
	}

	public function testDateWithoutAYearReadsAsADateOfAnUnknownYear(): void {
		$this->assertSame( '[of-unknown-year [august]]', $this->humanizeValue( new ExtDate( null, 8 ) ) );
	}

	#[DataProvider( 'dayOfUnknownMonthProvider' )]
	public function testDayOfAnUnknownMonthSaysSo( string $edtf, string $humanization ): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function dayOfUnknownMonthProvider(): iterable {
		yield 'day' => [ '2004-XX-25', '[date-day-of-unknown-month [date-year-in-date 2004] [day-number 25]]' ];
		yield 'days' => [ '1985-XX-1X', '[date-day-of-unknown-month [date-year-in-date 1985] [day-range [day-number 10] [day-number 19]]]' ];
	}

	#[DataProvider( 'possibleDaysAndMonthsProvider' )]
	public function testDaysAndMonthsADateCanBeInAreARangeWhenTheyFollowEachOtherAndAListOtherwise(
		string $edtf,
		string $humanization
	): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function possibleDaysAndMonthsProvider(): iterable {
		yield 'days that follow each other' => [
			'1985-04-1X',
			'[date-day [date-year-in-date 1985] [april-in-date] [day-range [day-number 10] [day-number 19]]]'
		];
		yield 'only day a range allows' => [ '1985-04-3X', '[date-day [date-year-in-date 1985] [april-in-date] [day-number 30]]' ];
		yield 'three days' => [
			'1985-04-X5',
			'[date-day [date-year-in-date 1985] [april-in-date] [list-or [list [day-number 5] [day-number 15]] [day-number 25]]]'
		];
		yield 'months that follow each other' => [
			'1985-1X',
			'[date-month [date-year-in-date 1985] [month-range [october] [december]]]'
		];
		yield 'two months' => [ '1985-X1', '[date-month [date-year-in-date 1985] [list-or [january] [november]]]' ];
		yield 'only month that has the day' => [
			'2000-X2-30',
			'[date-day [date-year-in-date 2000] [december-in-date] [day-number 30]]'
		];
	}

	#[DataProvider( 'dayOfSeveralMonthsProvider' )]
	public function testDaysOfSeveralMonthsAreNamedBeforeTheMonths( string $edtf, string $humanization ): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function dayOfSeveralMonthsProvider(): iterable {
		yield 'months that follow each other' => [
			'1985-1X-15',
			'[date-day-in-several-months [date-year-in-date 1985] [month-range [october-in-date] [december-in-date]] [day-number 15]]'
		];
		yield 'five months' => [
			'2000-0X-31',
			'[date-day-in-several-months [date-year-in-date 2000] [list-or [list [list [list [january-in-date] [march-in-date]] [may-in-date]] [july-in-date]] [august-in-date]] [day-number 31]]'
		];
		yield 'several days' => [
			'2000-X2-X9',
			'[date-day-in-several-months [date-year-in-date 2000] [list-or [february-in-date] [december-in-date]] [list-or [list [day-number 9] [day-number 19]] [day-number 29]]]'
		];
		yield 'days that follow each other' => [
			'1985-1X-1X',
			'[date-day-in-several-months [date-year-in-date 1985] [month-range [october-in-date] [december-in-date]] [day-range [day-number 10] [day-number 19]]]'
		];
		yield 'unknown year' => [
			'XXXX-1X-15',
			'[of-unknown-year [date-day-in-several-months-no-year [month-range [october-in-date] [december-in-date]] [day-number 15]]]'
		];
	}

	public function testDayWhosePossibleDaysDifferBetweenItsPossibleMonthsNamesTheDaysOfEachGroupOfMonths(): void {
		$this->assertSame(
			'[date-day-in-two-month-groups [date-year-in-date 1985] [january-in-date] [day-range [day-number 30] [day-number 31]] [november-in-date] [day-number 30]]',
			$this->humanize( '1985-X1-3X' )
		);
	}

	#[DataProvider( 'setProvider' )]
	public function testSetReadsAsItsMembersJoinedAsAList( string $edtf, string $humanization ): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function setProvider(): iterable {
		yield 'more than three dates, one of which applies' => [
			'[1985,1987,1989,1991]',
			'[list-or [list [list [date-year 1985] [date-year 1987]] [date-year 1989]] [date-year 1991]]'
		];
		yield 'dates that all apply' => [ '{1985,1987}', '[list-and [date-year 1985] [date-year 1987]]' ];
		yield 'members of different precision' => [
			'[1985-04,1986]',
			'[list-or [date-month [date-year-in-date 1985] [april]] [date-year 1986]]'
		];
		yield 'year with unspecified last digits, in its short form' => [
			'[197X,1985]',
			'[list-or [year-with-unspecified-last-digits 1970] [date-year 1985]]'
		];
		yield 'range of which one year applies' => [
			'[1667,1670..1672]',
			'[list-or [date-year 1667] [set-one-year [date-year-start 1670] [date-year-end 1672]]]'
		];
		yield 'range whose years all apply' => [
			'{1985..1987,1990}',
			'[list-and [set-all-years [date-year-start 1985] [date-year-end 1987]] [date-year 1990]]'
		];
	}

	#[DataProvider( 'setThatCrossesErasProvider' )]
	public function testMembersOfASetThatCrossesErasTakeTheEraDecidedForTheWholeSet(
		string $edtf,
		string $humanization
	): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function setThatCrossesErasProvider(): iterable {
		yield 'dates' => [ '[-0044,0014]', '[list-or [bc-year 45] [year-ce 14]]' ];
		yield 'range and open end' => [
			'[-0044..0014,0020..]',
			'[list-or-with-open-member [set-one-year [bc-year-start 45] [year-ce-end 14]] [year-or-later [year-ce 20]]]'
		];
	}

	#[DataProvider( 'setWithAnOpenMemberProvider' )]
	public function testSetWithAnOpenMemberAddsItsLastMemberWithTheVariantThatSetsItApart(
		string $edtf,
		string $humanization
	): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function setWithAnOpenMemberProvider(): iterable {
		yield 'open start, one of which applies' => [
			'[..1985,1990]',
			'[list-or-with-open-member [year-or-earlier [date-year 1985]] [date-year 1990]]'
		];
		yield 'open start, all of which apply' => [
			'{..1985,1990,1995}',
			'[list-and-with-open-member [list [year-and-all-earlier [date-year 1985]] [date-year 1990]] [date-year 1995]]'
		];
		yield 'open end, one of which applies' => [
			'[1970,1985-04..]',
			'[list-or-with-open-member [date-year 1970] [month-or-later [date-month [date-year-in-date 1985] [april]]]]'
		];
	}

	public function testLanguageThatLacksTheVariantForASetWithAnOpenMemberTakesTheMessageWithoutIt(): void {
		$this->assertSame(
			'[list-or [year-or-earlier [date-year 1985]] [date-year 1990]]',
			$this->humanize( '[..1985,1990]', 'edtf-list-or-with-open-member' )
		);
	}

	#[DataProvider( 'setOfOneMemberProvider' )]
	public function testSetOfOneMemberReadsAsThatMember( string $edtf, string $humanization ): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function setOfOneMemberProvider(): iterable {
		yield 'year in a decade, as on its own rather than as the decade' => [ '[198X]', '[year-in-decade 1980]' ];
		yield 'open start' => [
			'{..1985-04-12}',
			'[day-and-all-earlier [date-day [date-year-in-date 1985] [april-in-date] [day-number 12]]]'
		];
	}

	public function testOnlyTheFirstLetterOfTheWholeHumanizationIsCapitalized(): void {
		$messages = [
			'edtf-interval' => '$1 $2',
			'edtf-start' => 'von $1',
			'edtf-end' => 'bis $1',
			'edtf-date-month' => '$2 $1',
			'edtf-date-year' => '$1',
			'edtf-april' => 'April',
			'edtf-may' => 'Mai',
			'edtf-maybe' => 'vielleicht $1',
		];

		$this->assertSame( 'Von April 1985 bis vielleicht Mai 1986', $this->humanizeWithMessages( $messages, '1985-04/1986-05?' ) );
	}

	/**
	 * @param array<string, string> $messages
	 */
	#[DataProvider( 'languageThatWordsRangesInItsOwnWayProvider' )]
	public function testLanguageWordsTheStartAndEndOfARangeInItsOwnWayWithOnlyItsMessages(
		array $messages,
		string $edtf,
		string $humanization
	): void {
		$this->assertSame( $humanization, $this->humanizeWithMessages( $messages, $edtf ) );
	}

	/**
	 * @return iterable<string, array{array<string, string>, string, string}>
	 */
	public static function languageThatWordsRangesInItsOwnWayProvider(): iterable {
		yield 'German-like: a preposition merged with its article in a variant' => [
			[
				'edtf-interval' => '$1 $2',
				'edtf-start' => 'von $1',
				'edtf-end' => 'bis $1',
				'edtf-date-day' => '$3 $2 $1',
				'edtf-date-day-start' => 'vom $3 $2 $1',
				'edtf-date-month' => '$2 $1',
				'edtf-date-year' => '$1',
				'edtf-day-number' => '$1.',
				'edtf-april' => 'April',
				'edtf-may' => 'Mai',
			],
			'1985-04-12/1986-05',
			'Vom 12. April 1985 bis Mai 1986',
		];
		yield 'French-like: season names that carry their preposition and article' => [
			[
				'edtf-interval' => '$1 $2',
				'edtf-start' => 'de $1',
				'edtf-end' => 'à $1',
				'edtf-date-season' => '$1 $2',
				'edtf-date-season-start' => '$1 $2',
				'edtf-date-season-end' => '$1 $2',
				'edtf-date-year' => '$1',
				'edtf-spring' => 'printemps',
				'edtf-spring-start' => 'du printemps',
				'edtf-summer' => 'été',
				'edtf-summer-end' => 'à l’été',
			],
			'2021-21/2022-22',
			'Du printemps 2021 à l’été 2022',
		];
	}

	#[DataProvider( 'dateTimeProvider' )]
	public function testDateWithATimeNamesTheDateAndThenTheTimeInItsTimeZone( string $edtf, string $humanization ): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function dateTimeProvider(): iterable {
		yield 'UTC' => [
			'1985-04-12T10:00:00Z',
			'[date-time [date-day [date-year-in-date 1985] [april-in-date] [day-number 12]] [time-utc 10:00:00]]'
		];
		yield 'local time' => [
			'1987-08-12T02:04:05',
			'[date-time [date-day [date-year-in-date 1987] [august-in-date] [day-number 12]] [time-local 02:04:05]]'
		];
		yield 'whole hours ahead of UTC' => [
			'1985-04-12T23:20:30+04',
			'[date-time [date-day [date-year-in-date 1985] [april-in-date] [day-number 12]] [time-offset 23:20:30 +4]]'
		];
		yield 'hours and minutes behind UTC' => [
			'1985-04-12T23:20:30-11:45',
			'[date-time [date-day [date-year-in-date 1985] [april-in-date] [day-number 12]] [time-offset 23:20:30 -11:45]]'
		];
		yield 'minutes ahead of UTC' => [
			'1985-04-12T23:20:30+00:05',
			'[date-time [date-day [date-year-in-date 1985] [april-in-date] [day-number 12]] [time-offset 23:20:30 +0:05]]'
		];
		yield 'minutes behind UTC' => [
			'1985-04-12T23:20:30-00:30',
			'[date-time [date-day [date-year-in-date 1985] [april-in-date] [day-number 12]] [time-offset 23:20:30 -0:30]]'
		];
	}

	#[DataProvider( 'qualifiedDateProvider' )]
	public function testQualifiedDateWrapsTheDateInTheMessageOfItsQualification( string $edtf, string $humanization ): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function qualifiedDateProvider(): iterable {
		yield 'approximate date' => [ '1987~', '[circa [date-year 1987]]' ];
		yield 'approximate day' => [
			'1654-12-~12',
			'[qualified-date [date-day [date-year-in-date 1654] [december-in-date] [day-number 12]] [day-approximate]]'
		];
		yield 'uncertain day' => [
			'1800-05-?29',
			'[qualified-date [date-day [date-year-in-date 1800] [may-in-date] [day-number 29]] [day-uncertain]]'
		];
		yield 'uncertain and approximate day' => [
			'1700-04-%29',
			'[qualified-date [date-day [date-year-in-date 1700] [april-in-date] [day-number 29]] [day-uncertain-approximate]]'
		];
		yield 'uncertain month' => [
			'1800-?05-29',
			'[qualified-date [date-day [date-year-in-date 1800] [may-in-date] [day-number 29]] [month-uncertain]]'
		];
		yield 'approximate year' => [
			'1800~-05',
			'[qualified-date [date-month [date-year-in-date 1800] [may]] [year-approximate]]'
		];
	}

	#[DataProvider( 'notesOnSeveralPartsProvider' )]
	public function testNotesOnSeveralPartsOfADateAreJoinedAsAList( string $edtf, string $humanization ): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function notesOnSeveralPartsProvider(): iterable {
		yield 'two parts' => [
			'2004-06~-11',
			'[qualified-date [date-day [date-year-in-date 2004] [june-in-date] [day-number 11]] [note-and [year-approximate] [month-approximate]]]'
		];
		yield 'three parts' => [
			'~1985-%12-?01',
			'[qualified-date [date-day [date-year-in-date 1985] [december-in-date] [day-number 1]] [note-and [list [year-approximate] [month-uncertain-approximate]] [day-uncertain]]]'
		];
	}

	#[DataProvider( 'qualifiedDateInRangeProvider' )]
	public function testQualifiedDateAtTheStartOrEndOfARangeTakesTheVariantOfItsQualifierWithTheDateInThePositionAndOnItsOwn(
		string $edtf,
		string $humanization
	): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function qualifiedDateInRangeProvider(): iterable {
		yield 'approximate and uncertain dates' => [
			'1985~/1990?',
			'[interval [circa-start [date-year-start 1985] [date-year 1985]] [maybe-end [date-year-end 1990] [date-year 1990]]]'
		];
		yield 'uncertain and approximate date' => [
			'1985/1990%',
			'[interval [date-year-start 1985] [maybe-circa-end [date-year-end 1990] [date-year 1990]]]'
		];
		yield 'date with a qualified part, with its notes between both dates' => [
			'1985/2004?-06-11',
			'[interval [date-year-start 1985] [qualified-date-end [date-day-end [date-year-in-date 2004] [june-in-date] [day-number 11]] [year-uncertain] [date-day [date-year-in-date 2004] [june-in-date] [day-number 11]]]]'
		];
	}

	#[DataProvider( 'intervalOfOneDateProvider' )]
	public function testIntervalWhoseSidesReadTheSameReadsAsThatDate( string $edtf, string $humanization ): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function intervalOfOneDateProvider(): iterable {
		yield 'year' => [ '1985/1985', '[date-year 1985]' ];
		yield 'approximate year' => [ '1985~/1985~', '[circa [date-year 1985]]' ];
	}

	#[DataProvider( 'intervalWithinYearsProvider' )]
	public function testIntervalFromYearsWithUnspecifiedLastDigitsToTheSameYearsReadsAsTheirSpan(
		string $edtf,
		string $humanization
	): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function intervalWithinYearsProvider(): iterable {
		yield 'decade' => [ '197X/197X', '[year-with-unspecified-last-digits 1970]' ];
		yield 'century' => [ '19XX/19XX', '[year-with-unspecified-last-digits 1900]' ];
		yield 'decade of years 10 to 99, with its era' => [ '004X/004X', '[year-with-unspecified-last-digits-ce 40]' ];
		yield 'years reaching before year 1' => [ '-19XX/-19XX', '[year-range [bc-year 2000] [bc-year 1901]]' ];
		yield 'approximate decade' => [ '197X~/197X~', '[circa [year-with-unspecified-last-digits 1970]]' ];
	}

	#[DataProvider( 'intervalOfDatesThatCanDifferProvider' )]
	public function testIntervalWhoseSidesCanBeDifferentDatesReadsBothSides( string $edtf, string $humanization ): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function intervalOfDatesThatCanDifferProvider(): iterable {
		yield 'year, of which only the start is approximate' => [
			'1985~/1985',
			'[interval [circa-start [date-year-start 1985] [date-year 1985]] [date-year-end 1985]]'
		];
		yield 'month to the year it is in' => [
			'2004-06/2004',
			'[interval [date-month-start [date-year-in-date 2004] [june-start]] [date-year-end 2004]]'
		];
		yield 'month of a decade, each side one of several months' => [
			'197X-05/197X-05',
			'[interval [date-month-start [year-with-unspecified-last-digits-in-date 1970] [may-start]] [date-month-end [year-with-unspecified-last-digits-in-date 1970] [may-end]]]'
		];
		yield 'unknown year, each side one of every year' => [ 'XXXX/XXXX', '[interval [unknown-year-start] [unknown-year-end]]' ];
		yield 'different spans that read the same' => [
			'1XXX/10XX',
			'[interval [year-with-unspecified-last-digits-start 1000] [year-with-unspecified-last-digits-end 1000]]'
		];
		yield 'different years that read the same' => [ '1905/19X5', '[interval [date-year-start 1905] [date-year-end 1905]]' ];
	}

	#[DataProvider( 'intervalWithoutASideProvider' )]
	public function testIntervalWithAnOpenOrUnknownSideIsNamedByItsKnownSide( string $edtf, string $humanization ): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function intervalWithoutASideProvider(): iterable {
		yield 'open end' => [ '1987/..', '[interval-open-end [date-year 1987]]' ];
		yield 'open start' => [ '../2020', '[interval-open-start [date-year 2020]]' ];
		yield 'unknown end, with the start in its position' => [ '1987/', '[interval-to-unknown [date-year-start 1987]]' ];
		yield 'unknown start, with the end in its position' => [ '/2001', '[interval-from-unknown [date-year-end 2001]]' ];
	}

	private function humanize( string $edtf, string ...$missingKeys ): string {
		return $this->humanizeValue( EdtfFactory::newParser()->parse( $edtf )->getEdtfValue(), ...$missingKeys );
	}

	private function humanizeValue( EdtfValue $value, string ...$missingKeys ): string {
		return ( new InternationalizedHumanizer(
			new MarkedMessageBuilder( array_values( $missingKeys ) ),
			new Capitalizer( 'en' )
		) )->humanize( $value );
	}

	/**
	 * @param array<string, string> $messages
	 */
	private function humanizeWithMessages( array $messages, string $edtf ): string {
		return ( new InternationalizedHumanizer( new ArrayMessageBuilder( $messages ), new Capitalizer( 'xx' ) ) )
			->humanize( EdtfFactory::newParser()->parse( $edtf )->getEdtfValue() );
	}

}
