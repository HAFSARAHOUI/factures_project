<?php
/**
 * Test PDF Generation for Devis (Quotes)
 */

require __DIR__.'/vendor/autoload.php';
require __DIR__.'/bootstrap/app.php';

use App\Models\Devis;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;

try {
    // Get application
    $app = require_once __DIR__.'/bootstrap/app.php';
    $kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
    
    // Find a test devis
    $devis = Devis::with(['client', 'user', 'items.product'])
        ->first();
    
    if (!$devis) {
        echo "❌ No devis found in database\n";
        exit(1);
    }
    
    echo "✓ Found Devis: {$devis->numero}\n";
    $clientName = isset($devis->client) ? $devis->client->raison_sociale : 'N/A';
    echo "✓ Client: {$clientName}\n";
    
    // Try to generate PDF
    try {
        $pdf = Pdf::loadView('pdf.devis', compact('devis'));
        $pdf->setPaper('a4');
        
        echo "✓ PDF generated successfully\n";
        
        // Save to a test location
        $testPath = __DIR__.'/storage/app/test-pdf-' . time() . '.pdf';
        $pdf->save($testPath);
        
        echo "✓ PDF saved to: {$testPath}\n";
        echo "✓ PDF file size: " . filesize($testPath) . " bytes\n";
        echo "\n✅ PDF GENERATION WORKS!\n";
        
    } catch (Exception $e) {
        echo "❌ PDF Generation Error:\n";
        echo "Error: " . $e->getMessage() . "\n";
        echo "File: " . $e->getFile() . "\n";
        echo "Line: " . $e->getLine() . "\n";
        exit(1);
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
