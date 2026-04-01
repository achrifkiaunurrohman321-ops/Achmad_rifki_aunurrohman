<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
echo "resource_path('views') = " . resource_path('views') . "\n";
echo "config view paths:\n";
print_r(config('view.paths'));
echo "view admin.home exists? " . (view()->exists('admin.home') ? "FOUND\n" : "NOT FOUND\n");
echo "physical file exists? ";
echo file_exists(resource_path('views') . '/admin/home.blade.php') ? "yes\n" : "no\n";
