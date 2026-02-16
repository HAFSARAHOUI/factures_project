<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Facture;
use App\Models\Devis;
use App\Models\Client;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $year = date('Y');
        $month = date('m');

        // Statistiques générales
        $stats = [
            // Chiffre d'affaires
            'ca_mensuel' => Facture::where('user_id', $userId)
                ->where('statut', 'payee')
                ->whereYear('date_emission', $year)
                ->whereMonth('date_emission', $month)
                ->sum('montant_ttc'),
            
            'ca_annuel' => Facture::where('user_id', $userId)
                ->where('statut', 'payee')
                ->whereYear('date_emission', $year)
                ->sum('montant_ttc'),

            // Factures
            'total_factures' => Facture::where('user_id', $userId)->count(),
            'factures_payees' => Facture::where('user_id', $userId)
                ->where('statut', 'payee')
                ->count(),
            'factures_en_attente' => Facture::where('user_id', $userId)
                ->where('statut', 'envoyee')
                ->count(),
            'factures_en_retard' => Facture::where('user_id', $userId)
                ->where('statut', 'en_retard')
                ->count(),

            // Montants
            'montant_total_factures' => Facture::where('user_id', $userId)
                ->sum('montant_ttc'),
            'montant_paye' => Facture::where('user_id', $userId)
                ->sum('montant_paye'),
            'montant_restant' => Facture::where('user_id', $userId)
                ->sum('montant_restant'),

            // Devis
            'total_devis' => Devis::where('user_id', $userId)->count(),
            'devis_valides' => Devis::where('user_id', $userId)
                ->where('statut', 'valide')
                ->count(),
            'devis_en_attente' => Devis::where('user_id', $userId)
                ->where('statut', 'envoye')
                ->count(),

            // Clients et Produits
            'total_clients' => Client::where('user_id', $userId)->count(),
            'total_produits' => Product::where('user_id', $userId)->count(),
        ];

        // Top 5 clients
        $topClients = Client::where('user_id', $userId)
            ->withSum('factures', 'montant_ttc')
            ->orderBy('factures_sum_montant_ttc', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($client) {
                return [
                    'id' => $client->id,
                    'raison_sociale' => $client->raison_sociale,
                    'montant_total' => $client->factures_sum_montant_ttc ?? 0,
                    'nombre_factures' => $client->factures()->count(),
                ];
            });

        // Top 5 produits/services
        $topProducts = Product::where('user_id', $userId)
            ->withCount('factureItems')
            ->withSum('factureItems', 'montant_ttc')
            ->orderBy('facture_items_sum_montant_ttc', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'type' => $product->type,
                    'montant_total' => $product->facture_items_sum_montant_ttc ?? 0,
                    'quantite_vendue' => $product->facture_items_count,
                ];
            });

        // Évolution mensuelle du CA (12 derniers mois)
        $caEvolution = [];
        for ($i = 11; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $ca = Facture::where('user_id', $userId)
                ->where('statut', 'payee')
                ->whereYear('date_emission', $date->year)
                ->whereMonth('date_emission', $date->month)
                ->sum('montant_ttc');
            
            $caEvolution[] = [
                'mois' => $date->format('M Y'),
                'montant' => $ca,
            ];
        }

        // Factures récentes
        $facturesRecentes = Facture::where('user_id', $userId)
            ->with('client')
            ->latest()
            ->limit(5)
            ->get()
            ->map(function ($facture) {
                return [
                    'id' => $facture->id,
                    'numero' => $facture->numero,
                    'client' => $facture->client->raison_sociale,
                    'montant_ttc' => $facture->montant_ttc,
                    'statut' => $facture->statut,
                    'date_emission' => $facture->date_emission->format('d/m/Y'),
                ];
            });

        // Répartition des factures par statut
        $facturesParStatut = Facture::where('user_id', $userId)
            ->select('statut', DB::raw('count(*) as count'), DB::raw('sum(montant_ttc) as montant'))
            ->groupBy('statut')
            ->get()
            ->map(function ($item) {
                return [
                    'statut' => $item->statut,
                    'count' => $item->count,
                    'montant' => $item->montant,
                ];
            });

        return response()->json([
            'stats' => $stats,
            'top_clients' => $topClients,
            'top_products' => $topProducts,
            'ca_evolution' => $caEvolution,
            'factures_recentes' => $facturesRecentes,
            'factures_par_statut' => $facturesParStatut,
        ]);
    }

    public function caParMois(Request $request)
    {
        $userId = $request->user()->id;
        $year = $request->year ?? date('Y');

        $ca = [];
        for ($month = 1; $month <= 12; $month++) {
            $montant = Facture::where('user_id', $userId)
                ->where('statut', 'payee')
                ->whereYear('date_emission', $year)
                ->whereMonth('date_emission', $month)
                ->sum('montant_ttc');
            
            $ca[] = [
                'mois' => $month,
                'montant' => $montant,
            ];
        }

        return response()->json($ca);
    }

    public function facturesEnRetard(Request $request)
    {
        $factures = Facture::where('user_id', $request->user()->id)
            ->where('statut', 'en_retard')
            ->with('client')
            ->get();

        return response()->json($factures);
    }

    public function syntheseComptable(Request $request)
    {
        $userId = $request->user()->id;
        $startDate = $request->start_date ?? now()->startOfMonth();
        $endDate = $request->end_date ?? now()->endOfMonth();

        $factures = Facture::where('user_id', $userId)
            ->whereBetween('date_emission', [$startDate, $endDate])
            ->with(['client', 'items', 'paiements'])
            ->get();

        $synthese = [
            'periode' => [
                'debut' => $startDate,
                'fin' => $endDate,
            ],
            'factures' => [
                'total' => $factures->count(),
                'montant_ht' => $factures->sum('montant_ht'),
                'montant_tva' => $factures->sum('montant_tva'),
                'montant_ttc' => $factures->sum('montant_ttc'),
                'montant_paye' => $factures->sum('montant_paye'),
                'montant_restant' => $factures->sum('montant_restant'),
            ],
            'par_statut' => $factures->groupBy('statut')->map(function ($group) {
                return [
                    'count' => $group->count(),
                    'montant_ttc' => $group->sum('montant_ttc'),
                ];
            }),
            'tva_collectee' => $factures->where('statut', 'payee')->sum('montant_tva'),
        ];

        return response()->json($synthese);
    }
}