<?php

declare( strict_types = 1 );

namespace EDTF\Tests\Unit;

use EDTF\EdtfValue;
use EDTF\Model\ExtDate;
use EDTF\Model\ExtDateTime;
use EDTF\Model\Interval;
use EDTF\Model\Season;
use EDTF\Model\Set;
use EDTF\PackagePrivate\Parser\Parser;
use PHPUnit\Framework\Assert;

/**
 * @todo Remove this class after library become stable
 */
trait FactoryTrait {

	public function createExtDate( string $data ): ExtDate {
		return $this->parse( $data, ExtDate::class );
	}

	public function createExtDateTime( string $data ): ExtDateTime {
		return $this->parse( $data, ExtDateTime::class );
	}

	public function createInterval( string $data ): Interval {
		return $this->parse( $data, Interval::class );
	}

	public function createSeason( string $data ): Season {
		return $this->parse( $data, Season::class );
	}

	public function createSet( string $data ): Set {
		return $this->parse( $data, Set::class );
	}

	/**
	 * @template T of EdtfValue
	 * @param class-string<T> $class
	 * @return T
	 */
	private function parse( string $data, string $class ): EdtfValue {
		$value = ( new Parser() )->createEdtf( $data );
		Assert::assertInstanceOf( $class, $value );

		return $value;
	}
}
