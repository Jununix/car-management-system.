<?php
declare(strict_types=1);

require_once __DIR__ . '/Car.php';

class FuelCar extends Car
{
    public function __construct(
        int $carId, string $carName, string $carBrand, string $carPrice, string $carColor,
        public string $fuelType,
        public int $numberOfSeats,
        public int $mileage,
        public string $transmissionType,
    ) {
        parent::__construct($carId, $carName, $carBrand, $carPrice, $carColor);
    }

    public function type(): string
    {
        return 'Fuel';
    }

    public function details(): array
    {
        return parent::details() + [
            'Fuel Type'         => $this->fuelType,
            'Mileage'           => $this->mileage . ' km/litre',
            'Number of Seats'   => $this->numberOfSeats,
            'Transmission Type' => $this->transmissionType,
        ];
    }
}
