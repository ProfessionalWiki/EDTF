<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate\Humanizer;

use EDTF\EdtfFactory;
use EDTF\EdtfValue;
use EDTF\Humanizer;
use EDTF\Model\ExtDate;
use EDTF\Model\Season;
use EDTF\Model\Set;
use EDTF\PackagePrivate\Humanizer\FallbackHumanizer;
use EDTF\PackagePrivate\Humanizer\FallbackStructuredHumanizer;
use EDTF\PackagePrivate\Humanizer\HumanizerFactory;
use EDTF\PackagePrivate\Humanizer\Internationalization\UnknownMessageKey;
use EDTF\StructuredHumanizer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( HumanizerFactory::class )]
#[CoversClass( FallbackHumanizer::class )]
#[CoversClass( FallbackStructuredHumanizer::class )]
class HumanizerFactoryTest extends TestCase {

	private const RUSSIAN_MESSAGES = [
		'edtf-date-day' => '$3 $2 $1',
		'edtf-june' => 'июнь',
		'edtf-year-uncertain' => 'год неизвестен',
		'edtf-bc-year' => '$1 до н. э.',
		'edtf-year-ce' => '$1 н. э.',
	];

	private const ENGLISH_MESSAGES = [
		'edtf-date-day' => '$2 $3, $1',
		'edtf-june' => 'June',
		'edtf-qualified-date' => '$1 [$2]',
		'edtf-year-uncertain' => 'year is uncertain',
		'edtf-date-year' => '<$1>',
		'edtf-day-number' => '$1.',
		'edtf-bc-year' => '$1 BCE',
		'edtf-year-ce' => '$1 CE',
		'edtf-year-range' => '$1 ~ $2',
	];

	private const RUSSIAN_RANGE_MESSAGES = [
		'edtf-interval' => '$1 $2',
		'edtf-start' => 'с $1',
		'edtf-end' => 'по $1',
		'edtf-date-year' => '$1',
	];

	private const ENGLISH_RANGE_MESSAGES = [
		'edtf-interval' => '$1 $2',
		'edtf-start' => '$1',
		'edtf-end' => 'to $1',
		'edtf-date-year' => '$1',
		'edtf-date-year-start' => '$1',
		'edtf-date-year-end' => 'to $1',
	];

	private const MESSAGES_STARTING_WITH_I = [
		'edtf-date-season' => '$1 $2',
		'edtf-date-year' => '$1',
		'edtf-spring' => 'ilkbahar',
		'edtf-list-or' => '$1 veya $2',
	];

	private const TURKISH_AND_ENGLISH_MESSAGES_STARTING_WITH_I = [
		'tr' => [ 'edtf-spring' => 'ilkbahar' ],
		'en' => [ 'edtf-date-season' => 'in $1 $2', 'edtf-spring' => 'spring', 'edtf-date-year' => '$1' ],
	];

	private const LANGUAGES_THAT_EACH_LACK_A_MESSAGE = [
		'de' => [ 'edtf-april' => 'April' ],
		'en' => [ 'edtf-date-day' => '$2 $3, $1', 'edtf-date-year' => '$1' ],
	];

	public function testHumanizationComesWhollyFromTheFirstLanguageThatHasEveryMessageItUses(): void {
		$humanizer = $this->newHumanizer( [
			'de' => [ 'edtf-april' => 'April' ],
			'ru' => [ 'edtf-date-day' => '$3 $2 $1', 'edtf-april' => 'апрель' ],
			'en' => [
				'edtf-date-day' => '$2 $3, $1',
				'edtf-april' => 'April',
				'edtf-date-year' => '$1',
				'edtf-day-number' => '$1',
			],
		] );

		$this->assertSame( '21 апрель 1985', $humanizer->humanize( new ExtDate( 1985, 4, 21 ) ) );
	}

	public function testHumanizationStartsWithTheCapitalIOfItsLanguage(): void {
		$humanizer = $this->newHumanizer( [ 'crh-latn' => self::MESSAGES_STARTING_WITH_I ] );

		$this->assertSame( 'İlkbahar 2021', $humanizer->humanize( new Season( 2021, 21 ) ) );
	}

	#[DataProvider( 'structuredHumanizationStartingWithIProvider' )]
	public function testStructuredHumanizationStartsWithTheCapitalIOfItsLanguage(
		string $edtf,
		string $humanization
	): void {
		$humanizer = $this->newStructuredHumanizer( [ 'crh-latn' => self::MESSAGES_STARTING_WITH_I ] );

		$this->assertSame( $humanization, $humanizer->humanize( $this->parse( $edtf ) )->getSimpleHumanization() );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function structuredHumanizationStartingWithIProvider(): iterable {
		yield 'season' => [ '2021-21', 'İlkbahar 2021' ];
		yield 'set' => [ '[2021-21,2022-21]', 'İlkbahar 2021 veya ilkbahar 2022' ];
	}

	public function testHumanizationInAFallbackLanguageStartsWithTheCapitalIOfThatLanguage(): void {
		$humanizer = $this->newHumanizer( self::TURKISH_AND_ENGLISH_MESSAGES_STARTING_WITH_I );

		$this->assertSame( 'In spring 2021', $humanizer->humanize( new Season( 2021, 21 ) ) );
	}

	public function testStructuredHumanizationInAFallbackLanguageStartsWithTheCapitalIOfThatLanguage(): void {
		$humanizer = $this->newStructuredHumanizer( self::TURKISH_AND_ENGLISH_MESSAGES_STARTING_WITH_I );

		$this->assertSame( 'In spring 2021', $humanizer->humanize( new Season( 2021, 21 ) )->getSimpleHumanization() );
	}

	public function testHumanizationThatNoLanguageHasEveryMessageForFailsOnAMessageTheLastLanguageLacks(): void {
		$humanizer = $this->newHumanizer( self::LANGUAGES_THAT_EACH_LACK_A_MESSAGE );

		$this->expectException( UnknownMessageKey::class );
		$this->expectExceptionMessage( 'edtf-april' );
		$humanizer->humanize( new ExtDate( 1985, 4, 21 ) );
	}

	public function testStructuredHumanizationThatNoLanguageHasEveryMessageForFailsOnAMessageTheLastLanguageLacks(): void {
		$humanizer = $this->newStructuredHumanizer( self::LANGUAGES_THAT_EACH_LACK_A_MESSAGE );

		$this->expectException( UnknownMessageKey::class );
		$this->expectExceptionMessage( 'edtf-april' );
		$humanizer->humanize( new ExtDate( 1985, 4, 21 ) );
	}

	public function testStructuredHumanizationHasItsContextAndItemsFromTheFirstLanguageThatHasEveryMessageItUses(): void {
		$humanizer = $this->newStructuredHumanizer( [
			'de' => [ 'edtf-all-of-these' => 'Alle:', 'edtf-april' => 'April' ],
			'ru' => [ 'edtf-all-of-these' => 'Все:', 'edtf-date-day' => '$3 $2, $1', 'edtf-april' => 'апрель' ],
			'en' => [
				'edtf-all-of-these' => 'All:',
				'edtf-date-day' => '$2 $3, $1',
				'edtf-april' => 'April',
				'edtf-date-year' => '$1',
				'edtf-day-number' => '$1',
			],
		] );

		$result = $humanizer->humanize( new Set(
			[ new ExtDate( 1985, 4, 21 ), new ExtDate( 1985, 4, 22 ), new ExtDate( 1985, 4, 23 ), new ExtDate( 1985, 4, 24 ) ],
			true
		) );

		$this->assertSame(
			[ 'Все:', [ '21 апрель, 1985', '22 апрель, 1985', '23 апрель, 1985', '24 апрель, 1985' ] ],
			[ $result->getContextMessage(), $result->getStructuredHumanization() ]
		);
	}

	#[DataProvider( 'messageWithoutWordsProvider' )]
	public function testLanguageThatLacksAMessageWithoutWordsHumanizesInItselfWithTheEnglishMessage(
		string $edtf,
		string $humanization
	): void {
		$humanizer = $this->newHumanizer( [
			'ru' => self::RUSSIAN_MESSAGES,
			'en' => self::ENGLISH_MESSAGES,
		] );

		$this->assertSame( $humanization, $humanizer->humanize( $this->parse( $edtf ) ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function messageWithoutWordsProvider(): iterable {
		yield 'date with a qualified part' => [ '2004?-06-11', '11. июнь <2004> [год неизвестен]' ];
		yield 'years reaching before year 1' => [ '00XX', '1 до н. э. ~ 99 н. э.' ];
	}

	public function testLanguageThatLacksTheFormOfAMessageHumanizesInItselfWithTheMessage(): void {
		$humanizer = $this->newHumanizer( [
			'ru' => self::RUSSIAN_MESSAGES,
			'en' => [ 'edtf-june-in-date' => 'June' ] + self::ENGLISH_MESSAGES,
		] );

		$this->assertSame( '11. июнь <1985>', $humanizer->humanize( $this->parse( '1985-06-11' ) ) );
	}

	public function testLanguageThatLacksTheVariantsOfItsDatesHumanizesARangeInItselfWithItsMessagesOfThePositions(): void {
		$humanizer = $this->newHumanizer( [
			'ru' => self::RUSSIAN_RANGE_MESSAGES,
			'en' => self::ENGLISH_RANGE_MESSAGES,
		] );

		$this->assertSame( 'С 1985 по 1990', $humanizer->humanize( $this->parse( '1985/1990' ) ) );
	}

	#[DataProvider( 'messageOfAPositionProvider' )]
	public function testLanguageThatLacksTheMessageOfAPositionHumanizesARangeInTheNextLanguage( string $missingKey ): void {
		$russianMessages = self::RUSSIAN_RANGE_MESSAGES;
		unset( $russianMessages[$missingKey] );

		$humanizer = $this->newHumanizer( [
			'ru' => $russianMessages,
			'en' => self::ENGLISH_RANGE_MESSAGES,
		] );

		$this->assertSame( '1985 to 1990', $humanizer->humanize( $this->parse( '1985/1990' ) ) );
	}

	/**
	 * @return iterable<string, array{string}>
	 */
	public static function messageOfAPositionProvider(): iterable {
		yield 'start' => [ 'edtf-start' ];
		yield 'end' => [ 'edtf-end' ];
	}

	public function testLanguageThatHasAMessageWithoutWordsHumanizesWithItsOwnMessage(): void {
		$humanizer = $this->newHumanizer( [
			'ru' => [ 'edtf-qualified-date' => '$1 <$2>' ] + self::RUSSIAN_MESSAGES,
			'en' => self::ENGLISH_MESSAGES,
		] );

		$this->assertSame( '11. июнь <2004> <год неизвестен>', $humanizer->humanize( $this->parse( '2004?-06-11' ) ) );
	}

	/**
	 * @param array<string, array<string, string>> $translations
	 */
	private function newHumanizer( array $translations ): Humanizer {
		return ( new HumanizerFactory( $translations ) )->newHumanizer();
	}

	/**
	 * @param array<string, array<string, string>> $translations
	 */
	private function newStructuredHumanizer( array $translations ): StructuredHumanizer {
		return ( new HumanizerFactory( $translations ) )->newStructuredHumanizer();
	}

	private function parse( string $edtf ): EdtfValue {
		return EdtfFactory::newParser()->parse( $edtf )->getEdtfValue();
	}

}
