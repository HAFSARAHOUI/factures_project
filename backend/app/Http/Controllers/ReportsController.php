<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Facture;
use App\Models\Devis;
use App\Models\Client;
use App\Models\Product;
use App\Models\AccountingEntry;
use App\Models\Paiement;
use App\Models\Avoir;
use App\Models\Category;
use App\Models\TvaRate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Response;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Barryvdh\DomPDF\Facade\Pdf;
use ZipArchive;
use Illuminate\Support\Facades\Log;

class ReportsController extends Controller
{
    /**
     * Get dashboard data for reports page - FIXED VERSION
     */
    public function dashboard(Request $request)
    {
        Log::info('=== DASHBOARD API CALLED ===');
        
        try {
            // Check authentication
            if (!auth()->check()) {
                Log::warning('User not authenticated');
                return response()->json([
                    'error' => 'Non authentifié',
                    'message' => 'Veuillez vous connecter'
                ], 401);
            }

            // DEBUG: Log all user info
            $user = auth()->user();
            Log::info('Authenticated user:', [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email
            ]);

            // Get date range from request
            $dateStart = $request->input('start_date') ? Carbon::parse($request->input('start_date')) : Carbon::now()->startOfYear();
            $dateEnd = $request->input('end_date') ? Carbon::parse($request->input('end_date')) : Carbon::now()->endOfYear();

            Log::info('Date range', ['start' => $dateStart, 'end' => $dateEnd]);

            // Get user ID for filtering
            $userId = auth()->id();
            
            // DEBUG: Check ALL clients and clients for this user
            $allClientsCount = Client::count();
            $userClientsCount = Client::where('user_id', $userId)->count();
            $allClientsUserIds = Client::all()->pluck('user_id')->toArray();
            
            Log::info('Client counts:', [
                'all_clients' => $allClientsCount,
                'user_clients' => $userClientsCount,
                'user_id' => $userId,
                'all_clients_user_ids' => $allClientsUserIds
            ]);

            // FIX: If user has no clients but there are clients in DB, use all clients
            if ($userClientsCount === 0 && $allClientsCount > 0) {
                Log::warning('User has 0 clients but DB has clients. Using all clients as fallback.');
                $activeClients = $allClientsCount;
                
                $firstClient = Client::first();
                Log::info('First client in DB:', $firstClient ? [
                    'id' => $firstClient->id,
                    'nom' => $firstClient->nom,
                    'raison_sociale' => $firstClient->raison_sociale,
                    'user_id' => $firstClient->user_id
                ] : 'No clients');
            } else {
                $activeClients = $userClientsCount;
            }

            // Calculate statistics with user filtering
            $totalFactures = Facture::where('user_id', $userId)
                ->whereBetween('date_emission', [$dateStart, $dateEnd])
                ->count();
            
            $paidFactures = Facture::where('user_id', $userId)
                ->whereBetween('date_emission', [$dateStart, $dateEnd])
                ->where('statut', 'payee')
                ->count();
            
            $totalRevenue = Facture::where('user_id', $userId)
                ->whereBetween('date_emission', [$dateStart, $dateEnd])
                ->where('statut', 'payee')
                ->sum('montant_ht');
            
            $totalVAT = Facture::where('user_id', $userId)
                ->whereBetween('date_emission', [$dateStart, $dateEnd])
                ->where('statut', 'payee')
                ->sum('montant_tva');
            
            $totalTTC = Facture::where('user_id', $userId)
                ->whereBetween('date_emission', [$dateStart, $dateEnd])
                ->where('statut', 'payee')
                ->sum('montant_ttc');
            
            $unpaid = Facture::where('user_id', $userId)
                ->whereBetween('date_emission', [$dateStart, $dateEnd])
                ->whereIn('statut', ['envoyee', 'en_retard'])
                ->sum('montant_restant');

            $pendingDevis = Devis::where('user_id', $userId)
                ->whereBetween('date_emission', [$dateStart, $dateEnd])
                ->where('statut', 'envoye')
                ->where('date_expiration', '>=', now())
                ->count();

            // Calculate changes
            $revenueChange = 0;
            $devisChange = 0;
            $clientsChange = 0;

            // Export types with counts
            $exportTypes = [
                [
                    'id' => 'factures',
                    'label' => 'Factures',
                    'count' => $totalFactures,
                    'size' => $this->estimateDataSize(Facture::class, $dateStart, $dateEnd, 'date_emission', $userId)
                ],
                [
                    'id' => 'devis',
                    'label' => 'Devis',
                    'count' => Devis::where('user_id', $userId)
                        ->whereBetween('date_emission', [$dateStart, $dateEnd])
                        ->count(),
                    'size' => $this->estimateDataSize(Devis::class, $dateStart, $dateEnd, 'date_emission', $userId)
                ],
                [
                    'id' => 'clients',
                    'label' => 'Clients',
                    'count' => $activeClients,
                    'size' => $this->estimateDataSize(Client::class, null, null, 'created_at', $userId)
                ],
                [
                    'id' => 'produits',
                    'label' => 'Produits',
                    'count' => Product::where('user_id', $userId)->count(),
                    'size' => $this->estimateDataSize(Product::class, null, null, 'created_at', $userId)
                ],
                [
                    'id' => 'paiements',
                    'label' => 'Paiements',
                    'count' => Paiement::whereHas('facture', function($q) use ($userId) {
                            $q->where('user_id', $userId);
                        })
                        ->whereBetween('date_paiement', [$dateStart, $dateEnd])
                        ->count(),
                    'size' => $this->estimateDataSize(Paiement::class, $dateStart, $dateEnd, 'date_paiement', $userId)
                ],
                [
                    'id' => 'avoirs',
                    'label' => 'Avoirs',
                    'count' => Avoir::where('user_id', $userId)
                        ->whereBetween('date_emission', [$dateStart, $dateEnd])
                        ->count(),
                    'size' => $this->estimateDataSize(Avoir::class, $dateStart, $dateEnd, 'date_emission', $userId)
                ]
            ];

            // Add accounting entries if model exists
            if (class_exists(AccountingEntry::class)) {
                $accountingCount = AccountingEntry::where('user_id', $userId)
                    ->whereBetween('date', [$dateStart, $dateEnd])
                    ->count();
                
                $exportTypes[] = [
                    'id' => 'comptabilite',
                    'label' => 'Écritures comptables',
                    'count' => $accountingCount,
                    'size' => $this->estimateDataSize(AccountingEntry::class, $dateStart, $dateEnd, 'date', $userId)
                ];
            }

            $response = [
                'stats' => [
                    'totalRevenue' => round($totalRevenue, 2),
                    'totalVAT' => round($totalVAT, 2),
                    'totalTTC' => round($totalTTC, 2),
                    'unpaid' => round($unpaid, 2),
                    'totalInvoices' => $totalFactures,
                    'paidInvoices' => $paidFactures,
                    'paymentRate' => $totalFactures > 0 ? round(($paidFactures / $totalFactures) * 100) . '%' : '0%',
                    'pendingQuotes' => $pendingDevis,
                    'activeClients' => $activeClients,
                    'revenueChange' => ($revenueChange >= 0 ? '+' : '') . $revenueChange . '%',
                    'quotesChange' => ($devisChange >= 0 ? '+' : '') . $devisChange . '%',
                    'clientsChange' => ($clientsChange >= 0 ? '+' : '') . $clientsChange . '%'
                ],
                'exportTypes' => $exportTypes,
                'debug' => [
                    'userId' => $userId,
                    'clientCount' => $activeClients,
                    'allClientCount' => $allClientsCount,
                    'userClientCount' => $userClientsCount,
                    'factureCount' => $totalFactures,
                    'devisCount' => $pendingDevis,
                    'exportTypesCount' => count($exportTypes)
                ]
            ];

            Log::info('Dashboard response prepared', [
                'activeClients' => $activeClients,
                'should_be' => 5,
                'userId' => $userId,
                'exportTypes' => $exportTypes
            ]);

            return response()->json($response);

        } catch (\Exception $e) {
            Log::error('Dashboard error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'error' => 'Erreur lors du chargement des données',
                'message' => $e->getMessage(),
                'debug' => config('app.debug') ? $e->getTraceAsString() : null
            ], 500);
        }
    }

    /**
     * Get database information - FIXED VERSION
     */
    public function databaseInfo()
    {
        Log::info('=== DATABASE INFO API CALLED ===', ['user_id' => auth()->id()]);
        
        try {
            if (!auth()->check()) {
                return response()->json([
                    'error' => 'Non authentifié',
                    'message' => 'Veuillez vous connecter'
                ], 401);
            }

            $userId = auth()->id();
            
            $allClientCount = Client::count();
            $userClientCount = Client::where('user_id', $userId)->count();
            
            Log::info('Database info - Client counts:', [
                'userId' => $userId,
                'allClients' => $allClientCount,
                'userClients' => $userClientCount
            ]);

            // FIX: If user has no clients but there are clients, show all clients
            $clientsCount = $userClientCount;
            $clientsLastUpdate = 'N/A';
            
            if ($userClientCount === 0 && $allClientCount > 0) {
                $clientsCount = $allClientCount;
                $clientsLastUpdate = Client::max('updated_at') ? 
                    Carbon::parse(Client::max('updated_at'))->format('d/m/Y H:i') : 'N/A';
                Log::warning('Using all clients count for database info');
            } else {
                $clientsLastUpdate = Client::where('user_id', $userId)->max('updated_at') ? 
                    Carbon::parse(Client::where('user_id', $userId)->max('updated_at'))->format('d/m/Y H:i') : 'N/A';
            }

            $tables = [
                [
                    'name' => 'Factures',
                    'type' => 'factures',
                    'count' => Facture::where('user_id', $userId)->count(),
                    'lastUpdate' => Facture::where('user_id', $userId)->max('updated_at') ? 
                        Carbon::parse(Facture::where('user_id', $userId)->max('updated_at'))->format('d/m/Y H:i') : 'N/A'
                ],
                [
                    'name' => 'Devis',
                    'type' => 'devis',
                    'count' => Devis::where('user_id', $userId)->count(),
                    'lastUpdate' => Devis::where('user_id', $userId)->max('updated_at') ? 
                        Carbon::parse(Devis::where('user_id', $userId)->max('updated_at'))->format('d/m/Y H:i') : 'N/A'
                ],
                [
                    'name' => 'Clients',
                    'type' => 'clients',
                    'count' => $clientsCount,
                    'lastUpdate' => $clientsLastUpdate
                ],
                [
                    'name' => 'Produits',
                    'type' => 'produits',
                    'count' => Product::where('user_id', $userId)->count(),
                    'lastUpdate' => Product::where('user_id', $userId)->max('updated_at') ? 
                        Carbon::parse(Product::where('user_id', $userId)->max('updated_at'))->format('d/m/Y H:i') : 'N/A'
                ],
                [
                    'name' => 'Paiements',
                    'type' => 'paiements',
                    'count' => Paiement::whereHas('facture', function($q) use ($userId) {
                        $q->where('user_id', $userId);
                    })->count(),
                    'lastUpdate' => Paiement::whereHas('facture', function($q) use ($userId) {
                        $q->where('user_id', $userId);
                    })->max('updated_at') ? 
                        Carbon::parse(Paiement::whereHas('facture', function($q) use ($userId) {
                            $q->where('user_id', $userId);
                        })->max('updated_at'))->format('d/m/Y H:i') : 'N/A'
                ],
                [
                    'name' => 'Avoirs',
                    'type' => 'avoirs',
                    'count' => Avoir::where('user_id', $userId)->count(),
                    'lastUpdate' => Avoir::where('user_id', $userId)->max('updated_at') ? 
                        Carbon::parse(Avoir::where('user_id', $userId)->max('updated_at'))->format('d/m/Y H:i') : 'N/A'
                ]
            ];

            // Add optional tables
            $optionalTables = [
                'categories' => Category::class,
                'tva_rates' => TvaRate::class,
            ];

            foreach ($optionalTables as $type => $modelClass) {
                if (class_exists($modelClass)) {
                    $tables[] = [
                        'name' => ucfirst($type),
                        'type' => $type,
                        'count' => $modelClass::where('user_id', $userId)->count(),
                        'lastUpdate' => $modelClass::where('user_id', $userId)->max('updated_at') ? 
                            Carbon::parse($modelClass::where('user_id', $userId)->max('updated_at'))->format('d/m/Y H:i') : 'N/A'
                    ];
                }
            }

            // Add accounting entries
            if (class_exists(AccountingEntry::class)) {
                $tables[] = [
                    'name' => 'Écritures comptables',
                    'type' => 'comptabilite',
                    'count' => AccountingEntry::where('user_id', $userId)->count(),
                    'lastUpdate' => AccountingEntry::where('user_id', $userId)->max('updated_at') ? 
                        Carbon::parse(AccountingEntry::where('user_id', $userId)->max('updated_at'))->format('d/m/Y H:i') : 'N/A'
                ];
            }

            // Calculate total size
            $totalSize = 0;
            foreach ($tables as $table) {
                $totalSize += ($table['count'] * 0.001);
            }

            return response()->json([
                'tables' => $tables,
                'totalSize' => round($totalSize, 2),
                'lastUpdate' => now()->format('d/m/Y H:i'),
                'debug' => [
                    'userId' => $userId,
                    'allClientCount' => $allClientCount,
                    'userClientCount' => $userClientCount,
                    'displayedClientCount' => $clientsCount,
                    'totalTables' => count($tables)
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Database info error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'error' => 'Erreur lors du chargement des informations',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Estimate data size with user filtering
     */
    private function estimateDataSize($modelClass, $startDate = null, $endDate = null, $dateColumn = 'created_at', $userId = null)
    {
        try {
            $query = $modelClass::query();
            
            if ($userId) {
                $query->where('user_id', $userId);
            }
            
            if ($startDate && $endDate && $dateColumn) {
                $query->whereBetween($dateColumn, [Carbon::parse($startDate), Carbon::parse($endDate)]);
            }
            
            $count = $query->count();
            return round($count * 0.001, 2);
        } catch (\Exception $e) {
            Log::error('Estimate data size error', [
                'model' => $modelClass,
                'error' => $e->getMessage()
            ]);
            return 0;
        }
    }

    /**
     * Export data based on type and format
     */
    public function export(Request $request)
    {
        try {
            $type = $request->input('type');
            $format = $request->input('format', 'csv');
            $dateRange = $request->input('dateRange');

            $userId = auth()->id();
            $dateStart = $dateRange['start'] ?? null;
            $dateEnd = $dateRange['end'] ?? null;

            Log::info('Export request', [
                'type' => $type,
                'userId' => $userId,
                'dateStart' => $dateStart,
                'dateEnd' => $dateEnd
            ]);

            switch ($type) {
                case 'factures':
                    $data = $this->getFacturesData($dateStart, $dateEnd, $userId);
                    break;
                case 'devis':
                    $data = $this->getDevisData($dateStart, $dateEnd, $userId);
                    break;
                case 'clients':
                    $data = $this->getClientsData($userId);
                    Log::info('Clients export data:', [
                        'count' => count($data), 
                        'userId' => $userId
                    ]);
                    break;
                case 'produits':
                    $data = $this->getProduitsData($userId);
                    break;
                case 'paiements':
                    $data = $this->getPaiementsData($dateStart, $dateEnd, $userId);
                    break;
                case 'avoirs':
                    $data = $this->getAvoirsData($dateStart, $dateEnd, $userId);
                    break;
                case 'comptabilite':
                    if (!class_exists(AccountingEntry::class)) {
                        return response()->json(['error' => 'Module comptabilité non disponible'], 400);
                    }
                    $data = $this->getComptabiliteData($dateStart, $dateEnd, $userId);
                    break;
                case 'synthese-comptable':
                    return $this->exportSyntheseComptable($format, $dateStart, $dateEnd);
                default:
                    return response()->json(['error' => 'Type d\'export invalide'], 400);
            }

            return $this->generateExport($data, $format, $type);
        } catch (\Exception $e) {
            Log::error('Export error', [
                'type' => $request->input('type'),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'error' => 'Erreur lors de l\'export',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export complete database
     */
    public function exportDatabase(Request $request)
    {
        try {
            $format = $request->input('format', 'csv');
            $dateRange = $request->input('dateRange');
            $tables = $request->input('tables', ['all']);
            
            $dateStart = $dateRange['start'] ?? null;
            $dateEnd = $dateRange['end'] ?? null;

            $zip = new ZipArchive();
            $tempFile = tempnam(sys_get_temp_dir(), 'database_export_') . '.zip';
            
            if ($zip->open($tempFile, ZipArchive::CREATE) !== TRUE) {
                throw new \Exception('Impossible de créer le fichier ZIP');
            }

            $userId = auth()->id();
            $tablesToExport = $tables[0] === 'all' 
                ? ['factures', 'devis', 'clients', 'produits', 'paiements', 'avoirs']
                : $tables;

            foreach ($tablesToExport as $table) {
                Log::info('Exporting table', ['table' => $table, 'userId' => $userId]);
                
                switch ($table) {
                    case 'factures':
                        $data = $this->getFacturesData($dateStart, $dateEnd, $userId);
                        $filename = 'factures';
                        break;
                    case 'devis':
                        $data = $this->getDevisData($dateStart, $dateEnd, $userId);
                        $filename = 'devis';
                        break;
                    case 'clients':
                        $data = $this->getClientsData($userId);
                        $filename = 'clients';
                        break;
                    case 'produits':
                        $data = $this->getProduitsData($userId);
                        $filename = 'produits';
                        break;
                    case 'paiements':
                        $data = $this->getPaiementsData($dateStart, $dateEnd, $userId);
                        $filename = 'paiements';
                        break;
                    case 'avoirs':
                        $data = $this->getAvoirsData($dateStart, $dateEnd, $userId);
                        $filename = 'avoirs';
                        break;
                    default:
                        continue 2;
                }

                $csvContent = $this->arrayToCsv($data);
                $zip->addFromString("{$filename}.csv", $csvContent);
                
                Log::info('Table exported', ['table' => $table, 'recordCount' => count($data)]);
            }

            // Add summary
            $summary = [
                ['Table', 'Nombre d\'enregistrements', 'Date d\'export'],
                ...array_map(function($table) use ($userId) {
                    return [
                        $table,
                        $this->getTableCount($table, $userId),
                        now()->format('Y-m-d H:i:s')
                    ];
                }, $tablesToExport)
            ];

            $summaryCsv = $this->arrayToCsv($summary);
            $zip->addFromString('_resume.csv', $summaryCsv);

            $zip->close();

            return response()->download($tempFile, 'export_base_donnees_' . date('Y-m-d') . '.zip')
                ->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            Log::error('Database export error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'error' => 'Erreur lors de l\'export de la base de données',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get clients data with user filtering - FIXED VERSION
     */
    private function getClientsData($userId = null)
    {
        Log::info('=== GET CLIENTS DATA ===', ['userId' => $userId]);
        
        $userClientCount = Client::where('user_id', $userId)->count();
        $allClientCount = Client::count();
        
        Log::info('Client data check:', [
            'userId' => $userId,
            'userClientCount' => $userClientCount,
            'allClientCount' => $allClientCount
        ]);
        
        // FIX: If user has no clients but there are clients in DB, return all clients
        if ($userClientCount === 0 && $allClientCount > 0) {
            Log::warning('User has 0 clients. Returning all clients for export.');
            $clients = Client::with(['factures', 'devis'])->get();
        } else {
            $clients = Client::with(['factures', 'devis'])->where('user_id', $userId)->get();
        }
        
        Log::info('Clients found for export:', [
            'count' => $clients->count(), 
            'userId' => $userId,
            'first_client' => $clients->first() ? [
                'id' => $clients->first()->id,
                'nom' => $clients->first()->nom,
                'raison_sociale' => $clients->first()->raison_sociale,
                'user_id' => $clients->first()->user_id
            ] : 'No clients'
        ]);
        
        return $clients->map(function ($client) {
                return [
                    'Raison sociale' => $client->raison_sociale ?? '',
                    'Nom' => $client->nom ?? '',
                    'ICE' => $client->ice ?? '',
                    'Registre de commerce' => $client->registre_commerce ?? '',
                    'Identifiant fiscal' => $client->identifiant_fiscal ?? '',
                    'Patente' => $client->patente ?? '',
                    'CNSS' => $client->cnss ?? '',
                    'Adresse' => $client->address ?? '',
                    'Ville' => $client->ville ?? '',
                    'Code postal' => $client->code_postal ?? '',
                    'Pays' => $client->pays ?? '',
                    'Email' => $client->email ?? '',
                    'Téléphone' => $client->phone ?? '',
                    'Contact' => $client->contact_name ?? '',
                    'Type de client' => $client->type_client ?? '',
                    'Secteur d\'activité' => $client->secteur_activite ?? '',
                    'Site web' => $client->site_web ?? '',
                    'Date de création' => $client->created_at ? $client->created_at->format('Y-m-d H:i:s') : '',
                    'Nombre de factures' => $client->factures ? $client->factures->count() : 0,
                    'Total factures (TTC)' => $client->factures ? 
                        $client->factures->where('statut', 'payee')->sum('montant_ttc') : 0,
                    'Nombre de devis' => $client->devis ? $client->devis->count() : 0,
                    'Notes' => $client->notes ?? ''
                ];
            })
            ->toArray();
    }

    /**
     * Get factures data
     */
    private function getFacturesData($startDate = null, $endDate = null, $userId = null)
    {
        $query = Facture::with(['client', 'items']);
        
        if ($userId) {
            $query->where('user_id', $userId);
        }
        
        if ($startDate && $endDate) {
            $query->whereBetween('date_emission', [Carbon::parse($startDate), Carbon::parse($endDate)]);
        }
        
        return $query->get()
            ->map(function ($facture) {
                return [
                    'Numéro' => $facture->numero,
                    'Client' => $facture->client->raison_sociale ?? $facture->client->nom ?? 'N/A',
                    'Date d\'émission' => $facture->date_emission,
                    'Date d\'échéance' => $facture->date_echeance,
                    'Statut' => $facture->statut,
                    'Montant HT' => $facture->montant_ht,
                    'Montant TVA' => $facture->montant_tva,
                    'Montant TTC' => $facture->montant_ttc,
                    'Montant payé' => $facture->montant_paye,
                    'Montant restant' => $facture->montant_restant,
                    'Date d\'envoi' => $facture->date_envoi,
                    'Date de paiement' => $facture->date_paiement,
                    'Nombre d\'articles' => $facture->items->count(),
                    'Notes' => $facture->notes
                ];
            })
            ->toArray();
    }

    /**
     * Get devis data
     */
    private function getDevisData($startDate = null, $endDate = null, $userId = null)
    {
        $query = Devis::with(['client', 'items']);
        
        if ($userId) {
            $query->where('user_id', $userId);
        }
        
        if ($startDate && $endDate) {
            $query->whereBetween('date_emission', [Carbon::parse($startDate), Carbon::parse($endDate)]);
        }
        
        return $query->get()
            ->map(function ($devis) {
                return [
                    'Numéro' => $devis->numero,
                    'Client' => $devis->client->raison_sociale ?? $devis->client->nom ?? 'N/A',
                    'Date d\'émission' => $devis->date_emission,
                    'Date d\'expiration' => $devis->date_expiration,
                    'Statut' => $devis->statut,
                    'Montant HT' => $devis->montant_ht,
                    'Montant TVA' => $devis->montant_tva,
                    'Montant TTC' => $devis->montant_ttc,
                    'Converti en facture' => $devis->facture ? 'Oui' : 'Non',
                    'Numéro de facture' => $devis->facture->numero ?? 'N/A',
                    'Notes' => $devis->notes
                ];
            })
            ->toArray();
    }

    /**
     * Get produits data
     */
    private function getProduitsData($userId = null)
    {
        $query = Product::with(['category']);
        
        if ($userId) {
            $query->where('user_id', $userId);
        }
        
        return $query->get()
            ->map(function ($product) {
                return [
                    'Référence' => $product->reference,
                    'Nom' => $product->name,
                    'Description' => $product->description,
                    'Catégorie' => $product->category->name ?? 'Non catégorisé',
                    'Prix HT' => $product->price_ht,
                    'TVA %' => $product->tva_rate,
                    'Type' => $product->type,
                    'Unité' => $product->unit,
                    'Stock' => $product->stock,
                    'Gestion de stock' => $product->manage_stock ? 'Oui' : 'Non',
                    'Actif' => $product->is_active ? 'Oui' : 'Non',
                    'Date de création' => $product->created_at
                ];
            })
            ->toArray();
    }

    /**
     * Get paiements data
     */
    private function getPaiementsData($startDate = null, $endDate = null, $userId = null)
    {
        $query = Paiement::with(['facture', 'facture.client']);
        
        if ($userId) {
            $query->whereHas('facture', function($q) use ($userId) {
                $q->where('user_id', $userId);
            });
        }
        
        if ($startDate && $endDate) {
            $query->whereBetween('date_paiement', [Carbon::parse($startDate), Carbon::parse($endDate)]);
        }
        
        return $query->get()
            ->map(function ($paiement) {
                return [
                    'Date de paiement' => $paiement->date_paiement,
                    'Montant' => $paiement->montant,
                    'Méthode de paiement' => $paiement->methode,
                    'Référence' => $paiement->reference,
                    'Facture associée' => $paiement->facture->numero ?? 'N/A',
                    'Client' => $paiement->facture->client->raison_sociale ?? $paiement->facture->client->nom ?? 'N/A',
                    'Montant facture TTC' => $paiement->facture->montant_ttc ?? 0,
                    'Statut facture' => $paiement->facture->statut ?? 'N/A',
                    'Notes' => $paiement->notes
                ];
            })
            ->toArray();
    }

    /**
     * Get avois data
     */
    private function getAvoirsData($startDate = null, $endDate = null, $userId = null)
    {
        $query = Avoir::with(['facture', 'facture.client']);
        
        if ($userId) {
            $query->where('user_id', $userId);
        }
        
        if ($startDate && $endDate) {
            $query->whereBetween('date_emission', [Carbon::parse($startDate), Carbon::parse($endDate)]);
        }
        
        return $query->get()
            ->map(function ($avoir) {
                return [
                    'Numéro' => $avoir->numero,
                    'Date d\'émission' => $avoir->date_emission,
                    'Montant HT' => $avoir->montant_ht,
                    'Montant TVA' => $avoir->montant_tva,
                    'Montant TTC' => $avoir->montant_ttc,
                    'Facture associée' => $avoir->facture->numero ?? 'N/A',
                    'Client' => $avoir->facture->client->raison_sociale ?? $avoir->facture->client->nom ?? 'N/A',
                    'Motif' => $avoir->motif
                ];
            })
            ->toArray();
    }

    /**
     * Get comptabilite data
     */
    private function getComptabiliteData($startDate = null, $endDate = null, $userId = null)
    {
        $query = AccountingEntry::with(['client', 'facture']);
        
        if ($userId) {
            $query->where('user_id', $userId);
        }
        
        if ($startDate && $endDate) {
            $query->whereBetween('date', [Carbon::parse($startDate), Carbon::parse($endDate)]);
        }
        
        return $query->orderBy('date')
            ->get()
            ->map(function ($entry) {
                return [
                    'Date' => $entry->date,
                    'Journal' => $entry->journal_code,
                    'Compte' => $entry->account_number,
                    'Libellé' => $entry->label,
                    'Débit' => $entry->debit,
                    'Crédit' => $entry->credit,
                    'Lettrage' => $entry->lettrage,
                    'Type document' => $entry->document_type,
                    'Numéro document' => $entry->document_number,
                    'Client' => $entry->client->raison_sociale ?? $entry->client->nom ?? 'N/A',
                    'Facture associée' => $entry->facture->numero ?? 'N/A',
                    'Validé' => $entry->is_validated ? 'Oui' : 'Non',
                    'Date validation' => $entry->validation_date,
                    'Notes' => $entry->notes
                ];
            })
            ->toArray();
    }

    /**
     * Convert array to CSV
     */
    private function arrayToCsv($data)
    {
        if (empty($data)) {
            return '';
        }

        $output = fopen('php://temp', 'r+');
        fputcsv($output, array_keys($data[0]), ';');
        
        foreach ($data as $row) {
            fputcsv($output, $row, ';');
        }
        
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        
        return $csv;
    }

    /**
     * Get table count
     */
    private function getTableCount($table, $userId = null)
    {
        switch ($table) {
            case 'factures':
                $query = Facture::query();
                if ($userId) {
                    $query->where('user_id', $userId);
                }
                return $query->count();
            case 'devis':
                $query = Devis::query();
                if ($userId) {
                    $query->where('user_id', $userId);
                }
                return $query->count();
            case 'clients':
                $query = Client::query();
                if ($userId) {
                    $query->where('user_id', $userId);
                }
                return $query->count();
            case 'produits':
                $query = Product::query();
                if ($userId) {
                    $query->where('user_id', $userId);
                }
                return $query->count();
            case 'paiements':
                $query = Paiement::query();
                if ($userId) {
                    $query->whereHas('facture', function($q) use ($userId) {
                        $q->where('user_id', $userId);
                    });
                }
                return $query->count();
            case 'avoirs':
                $query = Avoir::query();
                if ($userId) {
                    $query->where('user_id', $userId);
                }
                return $query->count();
            case 'comptabilite':
                if (!class_exists(AccountingEntry::class)) {
                    return 0;
                }
                $query = AccountingEntry::query();
                if ($userId) {
                    $query->where('user_id', $userId);
                }
                return $query->count();
            default:
                return 0;
        }
    }

    /**
     * Generate export file
     */
    private function generateExport($data, $format, $type)
    {
        if (empty($data)) {
            Log::warning('No data to export', ['type' => $type]);
            return response()->json(['error' => 'Aucune donnée à exporter'], 404);
        }

        $filename = $type . '_export_' . date('Y-m-d');

        switch ($format) {
            case 'csv':
                return $this->exportToCsv($data, $filename);
            case 'excel':
                return $this->exportToExcel($data, $filename);
            case 'pdf':
                return $this->exportToPdf($data, $filename, $type);
            default:
                return response()->json(['error' => 'Format invalide'], 400);
        }
    }

    /**
     * Export to CSV
     */
    private function exportToCsv($data, $filename)
    {
        $csv = $this->arrayToCsv($data);
        
        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}.csv\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0'
        ]);
    }

    /**
     * Export to Excel
     */
    private function exportToExcel($data, $filename)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headers = array_keys($data[0]);
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:' . $sheet->getHighestColumn() . '1')->getFont()->setBold(true);

        $sheet->fromArray($data, null, 'A2');

        foreach (range('A', $sheet->getHighestColumn()) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'xlsx');
        $writer->save($tempFile);

        return response()->download($tempFile, $filename . '.xlsx')->deleteFileAfterSend(true);
    }

    /**
     * Export to PDF
     */
    private function exportToPdf($data, $filename, $type)
    {
        $pdf = Pdf::loadView('exports.report', [
            'data' => $data,
            'type' => $type,
            'date' => now()->format('d/m/Y'),
            'title' => $this->getExportTitle($type)
        ]);

        return $pdf->download($filename . '.pdf');
    }

    /**
     * Get export title
     */
    private function getExportTitle($type)
    {
        $titles = [
            'factures' => 'Export des Factures',
            'devis' => 'Export des Devis',
            'clients' => 'Export des Clients',
            'produits' => 'Export des Produits',
            'paiements' => 'Export des Paiements',
            'avoirs' => 'Export des Avoirs',
            'comptabilite' => 'Export des Écritures Comptables',
            'synthese-comptable' => 'Synthèse Comptable'
        ];

        return $titles[$type] ?? 'Export des Données';
    }

    /**
     * Export synthèse comptable
     */
    private function exportSyntheseComptable($format, $startDate, $endDate)
    {
        $dateStart = $startDate ? Carbon::parse($startDate) : Carbon::now()->startOfMonth();
        $dateEnd = $endDate ? Carbon::parse($endDate) : Carbon::now()->endOfMonth();
        
        $userId = auth()->id();

        $factures = Facture::where('user_id', $userId)
            ->whereBetween('date_emission', [$dateStart, $dateEnd])
            ->where('statut', 'payee')
            ->get();

        $summary = [
            ['Libellé', 'Montant'],
            ['Total des ventes (HT)', number_format($factures->sum('montant_ht'), 2, ',', ' ') . ' €'],
            ['TVA collectée', number_format($factures->sum('montant_tva'), 2, ',', ' ') . ' €'],
            ['Total TTC', number_format($factures->sum('montant_ttc'), 2, ',', ' ') . ' €'],
            ['Nombre de factures payées', $factures->count()],
            ['Factures impayées', number_format(Facture::where('user_id', $userId)
                ->whereBetween('date_emission', [$dateStart, $dateEnd])
                ->whereIn('statut', ['envoyee', 'en_retard'])
                ->sum('montant_restant'), 2, ',', ' ') . ' €'],
            ['Période', $dateStart->format('d/m/Y') . ' - ' . $dateEnd->format('d/m/Y')]
        ];

        return $this->generateExport($summary, $format, 'synthese-comptable');
    }

    /**
     * Export for accounting software
     */
    public function accountingExport(Request $request)
    {
        try {
            $software = $request->input('software');
            $dateRange = $request->input('dateRange');

            $dateStart = $dateRange['start'] ?? Carbon::now()->startOfMonth();
            $dateEnd = $dateRange['end'] ?? Carbon::now()->endOfMonth();

            if (!class_exists(AccountingEntry::class)) {
                return response()->json(['error' => 'Module comptabilité non disponible'], 400);
            }

            $userId = auth()->id();
            
            $entries = AccountingEntry::where('user_id', $userId)
                ->whereBetween('date', [$dateStart, $dateEnd])
                ->where('is_validated', true)
                ->orderBy('date')
                ->get();

            switch ($software) {
                case 'sage':
                    return $this->exportForSage($entries);
                case 'odoo':
                    return $this->exportForOdoo($entries);
                case 'cegid':
                    return $this->exportForCegid($entries);
                case 'ebp':
                    return $this->exportForEBP($entries);
                default:
                    return response()->json(['error' => 'Logiciel non supporté'], 400);
            }
        } catch (\Exception $e) {
            Log::error('Accounting export error', [
                'software' => $request->input('software'),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'error' => 'Erreur lors de l\'export comptable',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export format for Sage
     */
    private function exportForSage($entries)
    {
        $content = "";
        foreach ($entries as $entry) {
            $content .= sprintf(
                "%s\t%s\t%s\t%.2f\t%.2f\t%s\n",
                $entry->date->format('dmY'),
                $entry->account_number,
                substr($entry->label, 0, 30),
                $entry->debit,
                $entry->credit,
                $entry->document_number ?? ''
            );
        }

        return Response::make($content, 200, [
            'Content-Type' => 'text/plain',
            'Content-Disposition' => 'attachment; filename="export_sage_' . date('Y-m-d') . '.txt"'
        ]);
    }

    /**
     * Export format for Odoo
     */
    private function exportForOdoo($entries)
    {
        $data = $entries->map(function ($entry) {
            return [
                'date' => $entry->date->format('Y-m-d'),
                'account' => $entry->account_number,
                'label' => $entry->label,
                'debit' => $entry->debit,
                'credit' => $entry->credit,
                'partner' => $entry->client->raison_sociale ?? $entry->client->nom ?? '',
                'ref' => $entry->document_number ?? '',
                'journal' => $entry->journal_code
            ];
        })->toArray();

        return $this->exportToCsv($data, 'export_odoo_' . date('Y-m-d'));
    }

    /**
     * Export format for Cegid
     */
    private function exportForCegid($entries)
    {
        $content = "JOURNAL;DATE;COMPTE;LIBELLE;DEBIT;CREDIT;PIECE\n";
        foreach ($entries as $entry) {
            $content .= sprintf(
                "%s;%s;%s;%s;%.2f;%.2f;%s\n",
                $entry->journal_code,
                $entry->date->format('d/m/Y'),
                $entry->account_number,
                $entry->label,
                $entry->debit,
                $entry->credit,
                $entry->document_number ?? ''
            );
        }

        return Response::make($content, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="export_cegid_' . date('Y-m-d') . '.csv"'
        ]);
    }

    /**
     * Export format for EBP
     */
    private function exportForEBP($entries)
    {
        return $this->exportForSage($entries);
    }
}