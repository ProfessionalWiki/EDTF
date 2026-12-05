<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit\PackagePrivate\Humanizer;

use EDTF\Model\ExtDate;
use EDTF\PackagePrivate\Humanizer\HumanizerFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass( HumanizerFactory::class )]
class HumanizerFactoryTest extends TestCase {

	public function testHumanizerBuildsEachMessageInTheFirstLanguageThatHasIt(): void {
		$humanizer = ( new HumanizerFactory( [
			'de' => [ 'edtf-april' => 'April' ],
			'ru' => [ 'edtf-full-date' => '$3. $2 $1', 'edtf-april' => 'Апрель' ],
			'en' => [ 'edtf-full-date' => '$2 $3, $1', 'edtf-april' => 'April' ],
		] ) )->newHumanizer();

		$this->assertSame( '21. April 1985', $humanizer->humanize( new ExtDate( 1985, 4, 21 ) ) );
	}

}
