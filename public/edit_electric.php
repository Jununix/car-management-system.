<?php
declare(strict_types=1);
require __DIR__ . '/../src/helpers.php';

$repo = db_or_die();
$id   = positive_int((string) ($_GET['id'] ?? ''));
$car  = $id === null ? null : $repo->findElectricCar($id);

if (!$car) {
    flash('error', 'Electric car not found.');
    redirect('electric.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    remember_input();
    $capacity = positive_number(input('battery_capacity'));
    $warranty = positive_int(input('battery_warranty'));
    $recharge = positive_int(input('recharge_time'));
    $text     = [input('car_name'), input('car_brand'), input('car_price'), input('car_color'), input('car_range')];

    if ($capacity === null || $capacity > 1000) flash('error', 'Battery capacity must be between 0.1 and 1000 kWh.');
    elseif ($warranty === null)        flash('error', 'Invalid battery warranty.');
    elseif ($recharge === null)        flash('error', 'Invalid recharge time.');
    elseif (in_array('', $text, true)) flash('error', 'Please fill in name, brand, price, color and range.');
    else {
        $car->setBasicDetails($text[0], $text[1], $text[2], $text[3]);
        $car->batteryCapacity = $capacity;
        $car->batteryWarranty = $warranty;
        $car->range           = $text[4];
        $car->rechargeTime    = $recharge;
        $repo->saveElectricCar($car);
        flash('success', "Electric car ID $id updated.");
        forget_input();
        redirect('electric.php');
    }
    redirect("edit_electric.php?id=$id");
}

render_header('Edit Electric Car', 'electric.php');
?>
<h1>Edit Electric Car</h1>
<form method="post" class="card narrow">
    <h2>Car ID <?= $car->getCarId() ?></h2>
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <label>Car Name <input name="car_name" required value="<?= old('car_name', $car->getCarName()) ?>"></label>
    <label>Car Brand <input name="car_brand" required value="<?= old('car_brand', $car->getCarBrand()) ?>"></label>
    <label>Car Price <input name="car_price" required value="<?= old('car_price', $car->getCarPrice()) ?>"></label>
    <label>Car Color <input name="car_color" required value="<?= old('car_color', $car->getCarColor()) ?>"></label>
    <label>Battery Capacity (kWh) <input name="battery_capacity" type="number" min="0.1" max="1000" step="0.1" required value="<?= old('battery_capacity', $car->batteryCapacity) ?>"></label>
    <label>Battery Warranty (years) <input name="battery_warranty" type="number" min="1" required value="<?= old('battery_warranty', $car->batteryWarranty) ?>"></label>
    <label>Range <input name="car_range" required value="<?= old('car_range', $car->range) ?>"></label>
    <label>Recharge Time (hours) <input name="recharge_time" type="number" min="1" required value="<?= old('recharge_time', $car->rechargeTime) ?>"></label>
    <p class="hint">The Car ID cannot be changed because it is the primary key.</p>
    <div class="actions"><button>Save Changes</button><a class="button secondary" href="electric.php">Cancel</a></div>
</form>
<?php render_footer();
