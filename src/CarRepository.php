<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/FuelCar.php';
require_once __DIR__ . '/ElectricCar.php';

final class CarRepository
{
    private PDO $db;

    private const HISTORY = '(EXISTS(SELECT 1 FROM purchases p WHERE p.car_id = c.car_id)
                           OR EXISTS(SELECT 1 FROM sales s WHERE s.car_id = c.car_id)) AS has_history';

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function exists(int $id): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM cars WHERE car_id = ?');
        $st->execute([$id]);
        return (bool) $st->fetchColumn();
    }

    public function addFuelCar(FuelCar $car): void
    {
        $this->db->beginTransaction();
        try {
            $this->insertBase($car, 'fuel');
            $this->db->prepare(
                'INSERT INTO fuel_cars (car_id, fuel_type, number_of_seats, mileage, transmission_type)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([$car->getCarId(), $car->fuelType, $car->numberOfSeats, $car->mileage,
                        $car->transmissionType]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function findFuelCar(int $id): ?FuelCar
    {
        $rows = $this->fuelCars('WHERE c.car_id = ?', [$id]);
        return $rows[0] ?? null;
    }

    public function fuelCars(string $where = '', array $params = []): array
    {
        $st = $this->db->prepare(
            'SELECT c.*, f.*, ' . self::HISTORY . "
             FROM cars c JOIN fuel_cars f ON f.car_id = c.car_id $where ORDER BY c.car_id"
        );
        $st->execute($params);
        $out = [];
        foreach ($st as $r) {
            $car = new FuelCar((int) $r['car_id'], $r['car_name'], $r['car_brand'], $r['car_price'],
                $r['car_color'], $r['fuel_type'], (int) $r['number_of_seats'], (int) $r['mileage'],
                $r['transmission_type']);
            $out[] = $this->fillStock($car, $r);
        }
        return $out;
    }

    public function saveFuelCar(FuelCar $car): void
    {
        $this->db->beginTransaction();
        try {
            $this->updateBase($car);
            $this->db->prepare(
                'UPDATE fuel_cars SET fuel_type = ?, number_of_seats = ?, mileage = ?, transmission_type = ?
                 WHERE car_id = ?'
            )->execute([$car->fuelType, $car->numberOfSeats, $car->mileage, $car->transmissionType,
                        $car->getCarId()]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function addElectricCar(ElectricCar $car): void
    {
        $this->db->beginTransaction();
        try {
            $this->insertBase($car, 'electric');
            $this->db->prepare(
                'INSERT INTO electric_cars (car_id, battery_capacity, battery_warranty, car_range, recharge_time)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([$car->getCarId(), $car->batteryCapacity, $car->batteryWarranty, $car->range,
                        $car->rechargeTime]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function findElectricCar(int $id): ?ElectricCar
    {
        $rows = $this->electricCars('WHERE c.car_id = ?', [$id]);
        return $rows[0] ?? null;
    }

    public function electricCars(string $where = '', array $params = []): array
    {
        $st = $this->db->prepare(
            'SELECT c.*, e.*, ' . self::HISTORY . "
             FROM cars c JOIN electric_cars e ON e.car_id = c.car_id $where ORDER BY c.car_id"
        );
        $st->execute($params);
        $out = [];
        foreach ($st as $r) {
            $car = new ElectricCar((int) $r['car_id'], $r['car_name'], $r['car_brand'], $r['car_price'],
                $r['car_color'], (float) $r['battery_capacity'], (int) $r['battery_warranty'],
                $r['car_range'], (int) $r['recharge_time']);
            $out[] = $this->fillStock($car, $r);
        }
        return $out;
    }

    public function saveElectricCar(ElectricCar $car): void
    {
        $this->db->beginTransaction();
        try {
            $this->updateBase($car);
            $this->db->prepare(
                'UPDATE electric_cars SET battery_capacity = ?, battery_warranty = ?, car_range = ?, recharge_time = ?
                 WHERE car_id = ?'
            )->execute([$car->batteryCapacity, $car->batteryWarranty, $car->range, $car->rechargeTime,
                        $car->getCarId()]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function findCar(int $id): ?Car
    {
        $st = $this->db->prepare('SELECT car_type FROM cars WHERE car_id = ?');
        $st->execute([$id]);
        return match ($st->fetchColumn()) {
            'fuel'     => $this->findFuelCar($id),
            'electric' => $this->findElectricCar($id),
            default    => null,
        };
    }

    public function allCars(): array
    {
        $cars = array_merge($this->fuelCars(), $this->electricCars());
        usort($cars, fn(Car $a, Car $b) => $a->getCarId() <=> $b->getCarId());
        return $cars;
    }

    public function recordPurchase(Car $car, string $distributor, int $quantity,
                                   string $bookedDate, string $purchaseDate): void
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'INSERT INTO purchases (car_id, distributor_name, quantity, booked_date, purchase_date)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([$car->getCarId(), $distributor, $quantity, $bookedDate, $purchaseDate]);
            $this->db->prepare('UPDATE cars SET stock = stock + ? WHERE car_id = ?')
                     ->execute([$quantity, $car->getCarId()]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function recordSale(Car $car, string $customer, int $quantity, string $saleDate): bool
    {
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare('UPDATE cars SET stock = stock - ? WHERE car_id = ? AND stock >= ?');
            $st->execute([$quantity, $car->getCarId(), $quantity]);
            if ($st->rowCount() === 0) {
                $this->db->rollBack();
                return false;
            }
            $this->db->prepare('INSERT INTO sales (car_id, customer_name, quantity, sale_date) VALUES (?, ?, ?, ?)')
                     ->execute([$car->getCarId(), $customer, $quantity, $saleDate]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function firstPurchaseDate(int $id): ?string
    {
        $st = $this->db->prepare('SELECT MIN(purchase_date) FROM purchases WHERE car_id = ?');
        $st->execute([$id]);
        return $st->fetchColumn() ?: null;
    }

    public function purchases(): array
    {
        return $this->db->query(
            'SELECT p.*, c.car_type, c.car_brand, c.car_name FROM purchases p JOIN cars c ON c.car_id = p.car_id
             ORDER BY p.purchase_date DESC, p.purchase_id DESC'
        )->fetchAll();
    }

    public function sales(): array
    {
        return $this->db->query(
            'SELECT s.*, c.car_type, c.car_brand, c.car_name FROM sales s JOIN cars c ON c.car_id = s.car_id
             ORDER BY s.sale_date DESC, s.sale_id DESC'
        )->fetchAll();
    }

    public function unitsSold(): int
    {
        return (int) $this->db->query('SELECT COALESCE(SUM(quantity), 0) FROM sales')->fetchColumn();
    }

    public function delete(int $id): bool
    {
        $st = $this->db->prepare(
            'DELETE FROM cars WHERE car_id = ?
               AND NOT EXISTS (SELECT 1 FROM purchases WHERE car_id = ?)
               AND NOT EXISTS (SELECT 1 FROM sales WHERE car_id = ?)'
        );
        $st->execute([$id, $id, $id]);
        return $st->rowCount() > 0;
    }

    private function insertBase(Car $car, string $type): void
    {
        $this->db->prepare(
            'INSERT INTO cars (car_id, car_type, car_name, car_brand, car_price, car_color) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$car->getCarId(), $type, $car->getCarName(), $car->getCarBrand(),
                    $car->getCarPrice(), $car->getCarColor()]);
    }

    private function updateBase(Car $car): void
    {
        $this->db->prepare('UPDATE cars SET car_name = ?, car_brand = ?, car_price = ?, car_color = ? WHERE car_id = ?')
                 ->execute([$car->getCarName(), $car->getCarBrand(), $car->getCarPrice(), $car->getCarColor(),
                            $car->getCarId()]);
    }

    private function fillStock(Car $car, array $r): Car
    {
        $car->stock      = (int) $r['stock'];
        $car->hasHistory = (bool) $r['has_history'];
        return $car;
    }
}
