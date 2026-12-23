<?php
declare(strict_types=1);
require __DIR__ . '/../src/helpers.php';

$repo = db_or_die();
$id   = positive_int((string) ($_GET['id'] ?? ''));
$car  = $id === null ? null : $repo->findFuelCar($id);

if (!$car) {
    flash('error', 'Fuel car not found.');
    redirect('fuel.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    remember_input();
    $seats   = positive_int(input('number_of_seats'));
    $mileage = positive_int(input('mileage'));
    $text    = [input('car_name'), input('car_brand'), input('car_price'), input('car_color'),
                input('fuel_type'), input('transmission_type')];

    if ($seats === null)               flash('error', 'Please enter a valid number of seats.');
    elseif ($mileage === null)         flash('error', 'Please enter a valid mileage.');
    elseif (in_array('', $text, true)) flash('error', 'Please fill in name, brand, price, color, fuel type and transmission.');
    else {
        $car->setBasicDetails($text[0], $text[1], $text[2], $text[3]);
        $car->fuelType         = $text[4];
        $car->transmissionType = $text[5];
        $car->numberOfSeats    = $seats;
        $car->mileage          = $mileage;
        $repo->saveFuelCar($car);
        flash('success', "Fuel car ID $id updated.");
        forget_input();
        redirect('fuel.php');
    }
    redirect("edit_fuel.php?id=$id");
}

render_header('Edit Fuel Car', 'fuel.php');
?>
<h1>Edit Fuel Car</h1>
<form method="post" class="card narrow">
    <h2>Car ID <?= $car->getCarId() ?></h2>
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <label>Car Name <input name="car_name" required value="<?= old('car_name', $car->getCarName()) ?>"></label>
    <label>Car Brand <input name="car_brand" required value="<?= old('car_brand', $car->getCarBrand()) ?>"></label>
    <label>Car Price <input name="car_price" required value="<?= old('car_price', $car->getCarPrice()) ?>"></label>
    <label>Car Color <input name="car_color" required value="<?= old('car_color', $car->getCarColor()) ?>"></label>
    <label>Fuel Type
        <select name="fuel_type">
            <?php foreach (['Petrol', 'Diesel', 'CNG', 'LPG'] as $f): ?>
                <option <?= old('fuel_type', $car->fuelType) === $f ? 'selected' : '' ?>><?= $f ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Transmission Type
        <select name="transmission_type">
            <?php foreach (['Manual Transmission', 'Automatic Transmission'] as $t): ?>
                <option <?= old('transmission_type', $car->transmissionType) === $t ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Number of Seats <input name="number_of_seats" type="number" min="1" required value="<?= old('number_of_seats', $car->numberOfSeats) ?>"></label>
    <label>Mileage (km/litre) <input name="mileage" type="number" min="1" required value="<?= old('mileage', $car->mileage) ?>"></label>
    <p class="hint">The Car ID cannot be changed because it is the primary key.</p>
    <div class="actions"><button>Save Changes</button><a class="button secondary" href="fuel.php">Cancel</a></div>
</form>
<?php render_footer();
