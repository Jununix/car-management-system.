<?php
declare(strict_types=1);
require __DIR__ . '/../src/helpers.php';

$repo = db_or_die();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    remember_input();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $id       = positive_int(input('car_id'));
        $capacity = positive_number(input('battery_capacity'));
        $warranty = positive_int(input('battery_warranty'));
        $recharge = positive_int(input('recharge_time'));
        $text     = [input('car_name'), input('car_brand'), input('car_price'), input('car_color'), input('car_range')];

        if ($id === null)                          flash('error', 'Invalid Car ID.');
        elseif ($capacity === null || $capacity > 1000) flash('error', 'Battery capacity must be between 0.1 and 1000 kWh.');
        elseif ($warranty === null)                flash('error', 'Invalid battery warranty.');
        elseif ($recharge === null)                flash('error', 'Invalid recharge time.');
        elseif (in_array('', $text, true))         flash('error', 'Please fill in name, brand, price, color and range.');
        elseif ($repo->exists($id))                flash('error', "Car ID $id already exists.");
        else {
            $repo->addElectricCar(new ElectricCar($id, $text[0], $text[1], $text[2], $text[3],
                                                  $capacity, $warranty, $text[4], $recharge));
            flash('success', "Electric car ID $id added.");
            forget_input();
        }
    } elseif ($action === 'delete') {
        $id  = positive_int(input('car_id'));
        $car = $id === null ? null : $repo->findElectricCar($id);
        if (!$car)                    flash('error', 'Electric car not found.');
        elseif ($car->hasHistory)     flash('info', "Electric car ID $id has purchase or sales records, so it cannot be deleted.");
        elseif ($repo->delete($id))   flash('success', "Electric car ID $id deleted.");
        forget_input();
    }
    redirect('electric.php');
}

$cars = $repo->electricCars();
render_header('Electric Car', 'electric.php');
?>
<h1>Electric Car</h1>
<form method="post" class="card">
        <h2>Add Electric Car</h2>
        <p class="hint">Register a car with its specs.</p>
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="add">
        <div class="form-grid">
        <label>Car ID <input name="car_id" type="number" min="1" required value="<?= old('car_id') ?>"></label>
        <label>Car Name <input name="car_name" required value="<?= old('car_name') ?>"></label>
        <label>Car Brand <input name="car_brand" required value="<?= old('car_brand') ?>"></label>
        <label>Car Price <input name="car_price" required value="<?= old('car_price') ?>"></label>
        <label>Car Color <input name="car_color" required value="<?= old('car_color') ?>"></label>
        <label>Battery Capacity (kWh) <input name="battery_capacity" type="number" min="0.1" max="1000" step="0.1" placeholder="e.g. 40.5" required value="<?= old('battery_capacity') ?>"></label>
        <label>Battery Warranty (years) <input name="battery_warranty" type="number" min="1" required value="<?= old('battery_warranty') ?>"></label>
        <label>Range <input name="car_range" placeholder="e.g. 400 km" required value="<?= old('car_range') ?>"></label>
        <label>Recharge Time (hours) <input name="recharge_time" type="number" min="1" required value="<?= old('recharge_time') ?>"></label>
        </div>
        <div class="actions"><button>Add</button><button type="reset" class="secondary">Clear</button></div>
    </form>

<h2>Electric Cars (Display)</h2>
<?php if (!$cars): ?>
    <p class="empty">No electric cars yet. Add one above.</p>
<?php else: ?>
<div class="table-wrap"><table>
    <thead><tr>
        <th>ID</th><th>Name</th><th>Brand</th><th>Price</th><th>Color</th><th>Battery</th><th>Warranty</th>
        <th>Range</th><th>Recharge</th><th>Stock</th><th>Status</th><th></th>
    </tr></thead>
    <tbody>
    <?php foreach ($cars as $c): ?>
        <tr>
            <td><?= $c->getCarId() ?></td>
            <td><?= e($c->getCarName()) ?></td>
            <td><?= e($c->getCarBrand()) ?></td>
            <td><?= e($c->getCarPrice()) ?></td>
            <td><?= e($c->getCarColor() ?: '—') ?></td>
            <td><?= $c->batteryCapacity ?> kWh</td>
            <td><?= $c->batteryWarranty ?> yrs</td>
            <td><?= e($c->range) ?></td>
            <td><?= $c->rechargeTime ?> hrs</td>
            <td><strong><?= $c->stock ?></strong></td>
            <td><span class="badge <?= $c->statusClass() ?>"><?= $c->status() ?></span></td>
            <td class="row-actions">
                <a href="edit_electric.php?id=<?= $c->getCarId() ?>">Edit</a>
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
