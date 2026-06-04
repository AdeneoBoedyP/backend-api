<?php

use App\Http\Controllers\Api\MerchantController;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$user = User::where('role', 'user')->first();
if (! $user) {
    echo "USER NOT FOUND\n";
    exit(1);
}

$controller = app(MerchantController::class);
try {
    foreach (['laundry', 'catering'] as $type) {
        $request = Request::create('/api/user_merchants', 'GET', [
            'type' => $type,
            'summary' => '1',
        ]);
        $request->setUserResolver(fn () => $user);

        $res = $controller->index($request);
        echo strtoupper($type)."\n";
        echo 'STATUS CODE: '.$res->getStatusCode()."\n";
        $data = json_decode($res->getContent(), true);
        if (isset($data['data'])) {
            foreach ($data['data'] as $m) {
                $image = $m['imageUrl'] ?? $m['image_url'] ?? '';
                $menuItems = $m['menuItems'] ?? $m['menu_items'] ?? [];
                echo 'Merchant: '.$m['name']."\n";
                echo 'Image URL: '.substr($image, 0, 50)."...\n";
                echo 'Menu Items Count: '.count($menuItems)."\n";
                foreach ($menuItems as $item) {
                    $productImage = $item['imageUrl'] ?? $item['image_url'] ?? '';
                    echo '  - Product: '.$item['name']."\n";
                    echo '    Product Image: '.substr($productImage, 0, 50)."...\n";
                }
                echo "---------------------------\n";
            }
        } else {
            echo 'Response: '.$res->getContent()."\n";
        }
    }
} catch (Throwable $e) {
    echo 'ERROR: '.$e->getMessage()."\n";
    echo $e->getTraceAsString()."\n";
}
