<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional;

use EDTF\PackagePrivate\Humanizer\Internationalization\ArrayMessageBuilder;
use EDTF\PackagePrivate\Humanizer\Internationalization\TranslationsLoader\JsonFileLoader;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Checks the translation files translatewiki.net exports for what the message builder cannot read, as its own checks
 * only warn
 */
#[CoversNothing]
class TranslationFilesTest extends TestCase {

	private const I18N_PATH = __DIR__ . '/../../i18n';

	/**
	 * The parameters of the messages whose English text uses only some of them: a qualifier at the start or end of a
	 * range receives the date both in that position and on its own, and a translation may use either
	 */
	private const PARAMETERS_ENGLISH_LEAVES_UNUSED = [
		'edtf-circa-start' => [ '$1', '$2' ],
		'edtf-circa-end' => [ '$1', '$2' ],
		'edtf-maybe-start' => [ '$1', '$2' ],
		'edtf-maybe-end' => [ '$1', '$2' ],
		'edtf-maybe-circa-start' => [ '$1', '$2' ],
		'edtf-maybe-circa-end' => [ '$1', '$2' ],
		'edtf-qualified-date-start' => [ '$1', '$2', '$3' ],
		'edtf-qualified-date-end' => [ '$1', '$2', '$3' ],
	];

	#[DataProvider( 'languageCodeProvider' )]
	public function testTranslationUsesOnlyTheParametersOfItsEnglishMessage( string $languageCode ): void {
		$this->assertSame( [], $this->parametersNotReceived( self::messagesEnglishHas( $languageCode ) ) );
	}

	public function testTranslationOfAQualifierVariantMayUseTheDateInItsPositionAndTheDateOnItsOwn(): void {
		$this->assertSame(
			[ 'edtf-circa: $2' ],
			$this->parametersNotReceived( [
				'edtf-circa' => '$1 $2',
				'edtf-circa-end' => '$1 $2',
				'edtf-qualified-date-start' => '$1 $2 $3',
			] )
		);
	}

	#[DataProvider( 'languageCodeProvider' )]
	public function testMessageUsesNoSyntaxTheMessageBuilderLeavesUnread( string $languageCode ): void {
		$this->assertSame( [], $this->messagesWithUnreadSyntax( $languageCode ) );
	}

	/**
	 * @return iterable<string, array{string}>
	 */
	public static function languageCodeProvider(): iterable {
		$files = glob( self::I18N_PATH . '/*.json' );

		foreach ( $files === false ? [] : $files as $file ) {
			$languageCode = basename( $file, '.json' );

			if ( $languageCode !== 'qqq' ) {
				yield $languageCode => [ $languageCode ];
			}
		}
	}

	/**
	 * @param array<string, string> $translations
	 *
	 * @return list<string>
	 */
	private function parametersNotReceived( array $translations ): array {
		$englishMessages = self::messages( 'en' );
		$parameters = [];

		foreach ( $translations as $key => $translation ) {
			$received = self::PARAMETERS_ENGLISH_LEAVES_UNUSED[$key] ?? self::parameters( $englishMessages[$key] );

			foreach ( array_diff( self::parameters( $translation ), $received ) as $parameter ) {
				$parameters[] = "$key: $parameter";
			}
		}

		return $parameters;
	}

	/**
	 * @return list<string>
	 */
	private function messagesWithUnreadSyntax( string $languageCode ): array {
		$messages = self::messagesEnglishHas( $languageCode );
		$builder = new ArrayMessageBuilder( $messages );
		$keys = [];

		foreach ( array_keys( $messages ) as $key ) {
			if ( preg_match( '/{{|}}/', $builder->buildMessage( $key, '1', '2', '3', '4', '5', '6', '7', '8', '9' ) ) === 1 ) {
				$keys[] = $key;
			}
		}

		return $keys;
	}

	/**
	 * A message English no longer has is never shown
	 *
	 * @return array<string, string>
	 */
	private static function messagesEnglishHas( string $languageCode ): array {
		return array_intersect_key( self::messages( $languageCode ), self::messages( 'en' ) );
	}

	/**
	 * @return array<string, string>
	 */
	private static function messages( string $languageCode ): array {
		$messages = ( new JsonFileLoader( self::I18N_PATH ) )->load( $languageCode );
		unset( $messages['@metadata'] );

		return $messages;
	}

	/**
	 * @return list<string>
	 */
	private static function parameters( string $message ): array {
		preg_match_all( '/\$\d+/', $message, $matches );

		return $matches[0];
	}

}
