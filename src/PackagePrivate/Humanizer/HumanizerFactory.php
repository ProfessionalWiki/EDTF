<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Humanizer;

use EDTF\Humanizer;
use EDTF\PackagePrivate\Humanizer\Internationalization\ArrayMessageBuilder;
use EDTF\PackagePrivate\Humanizer\Internationalization\Capitalizer;
use EDTF\StructuredHumanizer;

final class HumanizerFactory {

	public const SOURCE_LANGUAGE_CODE = 'en';

	/**
	 * A language that lacks one takes the English message, so that it still humanizes in its own words rather than in
	 * the next language
	 */
	private const OPTIONAL_MESSAGES_WITHOUT_WORDS = [
		'edtf-qualified-date',
		'edtf-year-range',
		'edtf-date-year',
		'edtf-day-number',
		'edtf-month-range',
		'edtf-day-range',
		'edtf-list',
	];

	/**
	 * @param array<string, array<string, string>> $translations Messages by language code, in lookup order
	 */
	public function __construct( private readonly array $translations ) {
	}

	public function newHumanizer(): Humanizer {
		return new FallbackHumanizer(
			array_map( $this->newLanguageHumanizer( ... ), array_keys( $this->translations ) )
		);
	}

	public function newStructuredHumanizer(): StructuredHumanizer {
		return new FallbackStructuredHumanizer(
			array_map( $this->newLanguageStructuredHumanizer( ... ), array_keys( $this->translations ) )
		);
	}

	private function newLanguageStructuredHumanizer( string $languageCode ): PrivateStructuredHumanizer {
		$messageBuilder = $this->newMessageBuilder( $languageCode );
		$capitalizer = new Capitalizer( $languageCode );

		return new PrivateStructuredHumanizer(
			new InternationalizedHumanizer( $messageBuilder, $capitalizer ),
			$messageBuilder,
			$capitalizer
		);
	}

	private function newLanguageHumanizer( string $languageCode ): InternationalizedHumanizer {
		return new InternationalizedHumanizer(
			$this->newMessageBuilder( $languageCode ),
			new Capitalizer( $languageCode )
		);
	}

	private function newMessageBuilder( string $languageCode ): ArrayMessageBuilder {
		return new ArrayMessageBuilder(
			$this->translations[$languageCode] + array_intersect_key(
				$this->translations[self::SOURCE_LANGUAGE_CODE] ?? [],
				array_flip( self::OPTIONAL_MESSAGES_WITHOUT_WORDS )
			)
		);
	}

}
