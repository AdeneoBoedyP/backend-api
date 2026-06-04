<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$products = DB::table('products')->whereIn('merchant_id', ['5adcab75-c594-4ad0-bd0d-9ae9b1b9f345', 'ffc8081c-6b74-4d82-b4c8-92128cd5b495'])->get();
foreach ($products as $p) {
    echo "ID: " . $p->id . "\n";
    echo "Name: " . $p->nama_produk . "\n";
    echo "Image length: " . strlen($p->image_url ?? '') . "\n";
    echo "Image URL: " . substr($p->image_url ?? '', 0, 100) . "\n";
    echo "---------------------------\n";
}
