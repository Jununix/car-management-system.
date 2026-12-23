<?php
declare(strict_types=1);

require_once __DIR__ . '/Car.php';

class ElectricCar extends Car
{
    public function __construct(
        int $carId, string $carName, string $carBrand, string $carPrice, string $carColor,
        public float $batteryCapacity,
        public int $batteryWarranty,
        public string $range,
        public int $rechargeTime,
    ) {
        parent::__construct($carId, $carName, $carBrand, $carPrice, $carColor);
    }

    public function type(): string
    {
        return 'Electric';
    }

    public function details(): array
    {
        return parent::details() + [
            'Battery Capacity' => $this->batteryCapacity . ' kWh',
            'Battery Warranty' => $this->batteryWarranty . ' years',
            'Range'            => $this->range,
            'Recharge Time'    => $this->rechargeTime . ' hours',
        ];
    }
}
