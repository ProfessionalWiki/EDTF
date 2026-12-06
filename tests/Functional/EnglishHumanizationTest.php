<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional;

use EDTF\EdtfFactory;
use EDTF\HumanizationResult;
use EDTF\Model\Interval;
use EDTF\Model\IntervalSide;
use EDTF\PackagePrivate\Humanizer\InternationalizedHumanizer;
use EDTF\PackagePrivate\Humanizer\PrivateStructuredHumanizer;
use EDTF\PackagePrivate\Parser\Parser;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( InternationalizedHumanizer::class )]
#[CoversClass( PrivateStructuredHumanizer::class )]
#[CoversClass( Parser::class )]
#[CoversClass( Interval::class )]
#[CoversClass( IntervalSide::class )]
class EnglishHumanizationTest extends TestCase {

	public static function humanizationProvider(): Generator {
		yield 'Full date' => [ '1975-07-01', 'July 1, 1975' ];
		yield 'Year and month' => [ '1975-07', 'July 1975' ];
		yield 'Year only' => [ '1975', '1975' ];

		yield 'Leading zeroes' => [ '0042', '42' ];
		yield 'Year 0 as 1 BCE' => [ '0000', '1 BCE' ];
		yield 'Negative year counted from year 0 as 1 BCE' => [ '-1985', '1986 BCE' ];
		yield 'Year before year 1 with leading zeroes' => [ '-0044', '45 BCE' ];
		yield 'Earliest year, one more BCE than an int holds' => [ 'Y-9223372036854775807', '9223372036854775808 BCE' ];
		yield 'Year from year 1 on in a date' => [ '0014-03-05', 'March 5, 14' ];
		yield 'Season of an unknown year in a hemisphere' => [ 'XXXX-25', 'Spring of an unknown year in the Northern Hemisphere' ];
		yield 'Year before year 1 in a date' => [ '-0044-03-05', 'March 5, 45 BCE' ];
		yield 'Month of year 1, with its era so that it does not read as a day' => [ '0001-01', 'January 1 CE' ];
		yield 'Month of year 14' => [ '0014-04', 'April 14 CE' ];
		yield 'Month of year 32' => [ '0032-04', 'April 32' ];
		yield 'Interval from a month of year 14' => [ '0014-04/0020', 'April 14 CE to 20 CE' ];

		yield 'Seasons: 22' => [ '1975-22', 'Summer 1975' ];
		yield 'Seasons: 25' => [ '1975-25', 'Spring 1975 in the Northern Hemisphere' ];
		yield 'Seasons: 32' => [ '1975-32', 'Winter 1975 in the Southern Hemisphere' ];
		yield 'Seasons: 41' => [ '1975-41', 'Second semester 1975' ];
		yield 'Season of unspecified year millennium' => [ '1XXX-21', 'Spring 1000s' ];
		yield 'Season of unknown year' => [ 'XXXX-21', 'Spring of an unknown year' ];
		yield 'Season of unspecified decade' => [ '197X-22', 'Summer 1970s' ];
		yield 'Season of unspecified century' => [ '19XX-22', 'Summer 1900s' ];
		yield 'Season of a year BCE' => [ '-0800-21', 'Spring 801 BCE' ];
		yield 'Season of unspecified century before Christ' => [ '-09XX-21', 'Spring 1000 BCE – 901 BCE' ];

		yield 'Month only' => [ 'XXXX-12-XX', 'December of an unknown year' ];
		yield 'Day only' => [ 'XXXX-XX-12', 'Day 12 of an unknown month and year' ];
		yield 'Month and day' => [ 'XXXX-12-11', 'December 11 of an unknown year' ];
		yield 'Year and day' => [ '2020-XX-11', 'Day 11 of an unknown month in 2020' ];
		yield 'Month in the second ten' => [ '1985-1X', 'October–December 1985' ];
		yield 'Month in the first ten' => [ '1985-0X', 'January–September 1985' ];
		yield 'Day in the second ten' => [ '1985-04-1X', 'April 10–19, 1985' ];
		yield 'Day in the first ten' => [ '1985-04-0X', 'April 1–9, 1985' ];
		yield 'Day in the fourth ten of a 30-day month' => [ '1985-04-3X', 'April 30, 1985' ];
		yield 'Known day of a month in the second ten' => [ '1985-1X-15', 'Day 15 of October–December 1985' ];
		yield 'Known day of a month in the second ten of an unknown year' => [ 'XXXX-1X-15', 'Day 15 of October–December of an unknown year' ];
		yield 'Known day of a month in the second ten of a decade' => [ '197X-1X-15', 'Day 15 of October–December 1970s' ];
		yield 'Day in the second ten of a month in the second ten' => [ '1985-1X-1X', 'Day 10–19 of October–December 1985' ];
		yield 'Day in the first ten of a month in the second ten of an unknown year' => [ 'XXXX-1X-0X', 'Day 1–9 of October–December of an unknown year' ];
		yield 'Day in the third ten of a month in the second ten of a decade' => [ '197X-1X-2X', 'Day 20–29 of October–December 1970s' ];
		yield 'Day in the second ten of an unknown month' => [ '1985-XX-1X', 'Day 10–19 of an unknown month in 1985' ];
		yield 'Day in the fourth ten of a month in the first ten' => [ '1985-0X-3X', 'January, March, May, July or August 30–31, or April, June or September 30, 1985' ];
		yield 'Day in the third ten of February in a decade' => [ '197X-02-2X', 'February 20–29, 1970s' ];
		yield 'Day in the third ten of February in a century year that is not a leap year' => [ '1900-02-2X', 'February 20–28, 1900' ];
		yield 'Uncertain month in the second ten' => [ '1985-1X?', 'Maybe October–December 1985' ];
		yield 'Approximate year of a month in the first ten' => [ '1985~-0X', 'January–September 1985 (year is approximate)' ];
		yield 'Uncertain day in the first ten' => [ '1985-04-?0X', 'April 1–9, 1985 (day is uncertain)' ];
		yield 'Day in the first ten of an unknown month and year' => [ 'XXXX-XX-0X', 'Day 1–9 of an unknown month and year' ];
		yield 'Month in the first ten of an unknown year' => [ 'XXXX-0X', 'January–September of an unknown year' ];
		yield 'Month with an unspecified first digit' => [ '1985-X5', 'May 1985' ];
		yield 'Month with an unspecified first digit allowing two months' => [ '1985-X1', 'January or November 1985' ];
		yield 'Month with an unspecified first digit allowing only October' => [ '2000-X0', 'October 2000' ];
		yield 'Uncertain month with an unspecified first digit' => [ '1985-?X1', 'January or November 1985 (month is uncertain)' ];
		yield 'Known day of a month with an unspecified first digit' => [ '1985-X1-05', 'Day 5 of January or November 1985' ];
		yield 'Day that only one of the months an unspecified first digit allows has' => [ '2000-X2-30', 'December 30, 2000' ];
		yield 'Days in the fourth ten that only one of the months an unspecified first digit allows has' => [ '2000-X2-3X', 'December 30–31, 2000' ];
		yield 'Day with an unspecified first digit' => [ '1985-04-X5', 'April 5, 15 or 25, 1985' ];
		yield 'Day with an unspecified first digit that a 30-day month has three of' => [ '1985-04-X1', 'April 1, 11 or 21, 1985' ];
		yield 'Day and month with an unspecified first digit' => [ '1985-X1-X5', 'Day 5, 15 or 25 of January or November 1985' ];
		yield 'Day that only some of the months in the first ten have' => [ '2000-0X-31', 'Day 31 of January, March, May, July or August 2000' ];
		yield 'Days with an unspecified first digit, each month with the days it has' => [ '1985-X1-X1', 'January 1, 11, 21 or 31, or November 1, 11 or 21, 1985' ];
		yield 'Days with an unspecified first digit of an unknown year, each month with the days it has' => [ 'XXXX-X1-X1', 'January 1, 11, 21 or 31, or November 1, 11 or 21 of an unknown year' ];
		yield 'February without its 29 in a year that is not a leap year' => [ '1985-X2-X9', 'February 9 or 19, or December 9, 19 or 29, 1985' ];
		yield 'February with its 29 in a leap year' => [ '2000-X2-X9', 'Day 9, 19 or 29 of February or December 2000' ];
		yield 'Day with an unspecified first digit of an unknown month' => [ '1985-XX-X1', 'Day 1, 11, 21 or 31 of an unknown month in 1985' ];
		yield 'Day with an unspecified first digit of an unknown month and year' => [ 'XXXX-XX-X5', 'Day 5, 15 or 25 of an unknown month and year' ];
		yield 'Unspecified year decade' => [ '197X', 'Some year in the 1970s (decade)' ];
		yield 'Unspecified year century ' => [ '19XX', 'Some year in the 1900s (century)' ];
		yield 'Unspecified year millennium' => [ '1XXX', 'Some year in the 1000s (millennium)' ];
		yield 'Unspecified year century before Christ' => [ '-19XX', '2000 BCE – 1901 BCE' ];
		yield 'Approximate unspecified year century' => [ '19XX~', 'Circa 1900s' ];
		yield 'Unspecified century of a year before 1000' => [ '09XX', 'Some year in the 900s (century)' ];
		yield 'Month of an unspecified year decade' => [ '198X-05', 'May 1980s' ];
		yield 'Unspecified millennium of year 0' => [ '0XXX', '1 BCE – 999 CE' ];
		yield 'Unspecified decade of years 10 to 99' => [ '004X', 'Some year in the 40s CE (decade)' ];
		yield 'Interval from an unspecified century' => [ '19XX/2000', '1900s to 2000' ];
		yield 'Unspecified century of a year before 1000 before Christ' => [ '-09XX', '1000 BCE – 901 BCE' ];
		yield 'Fully unspecified year' => [ 'XXXX', 'An unknown year' ];

		yield 'Year with significant digits' => [ '1950S2', 'Some year between 1900 and 1999, estimated to be 1950' ];
		yield 'Year before the Common Era with significant digits' => [ '-1950S2', 'Some year between 2000 BCE and 1901 BCE, estimated to be 1951 BCE' ];
		yield 'Year below 1000 with significant digits' => [ '0950S2', 'Some year between 900 and 999, estimated to be 950' ];
		yield 'Year 0 with significant digits, estimated to be 1 BCE' => [ '0000S1', 'Some year between 1 BCE and 999 CE, estimated to be 1 BCE' ];

		yield 'Interval with year to year' => [ '2019/2021', '2019 to 2021' ];
		yield 'Interval year and month' => [ '2019-01/2021-02', 'January 2019 to February 2021' ];
		yield 'Interval different date formats' => [ '2019/2021-02-09', '2019 to February 9, 2021' ];
		yield 'Interval with seasons' => [ '2010-21/2012-26', 'Spring 2010 to summer 2012 in the Northern Hemisphere' ];
		yield 'Interval between qualified years' => [ '1985~/1990?', 'Circa 1985 to maybe 1990' ];
		yield 'Interval from an uncertain year to an approximate year' => [ '1985?/1990~', 'Maybe 1985 to circa 1990' ];
		yield 'Interval from an uncertain and approximate year' => [ '1985%/1990', 'Maybe circa 1985 to 1990' ];
		yield 'Interval from a year before year 1' => [ '-0044/0014', '45 BCE to 14 CE' ];
		yield 'Interval from a decade of years 10 to 99' => [ '004X/0060', '40s CE to 60 CE' ];
		yield 'Interval from a year read as year 0' => [ 'X000/2000', '1 BCE to 2000 CE' ];
		yield 'Interval between years before year 1' => [ '-0100/-0044', '101 BCE to 45 BCE' ];
		yield 'Interval to years with unspecified last digits' => [ '1985/19XX', '1985 to 1900s' ];
		yield 'Interval to a decade of years 10 to 99' => [ '0010/004X', '10 CE to 40s CE' ];
		yield 'Interval to an unknown year' => [ '1985/XXXX', '1985 to an unknown year' ];
		yield 'Interval to an uncertain and approximate year' => [ '1985/1990%', '1985 to maybe circa 1990' ];
		yield 'Interval to a date with a qualified part' => [ '1985/2004?-06-11', '1985 to June 11, 2004 (year is uncertain)' ];
		yield 'Interval to a day of an unknown month' => [ '1985/2004-XX-25', '1985 to day 25 of an unknown month in 2004' ];
		yield 'Interval to a season of an unknown year' => [ '1985/XXXX-21', '1985 to spring of an unknown year' ];
		yield 'Interval from a year to the same year' => [ '1985/1985', '1985' ];
		yield 'Interval within a decade' => [ '197X/197X', '1970s' ];
		yield 'Interval within a decade of years 10 to 99' => [ '004X/004X', '40s CE' ];
		yield 'Interval within an approximate decade' => [ '197X~/197X~', 'Circa 1970s' ];
		yield 'Interval from a day of an unknown month to the same' => [
			'1985-XX-12/1985-XX-12',
			'Day 12 of an unknown month in 1985 to day 12 of an unknown month in 1985'
		];
		yield 'Interval from a month to the year it is in' => [ '2004-06/2004', 'June 2004 to 2004' ];

		yield 'Interval with open end' => [ '2019/..', '2019 or later' ];
		yield 'Interval with open start' => [ '../2021', '2021 or earlier' ];
		yield 'Interval with unknown end' => [ '2019/', '2019 to an unknown date' ];
		yield 'Interval with unknown start' => [ '/2021', 'From an unknown date to 2021' ];

		yield 'Entire full date approximate' => [ '2019-04-01~', 'Circa April 1, 2019' ];
		yield 'Entire full date uncertain' => [ '2019-04-01?', 'Maybe April 1, 2019' ];
		yield 'Entire full date uncertain, verbose notation' => [ '?2019-?04-?01', 'Maybe April 1, 2019' ];
		yield 'Entire date uncertain, without day' => [ '2023-01?', 'Maybe January 2023' ];
		yield 'Entire date uncertain, only day and month' => [ '?2023-?01', 'Maybe January 2023' ];

		yield 'Only day uncertain' => [ '2023-01-?14', 'January 14, 2023 (day is uncertain)' ];
		yield 'Only month uncertain' => [ '2023-?01-14', 'January 14, 2023 (month is uncertain)' ];
		yield 'Only year uncertain' => [ '?2023-01-14', 'January 14, 2023 (year is uncertain)' ];
		yield 'Only year uncertain and approximate' => [ '%2004-06-11', 'June 11, 2004 (year is uncertain and approximate)' ];
		yield 'Only month approximate' => [ '2023-~01-14', 'January 14, 2023 (month is approximate)' ];
		yield 'Only month uncertain and approximate' => [ '2023-%01-14', 'January 14, 2023 (month is uncertain and approximate)' ];

		yield 'Year approximate' => [ '2019~', 'Circa 2019' ];
		yield 'Year uncertain' => [ '2019?', 'Maybe 2019' ];
		yield 'Year uncertain approximation' => [ '2019%', 'Maybe circa 2019' ];

		yield 'mixed approximation' => [ '1985-%12-?01', 'December 1, 1985 (month is uncertain and approximate and day is uncertain)' ];
		yield 'approximation all parts' => [ '%1985-%12-%01', 'Maybe circa December 1, 1985' ];
		yield 'approximation whole date' => [ '1985-12-01%', 'Maybe circa December 1, 1985' ];
		yield 'Year and month approximate by a qualifier after the month' => [ '2004-06~-11', 'June 11, 2004 (year is approximate and month is approximate)' ];
		yield 'Year uncertain and day approximate' => [ '?2004-06-~11', 'June 11, 2004 (year is uncertain and day is approximate)' ];
		yield 'mixed approximation all' => [ '~1985-%12-?01', 'December 1, 1985 (year is approximate, month is uncertain and approximate and day is uncertain)' ];

		yield 'Time with UTC' => [ '1985-04-12T23:20:30Z', 'April 12, 1985, 23:20:30 UTC' ];
		yield 'Time with local time' => [ '1985-04-12T23:20:30', 'April 12, 1985, 23:20:30 local time' ];
		yield 'Time with UTC-11:45' => [ '1985-04-12T23:20:30-11:45', 'April 12, 1985, 23:20:30 UTC-11:45' ];

		yield 'Set of more than three members' => [
			'[1667,1668,1670..1672,1680]',
			'1667, 1668, a year from 1670 to 1672 or 1680'
		];
		yield 'Set of members of different precision' => [
			'[1985-04,1986,1987-05-12]',
			'April 1985, 1986 or May 12, 1987'
		];
		yield 'Set with an open start among its members' => [ '[..1985,1990]', '1985 or an earlier year, or 1990' ];
		yield 'Set with an open end among members that all apply' => [
			'{1970,1985..}',
			'1970, and 1985 and all later years'
		];
	}

	#[DataProvider( 'humanizationProvider' )]
	public function testHumanization( string $edtf, string $humanized ): void {
		$this->assertSame(
			$humanized,
			EdtfFactory::newHumanizerForLanguage( 'en' )->humanize(
				EdtfFactory::newParser()->parse( $edtf )->getEdtfValue()
			)
		);
	}

	#[DataProvider( 'setHumanizationProvider' )]
	public function testSetHumanization( string $edtf, string $humanized ): void {
		$humanization = $this->humanize( $edtf );

		$this->assertSame(
			$humanized,
			$humanization->isOneMessage()
				? $humanization->getSimpleHumanization()
				: $humanization->getContextMessage() . ' ' . implode( '; ', $humanization->getStructuredHumanization() )
		);
	}

	public static function setHumanizationProvider(): Generator {
		yield 'One date' => [ '[1985]', '1985' ];
		yield 'One date that applies' => [ '{1985}', '1985' ];
		yield 'One year with an unspecified last digit' => [ '[197X]', 'Some year in the 1970s (decade)' ];
		yield 'Disjunction' => [ '[2020,2021]', '2020 or 2021' ];
		yield 'Disjunction of three dates' => [ '[1985,1987,1989]', '1985, 1987 or 1989' ];
		yield 'Disjunction of four dates' => [ '[1985,1987,1989,1991]', 'One of these: 1985; 1987; 1989; 1991' ];
		yield 'Disjunction of days' => [ '[1985-04-12,1985-04-14]', 'April 12, 1985 or April 14, 1985' ];
		yield 'Disjunction with an unspecified decade' => [ '[197X,1985]', '1970s or 1985' ];
		yield 'Conjunction of days with unspecified digits' => [
			'{1985-04-X5,1986-05-01}',
			'April 5, 15 or 25, 1985 and May 1, 1986'
		];
		yield 'Disjunction of a day and a year' => [ '[1985-04-12,1987]', 'One of these: April 12, 1985; 1987' ];
		yield 'Disjunction of a month and a year' => [ '[1985-04,1986]', 'One of these: April 1985; 1986' ];
		yield 'Disjunction of a day and years' => [ '[0404-11-22,0161,0618]', 'One of these: November 22, 404; 161; 618' ];
		yield 'Disjunction of a season and a month' => [ '[1985-21,1985-04]', 'One of these: Spring 1985; April 1985' ];
		yield 'Disjunction of a year before year 1 and one from year 1 on' => [ '[-0044,0014]', '45 BCE or 14 CE' ];
		yield 'Disjunction with a range' => [ '[1667,1668,1670..1672]', '1667, 1668 or a year from 1670 to 1672' ];
		yield 'Open start of an unspecified century' => [ '[..19XX]', '1900s or an earlier year' ];
		yield 'Conjunction' => [ '{2020,2021}', '2020 and 2021' ];
		yield 'Conjunction with a range' => [ '{1667,1668,1670..1672}', '1667, 1668 and all years from 1670 to 1672' ];
		yield 'Conjunction with an open start' => [ '{..1980,1985}', 'All of these: 1980 and all earlier years; 1985' ];

		yield 'Open start all years included' => [ '{..2020}', '2020 and all earlier years' ];
		yield 'Open end all years included' => [ '{2020..}', '2020 and all later years' ];
		yield 'Open start one year of a set' => [ '[..2020]', '2020 or an earlier year' ];
		yield 'Open end one year of a set' => [ '[2020..]', '2020 or a later year' ];
		yield 'Open start of an unknown year' => [ '[..XXXX]', 'An unknown year or an earlier year' ];
		yield 'Open start of an approximate year' => [ '[..1985~]', 'Circa 1985 or an earlier year' ];

		yield 'Open start all months included' => [ '{..1975-07}', 'July 1975 and all earlier months' ];
		yield 'Open end all months included' => [ '{1975-07..}', 'July 1975 and all later months' ];
		yield 'Open start one month of a set' => [ '[..1975-03]', 'March 1975 or an earlier month' ];
		yield 'Open end one month of a set' => [ '[1967-11..]', 'November 1967 or a later month' ];

		yield 'Open start all days included' => [ '{..1975-07-11}', 'July 11, 1975, and all earlier days' ];
		yield 'Open end all days included' => [ '{1975-07-11..}', 'July 11, 1975, and all later days' ];
		yield 'Open start one day of a set' => [ '[..1975-03-26]', 'March 26, 1975, or an earlier day' ];
		yield 'Open start month in the first ten of a set' => [ '[..1985-0X]', 'January–September 1985 or an earlier month' ];
		yield 'Open start day in the first ten of a set' => [ '[..1985-04-0X]', 'April 1–9, 1985, or an earlier day' ];
		yield 'Open end one day of a set' => [ '[1967-11-26..]', 'November 26, 1967, or a later day' ];

		yield 'Open start all seasons included' => [ '{..1987-21}', 'Spring 1987 and all earlier seasons' ];
		yield 'Open end all seasons included' => [ '{2005-22..}', 'Summer 2005 and all later seasons' ];
		yield 'Open start one season of a set' => [ '[..1990-23]', 'Autumn 1990 or an earlier season' ];
		yield 'Open end one season of a set' => [ '[1992-21..]', 'Spring 1992 or a later season' ];

		yield 'All years range' => [ '{2020..2022}', 'All years from 2020 to 2022' ];
		yield 'All months range' => [ '{2020-01..2020-03}', 'All months from January 2020 to March 2020' ];
		yield 'All days range' => [ '{2020-01-01..2021-03-22}', 'All days from January 1, 2020 to March 22, 2021' ];
		yield 'All days range within a month' => [
			'{2020-01-01..2020-01-05}',
			'All days from January 1, 2020 to January 5, 2020'
		];
		yield 'All years range after the int range of timestamps' => [
			'{Y1E15..Y2E15}',
			'All years from 1000000000000000 to 2000000000000000'
		];

		yield 'One year range' => [ '[1000..4242]', 'A year from 1000 to 4242' ];
		yield 'One month range' => [ '[2020-03..2022-01]', 'A month from March 2020 to January 2022' ];
		yield 'One day range' => [ '[1000-01-01..4242-04-20]', 'A day from January 1, 1000 to April 20, 4242' ];
		yield 'Range from a year to the same year' => [ '{1985..1985}', '1985' ];
		yield 'Range from a year to the same year among other dates' => [ '{1984,1985..1985}', '1984 and 1985' ];
		yield 'Range among open ends' => [
			'{..1983-12-31,1984-10-10..1984-11-01,1984-11-05..}',
			'All of these: December 31, 1983, and all earlier days; All days from October 10, 1984 to November 1, 1984; November 5, 1984, and all later days'
		];
		
		// yield 'Plural' => [ '1985-XX-01', 'January 1st, 1000, April 20th, 4242 or a day in between' ];
	}

	private function humanize( string $edtf ): HumanizationResult {
		return EdtfFactory::newStructuredHumanizerForLanguage( 'en' )->humanize(
			EdtfFactory::newParser()->parse( $edtf )->getEdtfValue()
		);
	}

}
