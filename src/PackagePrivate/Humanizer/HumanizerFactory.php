<?php

declare( strict_types = 1 );

namespace EDTF\PackagePrivate\Humanizer;

use EDTF\PackagePrivate\Humanizer\Internationalization\ArrayMessageBuilder;
use EDTF\PackagePrivate\Humanizer\Internationalization\FallbackMessageBuilder;
use EDTF\PackagePrivate\Humanizer\Internationalization\MessageBuilder;
use EDTF\PackagePrivate\Humanizer\Strategy\DefaultStrategy;
use EDTF\PackagePrivate\Humanizer\Strategy\EnglishStrategy;
use EDTF\PackagePrivate\Humanizer\Strategy\LanguageStrategy;

final class HumanizerFactory {

	/**
	 * @param array<string, array<string, string>> $translations Messages by language code, in lookup order
	 */
	public function __construct( private readonly array $translations ) {
	}

	public function newHumanizer(): InternationalizedHumanizer {
		return $this->newHumanizerWith( $this->newMessageBuilder() );
	}

	public function newStructuredHumanizer(): PrivateStructuredHumanizer {
		$messageBuilder = $this->newMessageBuilder();

		return new PrivateStructuredHumanizer( $this->newHumanizerWith( $messageBuilder ), $messageBuilder );
	}

	private function newHumanizerWith( MessageBuilder $messageBuilder ): InternationalizedHumanizer {
		return new InternationalizedHumanizer(
			$messageBuilder,
			$this->getLanguageStrategy( array_key_first( $this->translations ) ?? 'en' )
		);
	}

	private function getLanguageStrategy( string $languageCode ): LanguageStrategy {
		return match ( $this->baseLanguageCode( $languageCode ) ) {
			'en' => new EnglishStrategy(),
			default => new DefaultStrategy(),
		};
	}

	private function baseLanguageCode( string $languageCode ): string {
		return explode( '-', $languageCode )[0];
	}

	private function newMessageBuilder(): MessageBuilder {
		$languages = [];

		foreach ( $this->translations as $messages ) {
			$languages[] = new ArrayMessageBuilder( $messages );
		}

		return new FallbackMessageBuilder( $languages );
	}

}
