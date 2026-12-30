<?php
/**
 * Uji checkout bersamaan. MENGHAPUS ISI DATABASE TUJUAN (migrate:fresh),
 * karena itu hanya mau jalan pada database yang namanya berakhiran "_test" atau file SQLite sementara.
 *
 *   APP_ENV=testing DB_CONNECTION=mysql DB_DATABASE=xxx_test DB_USERNAME=.. DB_PASSWORD=.. php tests/manual/concurrency_check.php
 *   APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=/tmp/x_test.sqlite php tests/manual/concurrency_check.php
 */
require __DIR__ . '/../../vendor/autoload.php';

$db = (string) getenv('DB_DATABASE');
if (getenv('APP_ENV') !== 'testing' || ! preg_match('#_test(\.sqlite)?$#', $db) || is_file(__DIR__ . '/../../bootstrap/cache/config.php')) {
    exit("Ditolak: butuh APP_ENV=testing, DB_DATABASE berakhiran _test, dan tanpa config cache.\n");
}
putenv('CACHE_STORE=array');
putenv('SESSION_DRIVER=array');

function boot(): Illuminate\Foundation\Application
{
    $app = require __DIR__ . '/../../bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

    return $app;
}

const BUYERS = 25;
const STOCK = 7;

if (($argv[1] ?? '') === 'buy') {
    [, , $product, $start, $i] = $argv;
    $app = boot();
    Illuminate\Support\Facades\DB::connection()->getPdo();
    if (microtime(true) >= (float) $start) {
        exit("TERLAMBAT"); // tidak serentak: hasil ronde tidak sah
    }
    time_sleep_until((float) $start);
    $request = Illuminate\Http\Request::create('/umkm/order', 'POST', [
        'customer_name' => "B$i", 'customer_phone' => '1', 'shipping_address' => 'x',
        'product_id' => $product, 'quantity' => 1,
    ], [], [], ['REMOTE_ADDR' => "10.0.0.$i"]);
    $response = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request);
    echo str_starts_with((string) $response->headers->get('Location'), 'https://wa.me/') ? 'OK'
        : ($response->getStatusCode() === 302 ? 'DITOLAK' : 'ERROR' . $response->getStatusCode());
    exit;
}

if (str_ends_with($db, '.sqlite')) {
    touch($db);
}
boot();
Illuminate\Support\Facades\Artisan::call('migrate:fresh', ['--force' => true]);
$category = App\Models\UmkmCategory::create(['name' => 'K', 'slug' => 'k']);

$bad = 0;
for ($round = 1; $round <= 5; $round++) {
    $product = App\Models\UmkmProduct::create(['category_id' => $category->id, 'name' => 'P', 'slug' => "p$round", 'price' => 1, 'stock' => STOCK]);
    $start = microtime(true) + 20; // beri waktu semua proses selesai boot
    $procs = $pipes = [];
    for ($i = 1; $i <= BUYERS; $i++) {
        $procs[$i] = proc_open([PHP_BINARY, __FILE__, 'buy', $product->id, $start, $i], [1 => ['pipe', 'w']], $pipes[$i]);
    }
    $results = [];
    foreach ($procs as $i => $proc) {
        $results[] = stream_get_contents($pipes[$i][1]);
        proc_close($proc);
    }
    $count = array_count_values($results);
    $stock = (int) $product->fresh()->stock;
    $sold = (int) App\Models\UmkmOrderItem::where('product_id', $product->id)->sum('quantity');
    $pass = ($count['OK'] ?? 0) === STOCK && $sold === STOCK && $stock === 0 && ($count['DITOLAK'] ?? 0) === BUYERS - STOCK;
    $bad += $pass ? 0 : 1;
    echo "Ronde $round: " . json_encode($count) . " stok=$stock terjual=$sold " . ($pass ? 'LULUS' : 'GAGAL') . "\n";
}
exit($bad ? 1 : 0);
