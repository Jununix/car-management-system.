<?php
declare(strict_types=1);
require __DIR__ . '/../src/helpers.php';

$repo     = db_or_die();
$fuel     = $repo->fuelCars();
$electric = $repo->electricCars();

$inStock = array_sum(array_map(fn(Car $c) => $c->stock, array_merge($fuel, $electric)));

render_header('Home', 'index.php');
?>
<h1>Dashboard</h1>
<section class="stats">
    <div class="stat"><span><?= count($fuel) + count($electric) ?></span>Car models (<?= count($fuel) ?> fuel, <?= count($electric) ?> electric)</div>
    <div class="stat"><span><?= $inStock ?></span>Cars in stock</div>
    <div class="stat"><span><?= $repo->unitsSold() ?></span>Cars sold</div>
</section>

<section class="choices">
    <a class="choice" href="fuel.php"><strong>Fuel Car</strong>Add, display, edit and delete fuel car models</a>
    <a class="choice" href="electric.php"><strong>Electric Car</strong>Add, display, edit and delete electric car models</a>
    <a class="choice" href="buy_sell.php"><strong>Buy &amp; Sell</strong>Buy cars from distributors, sell them to customers, see stock and history</a>
</section>
<?php render_footer();
