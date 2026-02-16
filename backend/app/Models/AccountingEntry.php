<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class AccountingEntry extends Model
{
    protected $fillable = [
        'date',
        'journal_code',
        'account_number',
        'label',
        'debit',
        'credit',
        'lettrage',
        'document_type',
        'document_number',
        'document_id',
        'document_table',
        'client_id',
        'facture_id',
        'devis_id',
        'paiement_id',
        'avoir_id',
        'user_id',
        'is_validated',
        'validation_date',
        'is_balanced',
        'notes'
    ];

    protected $casts = [
        'date' => 'date',
        'validation_date' => 'date',
        'debit' => 'decimal:2',
        'credit' => 'decimal:2',
        'is_validated' => 'boolean',
        'is_balanced' => 'boolean',
    ];

    // Constantes pour les journaux
    const JOURNAL_VENTES = 'VE';      // Ventes
    const JOURNAL_ACHATS = 'AC';      // Achats
    const JOURNAL_BANQUE = 'BA';      // Banque
    const JOURNAL_CAISSE = 'CA';      // Caisse
    const JOURNAL_DIVERS = 'OD';      // Opérations diverses

    // Constantes pour les types de documents
    const DOC_FACTURE = 'facture';
    const DOC_DEVIS = 'devis';
    const DOC_PAIEMENT = 'paiement';
    const DOC_AVOIR = 'avoir';
    const DOC_REGULARISATION = 'regularisation';

    /* ============================================
     |               RELATIONSHIPS
     ============================================ */

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function facture()
    {
        return $this->belongsTo(Facture::class);
    }

    public function devis()
    {
        return $this->belongsTo(Devis::class);
    }

    public function paiement()
    {
        return $this->belongsTo(Paiement::class);
    }

    public function avoir()
    {
        return $this->belongsTo(Avoir::class);
    }

    /* ============================================
     |               SCOPES
     ============================================ */

    /**
     * Scope pour les écritures validées
     */
    public function scopeValidated($query)
    {
        return $query->where('is_validated', true);
    }

    /**
     * Scope pour les écritures en attente
     */
    public function scopePending($query)
    {
        return $query->where('is_validated', false);
    }

    /**
     * Scope par période
     */
    public function scopeByPeriod($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    /**
     * Scope par journal
     */
    public function scopeByJournal($query, $journalCode)
    {
        return $query->where('journal_code', $journalCode);
    }

    /**
     * Scope par compte
     */
    public function scopeByAccount($query, $accountNumber)
    {
        return $query->where('account_number', $accountNumber);
    }

    /**
     * Scope pour les écritures équilibrées
     */
    public function scopeBalanced($query)
    {
        return $query->where('is_balanced', true);
    }

    /**
     * Scope pour les écritures non équilibrées
     */
    public function scopeUnbalanced($query)
    {
        return $query->where('is_balanced', false);
    }

    /* ============================================
     |               ATTRIBUTES
     ============================================ */

    /**
     * Get solde attribute
     */
    public function getSoldeAttribute()
    {
        return $this->debit - $this->credit;
    }

    /**
     * Get formatted date
     */
    public function getFormattedDateAttribute()
    {
        return Carbon::parse($this->date)->format('d/m/Y');
    }

    /**
     * Get journal name
     */
    public function getJournalNameAttribute()
    {
        $journals = [
            self::JOURNAL_VENTES => 'Ventes',
            self::JOURNAL_ACHATS => 'Achats',
            self::JOURNAL_BANQUE => 'Banque',
            self::JOURNAL_CAISSE => 'Caisse',
            self::JOURNAL_DIVERS => 'Opérations diverses'
        ];

        return $journals[$this->journal_code] ?? $this->journal_code;
    }

    /**
     * Get document type name
     */
    public function getDocumentTypeNameAttribute()
    {
        $types = [
            self::DOC_FACTURE => 'Facture',
            self::DOC_DEVIS => 'Devis',
            self::DOC_PAIEMENT => 'Paiement',
            self::DOC_AVOIR => 'Avoir',
            self::DOC_REGULARISATION => 'Régularisation'
        ];

        return $types[$this->document_type] ?? $this->document_type;
    }

    /* ============================================
     |               METHODS
     ============================================ */

    /**
     * Valider l'écriture comptable
     */
    public function validate()
    {
        $this->update([
            'is_validated' => true,
            'validation_date' => now(),
        ]);
    }

    /**
     * Invalider l'écriture comptable
     */
    public function invalidate()
    {
        $this->update([
            'is_validated' => false,
            'validation_date' => null,
        ]);
    }

    /**
     * Vérifier et mettre à jour l'équilibre
     */
    public function checkBalance()
    {
        $isBalanced = ($this->debit > 0 && $this->credit > 0) 
                    ? abs($this->debit - $this->credit) < 0.01 
                    : true;

        $this->update(['is_balanced' => $isBalanced]);
        
        return $isBalanced;
    }

    /**
     * Générer un lettrage automatique
     */
    public function generateLettrage()
    {
        if ($this->client_id) {
            $client = $this->client;
            $lettre = substr($client->raison_sociale ?? $client->nom ?? 'CLI', 0, 3);
            $dateCode = Carbon::parse($this->date)->format('ym');
            $this->lettrage = strtoupper($lettre . $dateCode);
            $this->save();
        }
    }

    /**
     * Créer une écriture pour une facture
     */
    public static function createFromFacture(Facture $facture)
    {
        // Écriture client (411000)
        $entryClient = self::create([
            'date' => $facture->date_emission,
            'journal_code' => self::JOURNAL_VENTES,
            'account_number' => '411000', // Clients
            'label' => 'Facture ' . $facture->numero . ' - ' . ($facture->client->raison_sociale ?? $facture->client->nom),
            'debit' => $facture->montant_ttc,
            'credit' => 0,
            'document_type' => self::DOC_FACTURE,
            'document_number' => $facture->numero,
            'document_id' => $facture->id,
            'document_table' => 'factures',
            'client_id' => $facture->client_id,
            'facture_id' => $facture->id,
            'user_id' => $facture->user_id,
            'notes' => 'Généré automatiquement depuis la facture',
        ]);

        // Écriture vente (707000)
        $entryVente = self::create([
            'date' => $facture->date_emission,
            'journal_code' => self::JOURNAL_VENTES,
            'account_number' => '707000', // Vente de marchandises
            'label' => 'Facture ' . $facture->numero . ' - ' . ($facture->client->raison_sociale ?? $facture->client->nom),
            'debit' => 0,
            'credit' => $facture->montant_ht,
            'document_type' => self::DOC_FACTURE,
            'document_number' => $facture->numero,
            'document_id' => $facture->id,
            'document_table' => 'factures',
            'client_id' => $facture->client_id,
            'facture_id' => $facture->id,
            'user_id' => $facture->user_id,
            'notes' => 'Généré automatiquement depuis la facture',
        ]);

        // Écriture TVA (445700)
        if ($facture->montant_tva > 0) {
            $entryTVA = self::create([
                'date' => $facture->date_emission,
                'journal_code' => self::JOURNAL_VENTES,
                'account_number' => '445700', // TVA collectée
                'label' => 'Facture ' . $facture->numero . ' - TVA',
                'debit' => 0,
                'credit' => $facture->montant_tva,
                'document_type' => self::DOC_FACTURE,
                'document_number' => $facture->numero,
                'document_id' => $facture->id,
                'document_table' => 'factures',
                'client_id' => $facture->client_id,
                'facture_id' => $facture->id,
                'user_id' => $facture->user_id,
                'notes' => 'Généré automatiquement depuis la facture',
            ]);
        }

        return [$entryClient, $entryVente];
    }

    /**
     * Créer une écriture pour un paiement
     */
    public static function createFromPaiement(Paiement $paiement)
    {
        $facture = $paiement->facture;
        
        // Déterminer le compte selon la méthode de paiement
        $accountMap = [
            'virement' => '512000', // Banque
            'cheque' => '511100',   // Chèques à encaisser
            'especes' => '530000',  // Caisse
            'carte' => '511400',    // Cartes de crédit
            'autre' => '580000',    // Autres moyens de paiement
        ];

        $account = $accountMap[$paiement->methode] ?? '580000';

        // Écriture compte de paiement
        $entryPaiement = self::create([
            'date' => $paiement->date_paiement,
            'journal_code' => self::JOURNAL_BANQUE,
            'account_number' => $account,
            'label' => 'Paiement facture ' . $facture->numero . ' - ' . ($facture->client->raison_sociale ?? $facture->client->nom),
            'debit' => $paiement->montant,
            'credit' => 0,
            'document_type' => self::DOC_PAIEMENT,
            'document_number' => $paiement->reference ?? 'PAI-' . $paiement->id,
            'document_id' => $paiement->id,
            'document_table' => 'paiements',
            'client_id' => $facture->client_id,
            'facture_id' => $facture->id,
            'paiement_id' => $paiement->id,
            'user_id' => $facture->user_id,
            'notes' => 'Généré automatiquement depuis le paiement',
        ]);

        // Écriture client (contrepartie)
        $entryClient = self::create([
            'date' => $paiement->date_paiement,
            'journal_code' => self::JOURNAL_BANQUE,
            'account_number' => '411000', // Clients
            'label' => 'Paiement facture ' . $facture->numero . ' - ' . ($facture->client->raison_sociale ?? $facture->client->nom),
            'debit' => 0,
            'credit' => $paiement->montant,
            'document_type' => self::DOC_PAIEMENT,
            'document_number' => $paiement->reference ?? 'PAI-' . $paiement->id,
            'document_id' => $paiement->id,
            'document_table' => 'paiements',
            'client_id' => $facture->client_id,
            'facture_id' => $facture->id,
            'paiement_id' => $paiement->id,
            'user_id' => $facture->user_id,
            'notes' => 'Généré automatiquement depuis le paiement',
        ]);

        // Appliquer le lettrage
        $lettre = 'PAI' . Carbon::parse($paiement->date_paiement)->format('ym');
        $entryPaiement->lettrage = $lettre;
        $entryClient->lettrage = $lettre;
        $entryPaiement->save();
        $entryClient->save();

        return [$entryPaiement, $entryClient];
    }

    /**
     * Créer une écriture pour un avoir
     */
    public static function createFromAvoir(Avoir $avoir)
    {
        $facture = $avoir->facture;

        // Écriture client
        $entryClient = self::create([
            'date' => $avoir->date_emission,
            'journal_code' => self::JOURNAL_VENTES,
            'account_number' => '411000', 
            'label' => 'Avoir ' . $avoir->numero . ' - ' . ($facture->client->raison_sociale ?? $facture->client->nom),
            'debit' => 0,
            'credit' => $avoir->montant_ttc,
            'document_type' => self::DOC_AVOIR,
            'document_number' => $avoir->numero,
            'document_id' => $avoir->id,
            'document_table' => 'avoirs',
            'client_id' => $facture->client_id,
            'facture_id' => $facture->id,
            'avoir_id' => $avoir->id,
            'user_id' => $avoir->user_id,
            'notes' => $avoir->motif,
        ]);

        // Écriture vente (contrepartie négative)
        $entryVente = self::create([
            'date' => $avoir->date_emission,
            'journal_code' => self::JOURNAL_VENTES,
            'account_number' => '707000', // Vente de marchandises
            'label' => 'Avoir ' . $avoir->numero . ' - ' . ($facture->client->raison_sociale ?? $facture->client->nom),
            'debit' => $avoir->montant_ht,
            'credit' => 0,
            'document_type' => self::DOC_AVOIR,
            'document_number' => $avoir->numero,
            'document_id' => $avoir->id,
            'document_table' => 'avoirs',
            'client_id' => $facture->client_id,
            'facture_id' => $facture->id,
            'avoir_id' => $avoir->id,
            'user_id' => $avoir->user_id,
            'notes' => $avoir->motif,
        ]);

        // Écriture TVA si applicable
        if ($avoir->montant_tva > 0) {
            $entryTVA = self::create([
                'date' => $avoir->date_emission,
                'journal_code' => self::JOURNAL_VENTES,
                'account_number' => '445700', // TVA collectée
                'label' => 'Avoir ' . $avoir->numero . ' - TVA',
                'debit' => $avoir->montant_tva,
                'credit' => 0,
                'document_type' => self::DOC_AVOIR,
                'document_number' => $avoir->numero,
                'document_id' => $avoir->id,
                'document_table' => 'avoirs',
                'client_id' => $facture->client_id,
                'facture_id' => $facture->id,
                'avoir_id' => $avoir->id,
                'user_id' => $avoir->user_id,
                'notes' => $avoir->motif,
            ]);
        }

        return [$entryClient, $entryVente];
    }

    /**
     * Règles de validation
     */
    public static function rules($id = null)
    {
        return [
            'date' => 'required|date',
            'journal_code' => 'required|string|max:10',
            'account_number' => 'required|string|max:20',
            'label' => 'required|string|max:255',
            'debit' => 'required|numeric|min:0',
            'credit' => 'required|numeric|min:0',
            'client_id' => 'nullable|exists:clients,id',
            'facture_id' => 'nullable|exists:factures,id',
            'devis_id' => 'nullable|exists:devis,id',
            'paiement_id' => 'nullable|exists:paiements,id',
            'avoir_id' => 'nullable|exists:avoirs,id',
            'user_id' => 'required|exists:users,id',
        ];
    }

    /**
     * Obtenir le bilan par compte pour une période
     */
    public static function getBalanceByAccount($startDate, $endDate)
    {
        return self::whereBetween('date', [$startDate, $endDate])
            ->where('is_validated', true)
            ->selectRaw('account_number, 
                        SUM(debit) as total_debit, 
                        SUM(credit) as total_credit,
                        SUM(debit - credit) as solde')
            ->groupBy('account_number')
            ->orderBy('account_number')
            ->get();
    }

    /**
     * Obtenir le grand livre
     */
    public static function getGeneralLedger($startDate, $endDate, $accountNumber = null)
    {
        $query = self::whereBetween('date', [$startDate, $endDate])
            ->where('is_validated', true)
            ->orderBy('date')
            ->orderBy('id');

        if ($accountNumber) {
            $query->where('account_number', $accountNumber);
        }

        return $query->get();
    }

    /**
     * Vérifier l'équilibre du journal pour une période
     */
    public static function checkJournalBalance($startDate, $endDate, $journalCode = null)
    {
        $query = self::whereBetween('date', [$startDate, $endDate])
            ->where('is_validated', true);

        if ($journalCode) {
            $query->where('journal_code', $journalCode);
        }

        $result = $query->selectRaw('SUM(debit) as total_debit, SUM(credit) as total_credit')
            ->first();

        return [
            'total_debit' => $result->total_debit ?? 0,
            'total_credit' => $result->total_credit ?? 0,
            'balance' => ($result->total_debit ?? 0) - ($result->total_credit ?? 0),
            'is_balanced' => abs(($result->total_debit ?? 0) - ($result->total_credit ?? 0)) < 0.01
        ];
    }
}