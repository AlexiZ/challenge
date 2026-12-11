<?php

namespace App\Tests\Form;

use App\Entity\Trip;
use App\Form\TripType;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use Symfony\Component\Form\Test\TypeTestCase;

// TypeTestCase mocks the event dispatcher itself.
#[AllowMockObjectsWithoutExpectations]
class TripTypeTest extends TypeTestCase
{
    public function testEmptyDistanceDoesNotCrash(): void
    {
        $trip = new Trip();
        $form = $this->factory->create(TripType::class, $trip);

        $form->submit(['mode' => 'bike', 'distanceKm' => '', 'tripDate' => '2026-12-04']);

        $this->assertSame(0.0, $trip->getDistanceKm());
    }
}
