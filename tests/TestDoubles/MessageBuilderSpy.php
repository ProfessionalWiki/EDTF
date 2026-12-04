<?php

declare( strict_types = 1 );

namespace EDTF\Tests\TestDoubles;

use EDTF\PackagePrivate\Humanizer\Internationalization\MessageBuilder;
use Override;

class MessageBuilderSpy implements MessageBuilder {

	/**
	 * @var array<int, array<int, string>>
	 */
	private array $buildMessageCalls = [];

	#[Override]
	public function buildMessage( string $messageKey, string ...$arguments ): string {
		$this->buildMessageCalls[] = [ $messageKey, ...array_values( $arguments ) ];

		return $messageKey;
	}

	/**
	 * @return array<int, array<int, string>>
	 */
	public function getBuildMessageCalls(): array {
		return $this->buildMessageCalls;
	}
}
