<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CategoryController; 
use App\Http\Controllers\BrandController; 
use App\Http\Controllers\StockController; 
use App\Http\Controllers\ProductController;
use App\Http\Controllers\AttributeController;
use App\Http\Controllers\AttributeValueController;
use App\Http\Controllers\DevisController;
use App\Http\Controllers\FactureController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\TvaRateController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\DepotController;
use App\Http\Controllers\GroupeController;
use App\Http\Controllers\LivraisonController;
use App\Http\Controllers\DepenseController;
use App\Http\Controllers\DocTemplateController;
use App\Http\Controllers\TaxeController;
use App\Http\Controllers\VilleController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\UtilisateurController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserPermissionController;
use App\Http\Controllers\CongeController;
use App\Http\Controllers\SalaireController;


// ============ Public Routes (No Authentication) ============
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// ============ Protected Routes (Require Authentication) ============
Route::middleware('auth:sanctum')->group(function () {

    // ---------- Admin Dashboard (Protected by Role) ----------
    Route::middleware(['role:admin'])->group(function () {
        Route::get('/admin/dashboard', [AdminController::class, 'dashboard']);
        // Admin-only user creation endpoint (for GRH Utilisateurs)
        Route::post('/admin/users', [AdminUserController::class, 'store']);
    });

    // ---------- Admin Settings (Multiple Roles) ----------
    Route::middleware(['role:admin|super-admin'])->group(function () {
        Route::get('/admin/settings', [AdminController::class, 'settings']);
    });

    // ---------- Auth Routes ----------
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/my-roles-permissions', [AuthController::class, 'myRolesAndPermissions']);

    // ---------- Company Routes ----------
    Route::apiResource('company', CompanyController::class);
    Route::get('/company/statistics', [CompanyController::class, 'statistics']);
    Route::post('/company/search', [CompanyController::class, 'search']);

    // ---------- Settings Routes ----------
    Route::prefix('settings')->group(function () {
        Route::get('/', [SettingController::class, 'index']);
        Route::post('/update', [SettingController::class, 'update']);
        Route::get('/all', [SettingController::class, 'getAllSettings']);
        Route::get('/user', [SettingController::class, 'getUserSettings']);
        Route::post('/company', [SettingController::class, 'updateCompany']);
        Route::post('/logo', [SettingController::class, 'updateLogo']);
        Route::get('/email', [SettingController::class, 'getEmailSettings']);
        Route::post('/email/update', [SettingController::class, 'updateEmailSettings']);
        Route::post('/email/test', [SettingController::class, 'testEmailConfig']);
        Route::post('/pdf/update', [SettingController::class, 'updatePdfSettings']);
    });

    // ---------- Depot Settings Routes ----------
    Route::apiResource('depots', DepotController::class);

    // ---------- Groupe Settings Routes ----------
    Route::apiResource('groupes', GroupeController::class);

    // ---------- Livraison Settings Routes ----------
    Route::apiResource('livraisons', LivraisonController::class);

    // ---------- Depense Settings Routes ----------
    Route::apiResource('depenses', DepenseController::class);

    // ---------- Document Template Settings Routes ----------
    Route::apiResource('documents', DocTemplateController::class);

    // ---------- Taxe Settings Routes ----------
    Route::apiResource('taxes', TaxeController::class);

    // ---------- Ville Settings Routes ----------
    Route::apiResource('villes', VilleController::class);

    // ---------- Store Settings Routes ----------
    Route::apiResource('stores', StoreController::class);

    // ---------- Page Settings Routes ----------
    Route::apiResource('pages', PageController::class);

    // ---------- HR Management Routes ----------
    Route::apiResource('utilisateurs', UtilisateurController::class);
    Route::apiResource('roles', RoleController::class);
    Route::apiResource('conges', CongeController::class);
    Route::apiResource('salaires', SalaireController::class);

    // ---------- User Permissions Management (GRH) ----------
    Route::middleware(['role:admin'])->group(function () {
        Route::get('/users-permissions', [UserPermissionController::class, 'index']);
        Route::get('/users-permissions/{user}', [UserPermissionController::class, 'show']);
        Route::put('/users-permissions/{user}', [UserPermissionController::class, 'update']);
    });

    // ---------- TVA Rates Routes ----------
    Route::apiResource('tva-rates', TvaRateController::class);
    Route::put('/tva-rates/{id}/set-default', [TvaRateController::class, 'setDefault']);

    // ---------- Article Edit Routes (Protected by Permission) ----------
    Route::group(['middleware' => ['permission:edit articles']], function () {
        Route::get('/articles/{id}/edit', [ArticleController::class, 'edit']);
        Route::put('/articles/{id}', [ArticleController::class, 'update']);
    });

    // ---------- Admin OR Edit-Articles Permission Routes ----------
    Route::group(['middleware' => ['role_or_permission:admin|edit articles']], function () {
        // Accessible by admin OR users with 'edit articles' permission
        // Add your routes here, e.g. dashboards or management endpoints.
    });

    // ---------- Clients Routes ----------
    Route::apiResource('clients', ClientController::class);
    Route::get('/clients/{id}/stats', [ClientController::class, 'stats']);
    Route::get('/clients-export', [ClientController::class, 'export']);

    
    // ---------- Brands Routes ----------
    Route::apiResource('brands', BrandController::class);
    
    // Optional: If you want to get all products belonging to a specific brand
     Route::get('/brands/{id}/products', [BrandController::class, 'getProducts']);


 // ---------- Gestion des Stocks (Nouveau) ----------
  Route::get('/stocks', [StockController::class, 'index']);
  Route::get('/stocks/{id}', [StockController::class, 'show']);
  Route::get('/stocks/{id}/movements', [StockController::class, 'getMovements']);
  Route::post('/stocks', [StockController::class, 'store']); 
  Route::put('/stocks/{id}', [StockController::class, 'update']);
  Route::post('/stocks/adjust', [StockController::class, 'adjust']);


    // Add this section for categories
    Route::apiResource('categories', CategoryController::class);
    
    Route::get('/categories/{id}/products', [CategoryController::class, 'getProducts']);
     Route::get('/categories/tree', [CategoryController::class, 'tree']);
    // =======================================================

    // ---------- Attributes Routes ----------
    Route::apiResource('attributes', AttributeController::class);
    Route::post('/attributes/{id}/values', [AttributeValueController::class, 'store']);
    Route::get('/attributes/{id}/values', [AttributeValueController::class, 'indexByAttribute']);
    Route::put('/attributes/{attributeId}/values/{valueId}', [AttributeValueController::class, 'update']);
    Route::delete('/attributes/{attributeId}/values/{valueId}', [AttributeValueController::class, 'destroy']);
    // =======================================================

    // ---------- Products Routes ----------
      // --- Routes de statistiques et utilitaires (Placées avant pour éviter les conflits d'ID) ---
    Route::get('/products/statistics', [ProductController::class, 'statistics']);
    Route::get('/products/export', [ProductController::class, 'export']);
    Route::get('/products/debug', [ProductController::class, 'debug']);
    Route::post('/products/debug/test-create', [ProductController::class, 'debugCreateTest']);

    // --- Gestion spécifique du stock ---
    Route::put('/products/{id}/stock', [ProductController::class, 'updateStock']);

    // --- Gestion des images additionnelles ---
    Route::post('/products/{id}/images', [ProductController::class, 'addImages']);
    Route::delete('/products/{id}/images/{imageIndex}', [ProductController::class, 'removeImage']);

    // --- CRUD Standard (index, store, show, update, destroy) ---
    Route::apiResource('products', ProductController::class);


    // ---------- Devis Routes ----------
    Route::apiResource('devis', DevisController::class);
    Route::put('/devis/{id}/statut', [DevisController::class, 'updateStatut']);
    Route::post('/devis/{id}/convert-to-facture', [DevisController::class, 'convertToFacture']);
    Route::get('/devis/{id}/pdf', [DevisController::class, 'exportPdf']);
    Route::get('/devis/{id}/pdf/preview', [DevisController::class, 'previewPdf']);
    Route::post('/devis/{id}/signature', [DevisController::class, 'addSignature']);
    Route::post('/devis/{id}/send-email', [DevisController::class, 'sendEmail']);

    // ---------- Factures Routes ----------
    Route::apiResource('factures', FactureController::class);
    
    // DEBUG ROUTE
    Route::get('/factures/{id}/debug', [FactureController::class, 'debugPdf']);
    
    // Statut management
    Route::put('/factures/{id}/statut', [FactureController::class, 'updateStatut']);
    
    // Payment management  
    Route::post('/factures/{id}/payments', [FactureController::class, 'addPayment']);
    Route::get('/factures/{id}/payments', [FactureController::class, 'getPayments']);
    
    // Credit notes
    Route::post('/factures/{id}/credit-note', [FactureController::class, 'createCreditNote']);
    Route::get('/factures/{id}/credit-notes', [FactureController::class, 'getCreditNotes']);
    
    // Invoice settings
    Route::put('/factures/{id}/settings', [FactureController::class, 'updateSettings']);
    
    // Consolidated PDF Routes
    Route::get('/factures/{id}/pdf', [FactureController::class, 'generatePdf']);
    Route::get('/factures/{id}/pdf/preview', [FactureController::class, 'previewPdf']);
    
    // Email sending
    Route::post('/factures/{id}/send-email', [FactureController::class, 'sendEmail']);
    
    // Payment reminders
    Route::post('/factures/{id}/send-reminder', [FactureController::class, 'sendReminder']);
    
    // Statistics
    Route::get('/factures/stats/overview', [FactureController::class, 'getStats']);
    Route::get('/factures/stats/revenue', [FactureController::class, 'getRevenue']);

    // ---------- Avoirs Routes (Credit Notes) ----------
    Route::get('/avoirs', [FactureController::class, 'indexAvoirs']);
    Route::post('/factures/{id}/avoirs', [FactureController::class, 'createAvoir']);
    Route::get('/avoirs/{id}', [FactureController::class, 'showAvoir']);
    Route::get('/avoirs/{id}/pdf', [FactureController::class, 'generateAvoirPdf']);
    Route::get('/factures/{id}/avoirs', [FactureController::class, 'getInvoiceAvoirs']);

    // ---------- PAIEMENTS ROUTES (FULL CRUD) ----------
    // Main CRUD routes for payments
    Route::apiResource('paiements', PaymentController::class);
    
    // Additional payment routes
    Route::get('/paiements/invoice/{invoiceId}', [PaymentController::class, 'getInvoicePayments']);
    Route::get('/paiements/client/{clientId}', [PaymentController::class, 'getClientPayments']);
    Route::get('/paiements/statistics/overview', [PaymentController::class, 'getStatistics']);
    Route::post('/paiements/search', [PaymentController::class, 'search']);
    Route::get('/paiements/export/csv', [PaymentController::class, 'exportCsv']);
    Route::get('/paiements/export/pdf', [PaymentController::class, 'exportPdf']);
    Route::post('/paiements/bulk-delete', [PaymentController::class, 'bulkDelete']);
    
    // Payment status management
    Route::put('/paiements/{id}/status', [PaymentController::class, 'updateStatus']);
    Route::post('/paiements/{id}/confirm', [PaymentController::class, 'confirmPayment']);
    Route::post('/paiements/{id}/cancel', [PaymentController::class, 'cancelPayment']);
    
    // Email routes for payments
    Route::post('/paiements/send-receipt', [PaymentController::class, 'sendReceiptEmail']);
    Route::post('/paiements/send-reminder', [PaymentController::class, 'sendReminder']);
    Route::get('/paiements/{id}/email-data', [PaymentController::class, 'getPaymentEmailData']);
    Route::get('/paiements/{id}/email-history', [PaymentController::class, 'getEmailHistory']);
    
    // Payment receipt
    Route::get('/paiements/{id}/receipt', [PaymentController::class, 'getReceipt']);
    Route::get('/paiements/{id}/receipt/pdf', [PaymentController::class, 'downloadReceiptPdf']);
    // PDF generation route
    Route::get('/paiements/{id}/pdf', [PaymentController::class, 'generatePdf']);
    // Payment analytics
    Route::get('/paiements/analytics/monthly', [PaymentController::class, 'getMonthlyAnalytics']);
    Route::get('/paiements/analytics/methods', [PaymentController::class, 'getPaymentMethodsAnalytics']);
    Route::get('/paiements/analytics/clients', [PaymentController::class, 'getTopClientsAnalytics']);

    // ---------- Export Routes ----------
    Route::get('/export/factures', [FactureController::class, 'exportFactures']);
    Route::get('/export/paiements', [FactureController::class, 'exportPaiements']);
    Route::get('/export/avoirs', [FactureController::class, 'exportAvoirs']);
    
    // ---------- Reports Routes ----------
    Route::prefix('reports')->group(function () {
        Route::get('/dashboard', [ReportsController::class, 'dashboard']);
        Route::get('/database-info', [ReportsController::class, 'databaseInfo']);
        Route::post('/export', [ReportsController::class, 'export']);
        Route::post('/export-database', [ReportsController::class, 'exportDatabase']);
        Route::post('/accounting-export', [ReportsController::class, 'accountingExport']);
        
        // Payment reports
        Route::get('/payments-summary', [PaymentController::class, 'getPaymentSummaryReport']);
        Route::get('/payments-by-method', [PaymentController::class, 'getPaymentsByMethodReport']);
        Route::get('/payments-by-client', [PaymentController::class, 'getPaymentsByClientReport']);
        Route::get('/outstanding-payments', [PaymentController::class, 'getOutstandingPaymentsReport']);
    });
});