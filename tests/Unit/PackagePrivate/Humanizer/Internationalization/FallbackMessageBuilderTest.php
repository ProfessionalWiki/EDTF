<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate\Humanizer\Internationalization;

use EDTF\PackagePrivate\Humanizer\Internationalization\ArrayMessageBuilder;
use EDTF\PackagePrivate\Humanizer\Internationalization\FallbackMessageBuilder;
use EDTF\PackagePrivate\Humanizer\Internationalization\UnknownMessageKey;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass( FallbackMessageBuilder::class )]
class FallbackMessageBuilderTest extends TestCase {

	public function testBuildsTheMessageInTheFirstLanguageThatHasIt(): void {
		$builder = new FallbackMessageBuilder( [
			$this->newLanguage( [ 'other-key' => 'German' ] ),
			$this->newLanguage( [ 'key' => 'French $1' ] ),
			$this->newLanguage( [ 'key' => 'English $1' ] ),
		] );

		$this->assertSame( 'French argument', $builder->buildMessage( 'key', 'argument' ) );
	}

	public function testMessageInNoLanguageIsUnknown(): void {
		$builder = new FallbackMessageBuilder( [
			$this->newLanguage( [ 'other-key' => 'German' ] ),
			$this->newLanguage( [ 'another-key' => 'English' ] ),
		] );

		$this->expectException( UnknownMessageKey::class );
		$builder->buildMessage( 'key' );
	}

	/**
	 * @param array<string, string> $messages
	 */
	private function newLanguage( array $messages ): ArrayMessageBuilder {
		return new ArrayMessageBuilder( $messages );
	}

}
