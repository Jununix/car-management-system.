<?php
declare(strict_types=1);

abstract class Car
{
    public int $stock = 0;
    public bool $hasHistory = false;

    public function __construct(
        protected int $carId,
        protected string $carName,
        protected string $carBrand,
        protected string $carPrice,
        protected string $carColor,
    ) {}

    public function getCarId(): int       { return $this->carId; }
    public function getCarName(): string  { return $this->carName; }
    public function getCarBrand(): string { return $this->carBrand; }
    public function getCarPrice(): string { return $this->carPrice; }
    public function getCarColor(): string { return $this->carColor; }

    abstract public function type(): string;

    public function setBasicDetails(string $carName, string $carBrand, string $carPrice, string $carColor): void
    {
        $this->carName  = $carName;
        $this->carBrand = $carBrand;
        $this->carPrice = $carPrice;
        $this->carColor = $carColor;
    }

    public function buy(int $quantity): void
    {
        $this->stock += $quantity;
    }

    public function sell(int $quantity): bool
    {
        if ($quantity > $this->stock) {
            return false;
        }
        $this->stock -= $quantity;
        return true;
    }

    public function status(): string
    {
        return $this->stock > 0 ? 'In Stock' : 'Out of Stock';
    }

    public function statusClass(): string
    {
        return str_replace(' ', '-', strtolower($this->status()));
    }

    public function details(): array
    {
        return [
            'Car ID'    => $this->carId,
            'Car Name'  => $this->carName,
            'Car Brand' => $this->carBrand,
            'Car Price' => $this->carPrice,
            'Car Color' => $this->carColor,
            'Stock'     => $this->stock,
            'Status'    => $this->status(),
        ];
    }
}
