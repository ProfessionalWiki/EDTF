<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate\Humanizer;

use EDTF\EdtfFactory;
use EDTF\EdtfValue;
use EDTF\Model\ExtDate;
use EDTF\Model\ExtDateTime;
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
		yield 'years from year 1 on' => [ '0014/1985', '[interval-normal [date-year 14] [date-year 1985]]' ];
		yield 'decade among years from year 1 on' => [
			'197X/1985',
			'[interval-normal [year-with-unspecified-last-digits 1970] [date-year 1985]]'
		];
		yield 'from a year before year 1' => [ '-0044/0014', '[interval-normal [bc-year 45] [year-ce 14]]' ];
		yield 'from a decade of years 10 to 99' => [
			'004X/0060',
			'[interval-normal [year-with-unspecified-last-digits-ce 40] [year-ce 60]]'
		];
		yield 'to a date' => [
			'-0044/0014-03',
			'[interval-normal [bc-year 45] [date-month [year-ce-in-date 14] [march]]]'
		];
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

	public function testSetIsNotHumanized(): void {
		$this->assertSame( '', $this->humanize( '{1985,1990}' ) );
	}

	public function testOnlyTheFirstLetterOfTheWholeHumanizationIsCapitalized(): void {
		$humanizer = new InternationalizedHumanizer(
			new ArrayMessageBuilder( [
				'edtf-interval-normal' => 'von $1 bis $2',
				'edtf-date-month' => '$2 $1',
				'edtf-date-year' => '$1',
				'edtf-april' => 'April',
				'edtf-may' => 'Mai',
				'edtf-maybe' => 'vielleicht $1',
			] ),
			new Capitalizer( 'de' )
		);

		$this->assertSame(
			'Von April 1985 bis vielleicht Mai 1986',
			$humanizer->humanize( EdtfFactory::newParser()->parse( '1985-04/1986-05?' )->getEdtfValue() )
		);
	}

	public function testDateWithATimeInTheLocalTimeZoneSaysSo(): void {
		$this->assertSame(
			'12:24:45 ([local-time]) [date-day [date-year-in-date 1987] [august-in-date] [day-number 12]]',
			$this->humanizeValue( new ExtDateTime( new ExtDate( 1987, 8, 12 ), 12, 24, 45 ) )
		);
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
			'[qualified-date [date-day [date-year-in-date 1654] [december-in-date] [day-number 12]] [parts-approximate [day]]]'
		];
		yield 'uncertain day' => [
			'1800-05-?29',
			'[qualified-date [date-day [date-year-in-date 1800] [may-in-date] [day-number 29]] [parts-uncertain [day]]]'
		];
		yield 'uncertain and approximate day' => [
			'1700-04-%29',
			'[qualified-date [date-day [date-year-in-date 1700] [april-in-date] [day-number 29]] [parts-uncertain-and-approximate [day]]]'
		];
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
		yield 'unknown end' => [ '1987/', '[interval-unknown-end [date-year 1987]]' ];
		yield 'unknown start' => [ '/2001', '[interval-unknown-start [date-year 2001]]' ];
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

}
