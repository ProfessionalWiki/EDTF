<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Functional\Level1;

use EDTF\Model\Season;
use EDTF\PackagePrivate\Parser\Parser;
use EDTF\Tests\Unit\FactoryTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass( Season::class )]
#[CoversClass( Parser::class )]
class SeasonTest extends TestCase {

	use FactoryTrait;

	public function testCreatingSeason(): void {
		$season = $this->createSeason( '2001-33' );

		$this->assertSame( 2001, $season->getYear() );
		$this->assertSame( 33, $season->getSeason() );
	}
}