<?php
declare(strict_types=1);
require __DIR__ . '/../src/helpers.php';

$repo = db_or_die();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    remember_input();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $id      = positive_int(input('car_id'));
        $seats   = positive_int(input('number_of_seats'));
        $mileage = positive_int(input('mileage'));
        $text    = [input('car_name'), input('car_brand'), input('car_price'), input('car_color'),
                    input('fuel_type'), input('transmission_type')];

        if ($id === null)           flash('error', 'Invalid Car ID.');
        elseif ($seats === null)    flash('error', 'Please enter a valid number of seats.');
        elseif ($mileage === null)  flash('error', 'Please enter a valid mileage.');
        elseif (in_array('', $text, true)) flash('error', 'Please fill in name, brand, price, color, fuel type and transmission.');
        elseif ($repo->exists($id)) flash('error', "Car ID $id already exists.");
        else {
            $repo->addFuelCar(new FuelCar($id, $text[0], $text[1], $text[2], $text[3],
                                          $text[4], $seats, $mileage, $text[5]));
            flash('success', "Fuel car ID $id added.");
            forget_input();
        }
    } elseif ($action === 'delete') {
        $id  = positive_int(input('car_id'));
        $car = $id === null ? null : $repo->findFuelCar($id);
        if (!$car)                    flash('error', 'Fuel car not found.');
        elseif ($car->hasHistory)     flash('info', "Fuel car ID $id has purchase or sales records, so it cannot be deleted.");
        elseif ($repo->delete($id))   flash('success', "Fuel car ID $id deleted.");
        forget_input();
    }
    redirect('fuel.php');
}

$cars = $repo->fuelCars();
render_header('Fuel Car', 'fuel.php');
?>
<h1>Fuel Car</h1>
<form method="post" class="card">
        <h2>Add Fuel Car</h2>
        <p class="hint">Register a car with its specs.</p>
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="add">
        <div class="form-grid">
        <label>Car ID <input name="car_id" type="number" min="1" required value="<?= old('car_id') ?>"></label>
        <label>Car Name <input name="car_name" required value="<?= old('car_name') ?>"></label>
        <label>Car Brand <input name="car_brand" required value="<?= old('car_brand') ?>"></label>
        <label>Car Price <input name="car_price" required value="<?= old('car_price') ?>"></label>
        <label>Car Color <input name="car_color" required value="<?= old('car_color') ?>"></label>
        <label>Fuel Type
            <select name="fuel_type">
                <?php foreach (['Petrol', 'Diesel', 'CNG', 'LPG'] as $f): ?>
                    <option <?= old('fuel_type') === $f ? 'selected' : '' ?>><?= $f ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Transmission Type
            <select name="transmission_type">
                <?php foreach (['Manual Transmission', 'Automatic Transmission'] as $t): ?>
                    <option <?= old('transmission_type') === $t ? 'selected' : '' ?>><?= $t ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Number of Seats <input name="number_of_seats" type="number" min="1" required value="<?= old('number_of_seats') ?>"></label>
        <label>Mileage (km/litre) <input name="mileage" type="number" min="1" required value="<?= old('mileage') ?>"></label>
        </div>
        <div class="actions"><button>Add</button><button type="reset" class="secondary">Clear</button></div>
    </form>

<h2>Fuel Cars (Display)</h2>
<?php if (!$cars): ?>
    <p class="empty">No fuel cars yet. Add one above.</p>
<?php else: ?>
<div class="table-wrap"><table>
    <thead><tr>
        <th>ID</th><th>Name</th><th>Brand</th><th>Price</th><th>Color</th><th>Fuel</th><th>Transmission</th>
        <th>Seats</th><th>Mileage</th><th>Stock</th><th>Status</th><th></th>
    </tr></thead>
    <tbody>
    <?php foreach ($cars as $c): ?>
        <tr>
            <td><?= $c->getCarId() ?></td>
            <td><?= e($c->getCarName()) ?></td>
            <td><?= e($c->getCarBrand()) ?></td>
            <td><?= e($c->getCarPrice()) ?></td>
            <td><?= e($c->getCarColor() ?: '—') ?></td>
            <td><?= e($c->fuelType) ?></td>
            <td><?= e($c->transmissionType ?: '—') ?></td>
            <td><?= $c->numberOfSeats ?></td>
            <td><?= $c->mileage ?> km/l</td>
            <td><strong><?= $c->stock ?></strong></td>
            <td><span class="badge <?= $c->statusClass() ?>"><?= $c->status() ?></span></td>
            <td class="row-actions">
                <a href="edit_fuel.php?id=<?= $c->getCarId() ?>">Edit</a>
                <?php if ($c->hasHistory): ?>
                <span class="locked" title="This car has purchase or sales records, so it cannot be deleted">Has records</span>
                <?php else: ?>
                <form method="post" onsubmit="return confirm('Delete car <?= $c->getCarId() ?>?')">
                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="car_id" value="<?= $c->getCarId() ?>">
                    <button class="link">Delete</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php endif;
render_footer();
