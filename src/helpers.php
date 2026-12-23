<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/CarRepository.php';

function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function redirect(string $to): never
{
    header("Location: $to");
    exit;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}

function verify_csrf(): void
{
    $expected = $_SESSION['csrf'] ?? '';
    if ($expected === '' || !hash_equals($expected, (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Invalid form token. Go back and try again.');
    }
}

function input(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

function positive_int(string $value): ?int
{
    if (!is_numeric($value)) {
        return null;
    }
    $n = (int) floor((float) $value);
    return $n > 0 ? $n : null;
}

function positive_number(string $value): ?float
{
    if (!is_numeric($value)) {
        return null;
    }
    $n = round((float) $value, 1);
    return $n > 0 ? $n : null;
}

function valid_date(string $value): ?string
{
    $d = DateTime::createFromFormat('!Y-m-d', $value);
    return $d && $d->format('Y-m-d') === $value ? $value : null;
}

function old(string $key, mixed $default = ''): string
{
    return e($_SESSION['old'][$key] ?? $default);
}

function remember_input(): void
{
    $_SESSION['old'] = array_diff_key($_POST, ['csrf' => 1]);
}

function forget_input(): void
{
    unset($_SESSION['old']);
}

function render_header(string $title, string $active): void
{
    $nav = ['index.php' => 'Home', 'fuel.php' => 'Fuel Car', 'electric.php' => 'Electric Car', 'buy_sell.php' => 'Buy & Sell'];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Car Management System</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php">Car Management System</a>
    <nav>
        <?php foreach ($nav as $href => $label): ?>
            <a href="<?= $href ?>" class="<?= $href === $active ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
</header>
<main>
    <?php foreach (take_flashes() as $f): ?>
        <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach;
}

function render_footer(): void
{
    unset($_SESSION['old']);
    echo "</main>\n</body>\n</html>\n";
}

function db_or_die(): CarRepository
{
    try {
        return new CarRepository();
    } catch (PDOException $e) {
        http_response_code(500);
        exit('<p style="font-family:sans-serif">Could not connect to MySQL. Check <code>config.php</code> and that '
            . '<code>database/schema.sql</code> has been imported.<br><small>' . e($e->getMessage()) . '</small></p>');
    }
}
