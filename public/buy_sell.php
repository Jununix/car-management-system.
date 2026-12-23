<?php
declare(strict_types=1);
require __DIR__ . '/../src/helpers.php';

$repo = db_or_die();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    remember_input();
    $action = $_POST['action'] ?? '';

    if ($action === 'buy') {
        $id          = positive_int(input('car_id'));
        $quantity    = positive_int(input('quantity'));
        $distributor = input('distributor_name');
        $bDate       = valid_date(input('booked_date'));
        $pDate       = valid_date(input('purchase_date'));

        if ($id === null)             flash('error', 'Please choose a car.');
        elseif ($quantity === null)   flash('error', 'Please enter a quantity of at least 1.');
        elseif ($distributor === '')  flash('error', 'Please enter the distributor name.');
        elseif (!$bDate || !$pDate)   flash('error', 'Please choose valid booking and purchase dates.');
        elseif ($pDate < $bDate)      flash('error', 'The purchase date cannot be before the booking date.');
        elseif (!($car = $repo->findCar($id))) flash('error', "Car ID $id is not found.");
        else {
            $car->buy($quantity);
            $repo->recordPurchase($car, $distributor, $quantity, $bDate, $pDate);
            flash('success', "Bought $quantity × {$car->getCarBrand()} {$car->getCarName()} from $distributor. Stock is now {$car->stock}.");
            forget_input();
        }
    } elseif ($action === 'sell') {
        $id       = positive_int(input('car_id'));
        $quantity = positive_int(input('quantity'));
        $customer = input('customer_name');
        $sDate    = valid_date(input('sale_date'));

        if ($id === null)          flash('error', 'Please choose a car.');
        elseif ($quantity === null) flash('error', 'Please enter a quantity of at least 1.');
        elseif ($customer === '')  flash('error', 'Please enter the customer name.');
        elseif (!$sDate)           flash('error', 'Please choose a valid sale date.');
        elseif (!($car = $repo->findCar($id))) flash('error', "Car ID $id is not found.");
        elseif (($first = $repo->firstPurchaseDate($id)) && $sDate < $first)
            flash('error', "The sale date cannot be before this car was first bought ($first).");
        elseif (!$car->sell($quantity) || !$repo->recordSale($car, $customer, $quantity, $sDate))
            flash('error', "Not enough stock: only {$repo->findCar($id)->stock} left.");
        else {
            flash('success', "Sold $quantity × {$car->getCarBrand()} {$car->getCarName()} to $customer. Stock is now {$car->stock}.");
            forget_input();
        }
    }
    redirect('buy_sell.php');
}

$cars      = $repo->allCars();
$inStock   = array_filter($cars, fn(Car $c) => $c->stock > 0);
$purchases = $repo->purchases();
$sales     = $repo->sales();

function car_label(Car $c): string
{
    return $c->getCarId() . ' — ' . e($c->getCarBrand() . ' ' . $c->getCarName()) . ' (' . $c->type() . ') · stock ' . $c->stock;
}

render_header('Buy & Sell', 'buy_sell.php');
?>
<h1>Buy &amp; Sell</h1>
<div class="grid">
    <form method="post" class="card">
        <h2>Buy Cars</h2>
        <p class="hint">The showroom buys cars from a distributor. Stock goes up.</p>
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="buy">
        <label>Car
            <select name="car_id" required>
                <option value="">Choose a car…</option>
                <?php foreach ($cars as $c): ?>
                    <option value="<?= $c->getCarId() ?>" <?= old('car_id') === (string) $c->getCarId() ? 'selected' : '' ?>><?= car_label($c) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Quantity <input name="quantity" type="number" min="1" required value="<?= old('quantity', '1') ?>"></label>
        <label>Distributor Name <input name="distributor_name" required value="<?= old('distributor_name') ?>"></label>
        <label>Booking Date <input name="booked_date" type="date" required value="<?= old('booked_date') ?>"></label>
        <label>Purchase Date <input name="purchase_date" type="date" required value="<?= old('purchase_date') ?>"></label>
        <div class="actions"><button>Buy</button><button type="reset" class="secondary">Clear</button></div>
    </form>

    <form method="post" class="card">
        <h2>Sell Cars</h2>
        <p class="hint">The showroom sells cars to a customer. Stock goes down.</p>
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="sell">
        <label>Car
            <select name="car_id" required>
                <option value=""><?= $inStock ? 'Choose an in-stock car…' : 'No cars in stock — buy some first' ?></option>
                <?php foreach ($inStock as $c): ?>
                    <option value="<?= $c->getCarId() ?>" <?= old('car_id') === (string) $c->getCarId() ? 'selected' : '' ?>><?= car_label($c) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Quantity <input name="quantity" type="number" min="1" required value="<?= old('quantity', '1') ?>"></label>
        <label>Customer Name <input name="customer_name" required value="<?= old('customer_name') ?>"></label>
        <label>Sale Date <input name="sale_date" type="date" required value="<?= old('sale_date') ?>"></label>
        <div class="actions"><button>Sell</button><button type="reset" class="secondary">Clear</button></div>
    </form>
</div>

<h2>Current Stock</h2>
<?php if (!$inStock): ?>
    <p class="empty">No cars in stock. Buy some above.</p>
<?php else: ?>
<div class="table-wrap"><table>
    <thead><tr><th>ID</th><th>Type</th><th>Brand</th><th>Name</th><th>Color</th><th>Price</th><th>Stock</th></tr></thead>
    <tbody>
    <?php foreach ($inStock as $c): ?>
        <tr>
            <td><?= $c->getCarId() ?></td>
            <td><?= $c->type() ?></td>
            <td><?= e($c->getCarBrand()) ?></td>
            <td><?= e($c->getCarName()) ?></td>
            <td><?= e($c->getCarColor()) ?></td>
            <td><?= e($c->getCarPrice()) ?></td>
            <td><strong><?= $c->stock ?></strong></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php endif; ?>

<h2>Purchase History</h2>
<?php if (!$purchases): ?>
    <p class="empty">No purchases yet.</p>
<?php else: ?>
<div class="table-wrap"><table>
    <thead><tr><th>#</th><th>Purchase Date</th><th>Booked</th><th>Car</th><th>Type</th><th>Distributor</th><th>Quantity</th></tr></thead>
    <tbody>
    <?php foreach ($purchases as $p): ?>
        <tr>
            <td><?= $p['purchase_id'] ?></td>
            <td><?= e($p['purchase_date']) ?></td>
            <td><?= e($p['booked_date']) ?></td>
            <td><?= $p['car_id'] ?> — <?= e($p['car_brand'] . ' ' . $p['car_name']) ?></td>
            <td><?= ucfirst($p['car_type']) ?></td>
            <td><?= e($p['distributor_name'] ?: '—') ?></td>
            <td><?= $p['quantity'] ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php endif; ?>

<h2>Sales History</h2>
<?php if (!$sales): ?>
    <p class="empty">No sales yet.</p>
<?php else: ?>
<div class="table-wrap"><table>
    <thead><tr><th>#</th><th>Sale Date</th><th>Car</th><th>Type</th><th>Customer</th><th>Quantity</th></tr></thead>
    <tbody>
    <?php foreach ($sales as $s): ?>
        <tr>
            <td><?= $s['sale_id'] ?></td>
            <td><?= e($s['sale_date']) ?></td>
            <td><?= $s['car_id'] ?> — <?= e($s['car_brand'] . ' ' . $s['car_name']) ?></td>
            <td><?= ucfirst($s['car_type']) ?></td>
            <td><?= e($s['customer_name']) ?></td>
            <td><?= $s['quantity'] ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php endif;
render_footer();
