<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate\Humanizer;

use EDTF\EdtfFactory;
use EDTF\EdtfValue;
use EDTF\Humanizer;
use EDTF\Model\ExtDate;
use EDTF\Model\ExtDateTime;
use EDTF\Model\Qualification;
use EDTF\Model\UnspecifiedDigit;
use EDTF\PackagePrivate\Humanizer\HumanizerFactory;
use EDTF\PackagePrivate\Humanizer\Internationalization\Capitalizer;
use EDTF\PackagePrivate\Humanizer\InternationalizedHumanizer;
use EDTF\PackagePrivate\Humanizer\Strategy\EnglishStrategy;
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
			'-0044/0014-03-05',
			'[interval-normal [bc-year 45] [full-date [year-ce-in-date 14] [march] 5th]]'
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
		yield 'year from year 1 on' => [ '0014-03-05', '[full-date [date-year-in-date 14] [march] 5th]' ];
		yield 'year before year 1' => [ '-0044-03-05', '[full-date [bc-year-in-date 45] [march] 5th]' ];
		yield 'year from 1 to 31 of a month, with its era' => [ '0014-03', '[march] [year-ce-in-date 14]' ];
		yield 'years with unspecified last digits' => [
			'198X-05',
			'[may] [year-with-unspecified-last-digits-in-date 1980]'
		];
		yield 'decade of years 10 to 99' => [
			'004X-21',
			'[season-and-year [spring] [year-with-unspecified-last-digits-ce-in-date 40]]'
		];
		yield 'years reaching before year 1' => [
			'-09XX-21',
			'[season-and-year [spring] [year-range [bc-year-in-date 1000] [bc-year-in-date 901]]]'
		];
	}

	#[DataProvider( 'yearInDateWithoutInDateFormProvider' )]
	public function testYearInADateOfALanguageThatLacksTheInDateFormTakesTheMessageWithoutIt(
		string $edtf,
		string $missingKey,
		string $humanization
	): void {
		$this->assertSame( $humanization, $this->humanize( $edtf, $missingKey ) );
	}

	/**
	 * @return iterable<string, array{string, string, string}>
	 */
	public static function yearInDateWithoutInDateFormProvider(): iterable {
		yield 'year from year 1 on' => [ '0014-03-05', 'edtf-date-year-in-date', '[full-date [date-year 14] [march] 5th]' ];
		yield 'year before year 1' => [ '-0044-03-05', 'edtf-bc-year-in-date', '[full-date [bc-year 45] [march] 5th]' ];
	}

	#[DataProvider( 'seasonProvider' )]
	public function testSeasonIsWordedByItsName( string $edtf, string $humanization ): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<array{string, string}>
	 */
	public static function seasonProvider(): iterable {
		yield [ '2001-21', '[season-and-year [spring] [date-year-in-date 2001]]' ];
		yield [ '2001-24', '[season-and-year [winter] [date-year-in-date 2001]]' ];
		yield [ '2001-33', '[season-and-year [quarter-1] [date-year-in-date 2001]]' ];
		yield [ '2001-38', '[season-and-year [quadrimester-2] [date-year-in-date 2001]]' ];
		yield [ '2001-41', '[season-and-year [semester-2] [date-year-in-date 2001]]' ];
		yield [ '2001-31', '[season-and-year [autumn-south] [date-year-in-date 2001]]' ];
		yield [ 'XXXX-21', '[season-of-unknown-year [spring]]' ];
	}

	public function testDayRangeOfKnownMonthGetsTheFirstAndLastDayAsSeparateArguments(): void {
		$this->assertSame(
			'[full-date-with-day-range [date-year-in-date 1985] [april] 1st 9th]',
			$this->humanize( '1985-04-0X' )
		);
	}

	public function testDayRangeOfUnknownMonthGetsTheFirstAndLastDayAsSeparateArguments(): void {
		$this->assertSame( '[day-range-and-year 10th 19th [date-year-in-date 1985]]', $this->humanize( '1985-XX-1X' ) );
	}

	public function testDaysWithUnspecifiedFirstDigitOfUnknownMonthAreWordedByTheirOwnMessage(): void {
		$this->assertSame(
			'[one-of-days-and-year [one-of-days 1st, 11th, 21st 31st] [date-year-in-date 1985]]',
			$this->humanize( '1985-XX-X1' )
		);
	}

	public function testDaysOfTwoGroupsOfMonthsGetEachGroupAsSeparateArguments(): void {
		$this->assertSame(
			'[day-of-two-month-groups-and-year [day-range 30th 31st] [january] 30th [november] [date-year-in-date 1985]]',
			$this->humanize( '1985-X1-3X' )
		);
	}

	public function testSetIsNotHumanized(): void {
		$this->assertSame( '', $this->humanize( '{1985,1990}' ) );
	}

	public function testIntervalKeepsTheCaseOfEachLetterAfterTheFirst(): void {
		$humanizer = $this->newHumanizerWithMessages( [
			'edtf-interval-normal' => 'von $1 bis $2',
			'edtf-date-year' => '$1',
			'edtf-april' => 'April',
			'edtf-may' => 'Mai',
			'edtf-maybe' => 'vielleicht $1',
		] );

		$this->assertSame(
			'Von April 1985 bis vielleicht Mai 1986',
			$humanizer->humanize( EdtfFactory::newParser()->parse( '1985-04/1986-05?' )->getEdtfValue() )
		);
	}

	/**
	 * @param array<string, string> $messages
	 */
	private function newHumanizerWithMessages( array $messages ): Humanizer {
		return ( new HumanizerFactory( [ 'de' => $messages ] ) )->newHumanizer();
	}

	#[DataProvider( 'simpleDateProvider' )]
	public function testSimpleDates( string $humanization, ExtDate $date ): void {
		$this->assertSame( $humanization, $this->humanizeValue( $date ) );
	}

	/**
	 * @return iterable<array{string, ExtDate}>
	 */
	public static function simpleDateProvider(): iterable {
		yield [ '[full-date [date-year-in-date 2021] [january] 1st]', new ExtDate( 2021, 1, 1 ) ];
		yield [ '[full-date [date-year-in-date 2021] [december] 30th]', new ExtDate( 2021, 12, 30 ) ];
		yield [ '[january] [date-year-in-date 2021]', new ExtDate( 2021, 1 ) ];
		yield [ '[august]', new ExtDate( null, 8 ) ];
		yield [ '[august] 22nd', new ExtDate( null, 8, 22 ) ];
		yield [ '[day-and-year 3rd [date-year-in-date 2021]]', new ExtDate( 2021, null, 3 ) ];
	}

	public function testDateWithATimeInTheLocalTimeZoneSaysSo(): void {
		$this->assertSame(
			'12:24:45 ([local-time]) [full-date [date-year-in-date 1987] [august] 12th]',
			$this->humanizeValue( new ExtDateTime( new ExtDate( 1987, 8, 12 ), 12, 24, 45 ) )
		);
	}

	#[DataProvider( 'qualifiedDateProvider' )]
	public function testQualifiedDates( string $humanization, ExtDate $date ): void {
		$this->assertSame( $humanization, $this->humanizeValue( $date ) );
	}

	/**
	 * @return iterable<array{string, ExtDate}>
	 */
	public static function qualifiedDateProvider(): iterable {
		yield [
			'[circa [date-year 1987]]',
			new ExtDate( 1987, null, null, new Qualification( Qualification::APPROXIMATE, Qualification::UNDEFINED, Qualification::UNDEFINED ) )
		];
		yield [
			'[qualified-date [full-date [date-year-in-date 1654] [december] 12th] [parts-approximate [day]]]',
			new ExtDate( 1654, 12, 12, new Qualification( Qualification::UNDEFINED, Qualification::UNDEFINED, Qualification::APPROXIMATE ) )
		];
		yield [
			'[qualified-date [full-date [date-year-in-date 1800] [may] 29th] [parts-uncertain [day]]]',
			new ExtDate( 1800, 5, 29, new Qualification( Qualification::UNDEFINED, Qualification::UNDEFINED, Qualification::UNCERTAIN ) )
		];
		yield [
			'[qualified-date [full-date [date-year-in-date 1700] [april] 29th] [parts-uncertain-and-approximate [day]]]',
			new ExtDate( 1700, 4, 29, new Qualification( Qualification::UNDEFINED, Qualification::UNDEFINED, Qualification::UNCERTAIN_AND_APPROXIMATE ) )
		];
	}

	#[DataProvider( 'intervalProvider' )]
	public function testIntervals( string $edtf, string $humanization ): void {
		$this->assertSame( $humanization, $this->humanize( $edtf ) );
	}

	/**
	 * @return iterable<array{string, string}>
	 */
	public static function intervalProvider(): iterable {
		yield [ '1987/..', '[interval-open-end [date-year 1987]]' ];
		yield [ '../2020', '[interval-open-start [date-year 2020]]' ];
		yield [ '1987/', '[interval-unknown-end [date-year 1987]]' ];
		yield [ '/2001', '[interval-unknown-start [date-year 2001]]' ];
	}

	private function humanize( string $edtf, string ...$missingKeys ): string {
		return $this->humanizeValue( EdtfFactory::newParser()->parse( $edtf )->getEdtfValue(), ...$missingKeys );
	}

	private function humanizeValue( EdtfValue $value, string ...$missingKeys ): string {
		return ( new InternationalizedHumanizer(
			new MarkedMessageBuilder( array_values( $missingKeys ) ),
			new EnglishStrategy(),
			new Capitalizer( 'en' )
		) )->humanize( $value );
	}

}
