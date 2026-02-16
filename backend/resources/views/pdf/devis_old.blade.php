<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Devis {{ $devis->numero }}</title>
    <style>
        /* Font & Reset */
        /* Removed external Google Fonts for DomPDF compatibility */
        
        body { 
            font-family: 'Arial', 'Helvetica', 'DejaVu Sans', sans-serif; 
            margin: 0; 
            padding: 0; 
            background-color: #f8fafc; 
            color: #1e293b;
        }
        h1, h2, h3, p { margin: 0; }
        * { box-sizing: border-box; }

        /* Main Container */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            padding: 30px;
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            border-radius: 24px;
            color: white;
            position: relative;
            overflow: hidden;
        }
        .header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 200%;
            background: rgba(255, 255, 255, 0.1);
            transform: rotate(30deg);
        }
        .header-content {
            position: relative;
            z-index: 2;
        }
        .header h1 {
            font-size: 48px;
            font-weight: 900;
            margin-bottom: 10px;
        }
        .header h2 {
            font-size: 28px;
            font-weight: 700;
            opacity: 0.9;
        }
        .logo {
            position: relative;
            z-index: 2;
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }
        .logo-icon {
            color: #4f46e5;
            font-size: 40px;
        }

        /* Status Badge */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 900;
            font-size: 14px;
            margin-top: 15px;
        }
        .status-brouillon {
            background: linear-gradient(to right, #f3f4f6, #e5e7eb);
            color: #374151;
            border: 2px solid #d1d5db;
        }
        .status-envoye {
            background: linear-gradient(to right, #dbeafe, #bfdbfe);
            color: #1d4ed8;
            border: 2px solid #93c5fd;
        }
        .status-valide {
            background: linear-gradient(to right, #dcfce7, #bbf7d0);
            color: #166534;
            border: 2px solid #86efac;
        }
        .status-refuse {
            background: linear-gradient(to right, #fee2e2, #fecaca);
            color: #991b1b;
            border: 2px solid #fca5a5;
        }
        .status-converti {
            background: linear-gradient(to right, #f3e8ff, #e9d5ff);
            color: #6b21a8;
            border: 2px solid #d8b4fe;
        }

        /* Grid Layout */
        .grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
        }

        /* Cards */
        .card {
            background: white;
            border-radius: 24px;
            padding: 30px;
            margin-bottom: 30px;
            border: 2px solid #e2e8f0;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }
        .card-title {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 25px;
        }
        .card-title h2 {
            font-size: 24px;
            font-weight: 900;
            color: #1e293b;
        }
        .card-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card-icon-inner {
            color: white;
            font-size: 24px;
        }

        /* Client Info */
        .info-section {
            margin-bottom: 25px;
        }
        .info-label {
            font-size: 12px;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .info-value {
            font-size: 16px;
            font-weight: 700;
            color: #1e293b;
        }
        .info-value-large {
            font-size: 18px;
            font-weight: 900;
            color: #1e293b;
        }
        .info-email {
            color: #3b82f6;
            font-weight: 600;
        }
        .divider {
            height: 2px;
            background: #f1f5f9;
            margin: 20px 0;
        }

        /* Items Table */
        .items-card {
            background: white;
            border-radius: 24px;
            padding: 30px;
            margin-bottom: 30px;
            border: 2px solid #e2e8f0;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }
        .items-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 25px;
        }
        .items-header h2 {
            font-size: 24px;
            font-weight: 900;
            color: #1e293b;
        }
        .items-count {
            background: #3b82f6;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 700;
        }

        .item-card {
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 15px;
            border: 2px solid #e2e8f0;
        }
        .item-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        .item-title {
            font-size: 18px;
            font-weight: 900;
            color: #1e293b;
            margin-bottom: 5px;
        }
        .item-description {
            font-size: 14px;
            color: #64748b;
            line-height: 1.5;
        }
        .item-number {
            background: #dbeafe;
            color: #1d4ed8;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 900;
        }

        .item-details {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-top: 15px;
        }
        .item-detail {
            text-align: center;
        }
        .item-detail-label {
            font-size: 12px;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }
        .item-detail-value {
            font-size: 16px;
            font-weight: 900;
            color: #1e293b;
        }
        .item-detail-value.ttc {
            font-size: 18px;
            color: #4f46e5;
        }

        /* Totals Section */
        .totals-card {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            border-radius: 24px;
            padding: 40px;
            color: white;
            margin-bottom: 30px;
            box-shadow: 0 20px 40px rgba(79, 70, 229, 0.2);
        }
        .totals-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
        }
        .totals-header h2 {
            font-size: 32px;
            font-weight: 900;
        }
        .totals-content {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
        }
        .total-label {
            font-size: 18px;
            font-weight: 600;
            opacity: 0.9;
        }
        .total-value {
            font-size: 24px;
            font-weight: 900;
        }
        .total-ttc-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
        }
        .total-ttc-label {
            font-size: 24px;
            font-weight: 900;
        }
        .total-ttc-value {
            font-size: 48px;
            font-weight: 900;
        }

        /* Notes & Conditions */
        .notes-card {
            background: white;
            border-radius: 24px;
            padding: 30px;
            border: 2px solid #e2e8f0;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }
        .notes-card h2 {
            font-size: 24px;
            font-weight: 900;
            color: #1e293b;
            margin-bottom: 25px;
        }
        .notes-section {
            margin-bottom: 25px;
        }
        .notes-label {
            font-size: 14px;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 12px;
        }
        .notes-content {
            background: #fef3c7;
            border: 2px solid #fde68a;
            border-radius: 12px;
            padding: 20px;
            font-size: 14px;
            line-height: 1.6;
            color: #78350f;
        }
        .conditions-content {
            background: #dbeafe;
            border: 2px solid #93c5fd;
            border-radius: 12px;
            padding: 20px;
            font-size: 14px;
            line-height: 1.6;
            color: #1e3a8a;
        }

        /* Signature */
        .signature-card {
            background: white;
            border-radius: 24px;
            padding: 30px;
            border: 2px solid #86efac;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }
        .signature-card h3 {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 18px;
            font-weight: 900;
            color: #1e293b;
            margin-bottom: 20px;
        }
        .signature-image {
            background: #f1f5f9;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
        }
        .signature-verified {
            font-size: 12px;
            font-weight: 700;
            color: #16a34a;
            text-align: center;
            margin-top: 15px;
        }

        /* Footer */
        .footer {
            text-align: center;
            font-size: 12px;
            color: #94a3b8;
            margin-top: 50px;
            padding-top: 20px;
            border-top: 2px solid #e2e8f0;
        }

        /* Utility Classes */
        .mb-4 { margin-bottom: 16px; }
        .mt-6 { margin-top: 24px; }
        .text-center { text-align: center; }
        .flex { display: flex; }
        .items-center { align-items: center; }
        .justify-between { justify-content: space-between; }
        .gap-2 { gap: 8px; }
        .gap-4 { gap: 16px; }
    </style>
</head>
<body>
    <div class="container">
        
        <!-- Header -->
        <div class="header">
            <div class="header-content">
                <h1>DEVIS</h1>
                <h2>{{ $devis->numero }}</h2>
                @php
                    $statusClasses = [
                        'brouillon' => 'status-brouillon',
                        'envoye' => 'status-envoye',
                        'valide' => 'status-valide',
                        'refuse' => 'status-refuse',
                        'converti' => 'status-converti'
                    ];
                    $statusClass = $statusClasses[$devis->statut] ?? 'status-brouillon';
                @endphp
                <div class="status-badge {{ $statusClass }}">
                    @if($devis->statut === 'brouillon') Brouillon
                    @elseif($devis->statut === 'envoye') Envoyé
                    @elseif($devis->statut === 'valide') Validé
                    @elseif($devis->statut === 'refuse') Refusé
                    @elseif($devis->statut === 'converti') Converti
                    @endif
                </div>
            </div>
            <div class="logo">
                <span class="logo-icon">📄</span>
            </div>
        </div>

        <div class="grid">
            
            <!-- Left Column - Client Info -->
            <div>
                <!-- Client Details Card -->
                <div class="card">
                    <div class="card-title">
                        <div class="card-icon">
                            <span class="card-icon-inner">🏢</span>
                        </div>
                        <h2>Client</h2>
                    </div>

                    <div class="info-section">
                        <div class="info-label">RAISON SOCIALE</div>
                        <div class="info-value-large">{{ $devis->client->raison_sociale ?? '-' }}</div>
                    </div>

                    @if($devis->client->nom)
                    <div class="info-section">
                        <div class="info-label">👤 NOM</div>
                        <div class="info-value">{{ $devis->client->nom }}</div>
                    </div>
                    @endif

                    @if($devis->client->email)
                    <div class="info-section">
                        <div class="info-label">📧 EMAIL</div>
                        <div class="info-value info-email">{{ $devis->client->email }}</div>
                    </div>
                    @endif

                    @if($devis->client->phone)
                    <div class="info-section">
                        <div class="info-label">📞 TÉLÉPHONE</div>
                        <div class="info-value">{{ $devis->client->phone }}</div>
                    </div>
                    @endif

                    @if($devis->client->address)
                    <div class="info-section">
                        <div class="info-label">📍 ADRESSE</div>
                        <div class="info-value">{{ $devis->client->address }}</div>
                        @if($devis->client->ville || $devis->client->code_postal)
                        <div class="info-value">
                            {{ $devis->client->code_postal ?? '' }} {{ $devis->client->ville ?? '' }}
                        </div>
                        @endif
                        @if($devis->client->pays)
                        <div class="info-value">{{ $devis->client->pays }}</div>
                        @endif
                    </div>
                    @endif

                    <div class="divider"></div>

                    <!-- Additional Client Info -->
                    @if($devis->client->ice || $devis->client->identifiant_fiscal || $devis->client->registre_commerce || 
                        $devis->client->patente || $devis->client->cnss || $devis->client->secteur_activite || 
                        $devis->client->site_web)
                    <div class="info-section">
                        <div class="info-label">INFORMATIONS SUPPLÉMENTAIRES</div>
                        
                        @if($devis->client->ice)
                        <div class="flex justify-between items-center mb-4">
                            <span class="info-label">🔢 ICE</span>
                            <span class="info-value">{{ $devis->client->ice }}</span>
                        </div>
                        @endif

                        @if($devis->client->identifiant_fiscal)
                        <div class="flex justify-between items-center mb-4">
                            <span class="info-label">💳 IF</span>
                            <span class="info-value">{{ $devis->client->identifiant_fiscal }}</span>
                        </div>
                        @endif

                        @if($devis->client->registre_commerce)
                        <div class="flex justify-between items-center mb-4">
                            <span class="info-label">RC</span>
                            <span class="info-value">{{ $devis->client->registre_commerce }}</span>
                        </div>
                        @endif

                        @if($devis->client->patente)
                        <div class="flex justify-between items-center mb-4">
                            <span class="info-label">Patente</span>
                            <span class="info-value">{{ $devis->client->patente }}</span>
                        </div>
                        @endif

                        @if($devis->client->cnss)
                        <div class="flex justify-between items-center mb-4">
                            <span class="info-label">CNSS</span>
                            <span class="info-value">{{ $devis->client->cnss }}</span>
                        </div>
                        @endif

                        @if($devis->client->secteur_activite)
                        <div class="info-section">
                            <div class="info-label">💼 SECTEUR</div>
                            <div class="info-value">{{ $devis->client->secteur_activite }}</div>
                        </div>
                        @endif

                        @if($devis->client->site_web)
                        <div class="info-section">
                            <div class="info-label">🌐 SITE WEB</div>
                            <div class="info-value info-email">{{ $devis->client->site_web }}</div>
                        </div>
                        @endif
                    </div>
                    @endif

                    @if($devis->client->notes)
                    <div class="divider"></div>
                    <div class="info-section">
                        <div class="info-label">NOTES CLIENT</div>
                        <div class="info-value" style="background: #f1f5f9; padding: 12px; border-radius: 8px; font-size: 14px;">
                            {{ $devis->client->notes }}
                        </div>
                    </div>
                    @endif
                </div>

                <!-- Dates Card -->
                <div class="card">
                    <div class="card-title">
                        <div class="card-icon">
                            <span class="card-icon-inner">📅</span>
                        </div>
                        <h2>Dates</h2>
                    </div>

                    <div class="info-section">
                        <div class="info-label">DATE D'ÉMISSION</div>
                        <div class="info-value">
                            {{ date('l j F Y', strtotime($devis->date_emission)) }}
                        </div>
                    </div>

                    @if($devis->date_expiration)
                    <div class="info-section">
                        <div class="info-label">⏰ DATE D'EXPIRATION</div>
                        <div class="info-value">
                            {{ date('l j F Y', strtotime($devis->date_expiration)) }}
                        </div>
                    </div>
                    @endif
                </div>

                <!-- Signature Card -->
                @if($devis->signature)
                <div class="signature-card">
                    <h3>
                        <span>✍️</span>
                        Signature
                    </h3>
                    <div class="signature-image">
                        <img src="{{ $devis->signature }}" alt="Signature" style="max-width: 100%; height: auto;">
                    </div>
                    <div class="signature-verified">✓ Document signé</div>
                </div>
                @endif
            </div>

            <!-- Right Column - Items & Totals -->
            <div>
                <!-- Items Card -->
                <div class="items-card">
                    <div class="items-header">
                        <div class="card-icon">
                            <span class="card-icon-inner">📦</span>
                        </div>
                        <h2>Articles</h2>
                        <div class="items-count">{{ count($devis->items) }}</div>
                    </div>

                    @foreach($devis->items as $index => $item)
                    <div class="item-card">
                        <div class="item-header">
                            <div>
                                <div class="item-title">{{ $item->designation }}</div>
                                @if($item->description)
                                <div class="item-description">{{ $item->description }}</div>
                                @endif
                            </div>
                            <div class="item-number">#{{ $index + 1 }}</div>
                        </div>

                        <div class="item-details">
                            <div class="item-detail">
                                <div class="item-detail-label">QUANTITÉ</div>
                                <div class="item-detail-value">{{ $item->quantity }}</div>
                            </div>
                            <div class="item-detail">
                                <div class="item-detail-label">PRIX HT</div>
                                <div class="item-detail-value">{{ number_format($item->price_ht, 2) }} DH</div>
                            </div>
                            <div class="item-detail">
                                <div class="item-detail-label">TVA</div>
                                <div class="item-detail-value" style="color: #4f46e5;">{{ $item->tva_rate }}%</div>
                            </div>
                            <div class="item-detail">
                                <div class="item-detail-label">TOTAL TTC</div>
                                <div class="item-detail-value ttc">{{ number_format($item->montant_ttc, 2) }} DH</div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                <!-- Totals Card -->
                <div class="totals-card">
                    <div class="totals-header">
                        <span style="font-size: 32px;">💰</span>
                        <h2>Montants</h2>
                    </div>

                    <div class="totals-content">
                        <div class="total-row">
                            <span class="total-label">Total HT</span>
                            <span class="total-value">{{ number_format($devis->montant_ht, 2) }} DH</span>
                        </div>
                        <div class="total-row">
                            <span class="total-label">Total TVA</span>
                            <span class="total-value">{{ number_format($devis->montant_tva, 2) }} DH</span>
                        </div>
                        <div class="total-ttc-row">
                            <span class="total-ttc-label">Total TTC</span>
                            <span class="total-ttc-value">{{ number_format($devis->montant_ttc, 2) }} DH</span>
                        </div>
                    </div>
                </div>

                <!-- Notes & Conditions -->
                @if($devis->notes || $devis->conditions)
                <div class="notes-card">
                    <h2>Notes & Conditions</h2>
                    
                    @if($devis->notes)
                    <div class="notes-section">
                        <div class="notes-label">NOTES</div>
                        <div class="notes-content">{{ $devis->notes }}</div>
                    </div>
                    @endif

                    @if($devis->conditions)
                    <div class="notes-section">
                        <div class="notes-label">CONDITIONS</div>
                        <div class="conditions-content">{{ $devis->conditions }}</div>
                    </div>
                    @endif
                </div>
                @endif
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            &copy; {{ date('Y') }} Votre Entreprise • Tous droits réservés
        </div>
    </div>
</body>
</html>