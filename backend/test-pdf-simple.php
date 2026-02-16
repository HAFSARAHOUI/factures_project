#!/usr/bin/env php
<?php
/**
 * Test PDF Generation using Artisan
 */

$basePath = __DIR__;

require $basePath.'/vendor/autoload.php';

$app = require_once $basePath.'/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

$status = $kernel->handle(
    $input = new Symfony\Component\Console\Input\ArrayInput([
        'command' => 'tinker',
    ]),
    new Symfony\Component\Console\Output\BufferedOutput
);

// Now test
try {
    $devis = \App\Models\Devis::with(['client', 'user', 'items.product'])->first();
    
    if (!$devis) {
        throw new Exception("No devis found");
    }
    
    echo "Testing devis: " . $devis->numero . "\n";
    
    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.devis', compact('devis'));
    
    echo "PDF created successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
