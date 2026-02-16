<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Avoir - {{ $avoir->numero ?? 'N/A' }}</title>
    <style>
        /* ========== RESET & BASE STYLES ========== */
        * { margin: 0; padding: 0; }
        
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9px;
            line-height: 1.3;
            color: #333;
            background: #ffffff;
        }
        
        @page {
            margin: 15mm;
            size: A4 portrait;
        }
        
        .page-container {
            width: 100%;
            max-width: 180mm;
            margin: 0 auto;
            position: relative;
            min-height: 257mm;
            padding-bottom: 40mm;
        }
        
        /* ========== UTILITY CLASSES ========== */
        .clearfix:after {
            content: "";
            display: table;
            clear: both;
        }
        
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .text-left { text-align: left !important; }
        
        /* ========== HEADER SECTION ========== */
        .invoice-header {
            width: 100%;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #4CAF50; /* Vert pour les avoirs */
        }
        
        .company-info {
            width: 55%;
            float: left;
        }
        
        .invoice-title-block {
            width: 43%;
            float: right;
            text-align: right;
        }
        
        .company-logo {
            max-width: 120px;
            max-height: 50px;
            margin-bottom: 8px;
        }
        
        .company-name {
            font-size: 16px;
            font-weight: bold;
            color: #4CAF50; /* Vert pour les avoirs */
            margin-bottom: 8px;
        }
        
        .company-details {
            font-size: 9px;
            color: #555;
            line-height: 1.5;
            background: #f5f5f5;
            padding: 8px;
            border-radius: 4px;
            border: 1px solid #e0e0e0;
        }
        
        .company-details-line {
            display: block;
            margin-bottom: 3px;
            padding: 2px 0;
            border-bottom: 1px dashed #e0e0e0;
        }
        
        .company-details-line:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        
        .invoice-main-title {
            font-size: 28px;
            color: #4CAF50; /* Vert pour les avoirs */
            font-weight: bold;
            margin-bottom: 4px;
        }
        
        .invoice-number {
            font-size: 11px;
            color: #7f8c8d;
            margin-bottom: 8px;
        }
        
        .invoice-meta {
            font-size: 9px;
            background: #f8f9fa;
            padding: 8px;
            display: inline-block;
            border: 1px solid #e0e0e0;
            border-left: 3px solid #4CAF50; /* Vert pour les avoirs */
        }
        
        .meta-item {
            margin-bottom: 3px;
        }
        
        .meta-label {
            font-weight: bold;
            color: #2c3e50;
            display: inline-block;
            width: 55px;
        }
        
        /* ========== CLIENT & BILLING SECTIONS ========== */
        .client-billing-container {
            width: 100%;
            margin-bottom: 12px;
        }
        
        .client-section {
            width: 48%;
            float: left;
            margin-right: 4%;
        }
        
        .billing-section {
            width: 48%;
            float: right;
        }
        
        .info-card {
            background: #fafbfc;
            padding: 10px;
            border: 1px solid #dee2e6;
            border-left: 3px solid #4CAF50; /* Vert pour les avoirs */
            min-height: 90px;
        }
        
        .section-title {
            font-size: 10px;
            color: #4CAF50; /* Vert pour les avoirs */
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 8px;
            padding-bottom: 4px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .info-content {
            font-size: 9px;
            color: #444;
            line-height: 1.4;
        }
        
        .info-content p {
            margin-bottom: 3px;
            padding-bottom: 3px;
            border-bottom: 1px dashed #f0f0f0;
        }
        
        .info-content p:last-child {
            border-bottom: none;
        }
        
        .info-content .highlight {
            color: #2c3e50;
            font-weight: bold;
        }
        
        /* ========== AVOIR DETAILS SECTION ========== */
        .avoir-details-section {
            width: 100%;
            margin-bottom: 12px;
        }
        
        .details-card {
            background: #fafbfc;
            padding: 12px;
            border: 1px solid #dee2e6;
            border-left: 3px solid #4CAF50; /* Vert pour les avoirs */
            margin-bottom: 10px;
        }
        
        .details-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #dee2e6;
            background: #ffffff;
            font-size: 8px;
            margin-top: 5px;
        }
        
        .details-table th {
            padding: 8px 4px;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            color: white;
            background: #4CAF50; /* Vert pour les avoirs */
            border-right: 1px solid #388E3C;
            text-align: left;
        }
        
        .details-table th:last-child {
            border-right: none;
        }
        
        .details-table td {
            padding: 6px 4px;
            font-size: 8px;
            color: #495057;
            border-bottom: 1px solid #e9ecef;
            border-right: 1px solid #e9ecef;
            vertical-align: middle;
        }
        
        .details-table td:last-child {
            border-right: none;
        }
        
        .details-table tbody tr:nth-child(even) {
            background-color: #f8fafb;
        }
        
        /* ========== MOTIF SECTION ========== */
        .motif-section {
            background: #E8F5E9; /* Vert clair pour motif */
            border-left: 3px solid #4CAF50;
            padding: 10px 12px;
            margin-bottom: 12px;
        }
        
        .motif-title {
            font-size: 9px;
            color: #4CAF50;
            text-transform: uppercase;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .motif-text {
            font-size: 9px;
            color: #2E7D32;
            font-style: italic;
        }
        
        /* ========== FINANCIAL DETAILS TABLE ========== */
        .financial-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #dee2e6;
            background: #ffffff;
            font-size: 8px;
            margin-bottom: 15px;
        }
        
        .financial-table th {
            padding: 8px 4px;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            color: white;
            background: #4CAF50; /* Vert pour les avoirs */
            border-right: 1px solid #388E3C;
            text-align: left;
        }
        
        .financial-table th.text-center {
            text-align: center;
        }
        
        .financial-table th.text-right {
            text-align: right;
        }
        
        .financial-table th:last-child {
            border-right: none;
        }
        
        .financial-table td {
            padding: 8px 4px;
            font-size: 9px;
            color: #495057;
            border-bottom: 1px solid #e9ecef;
            border-right: 1px solid #e9ecef;
            vertical-align: middle;
        }
        
        .financial-table td:last-child {
            border-right: none;
        }
        
        .financial-table tbody tr:last-child td {
            border-bottom: none;
        }
        
        /* ========== TOTALS SECTION (WITH GREEN HEADERS) ========== */
        .totals-section {
            width: 100%;
            margin-bottom: 12px;
            text-align: right;
        }
        
        .totals-card {
            width: 260px;
            border: 1px solid #dee2e6;
            display: inline-block;
            background: #ffffff;
        }
        
        .total-row {
            width: 100%;
            padding: 6px 10px;
            font-size: 9px;
            border-bottom: 1px solid #e9ecef;
            background: #ffffff;
        }
        
        .total-row:nth-child(odd) {
            background-color: #f8f9fa;
        }
        
        .total-row.ht-row {
            border-top: 2px solid #adb5bd;
            font-weight: bold;
        }
        
        .total-row.final-row {
            background: #4CAF50; /* Vert pour les avoirs */
            color: white;
            font-size: 10px;
            font-weight: bold;
            border: none;
        }
        
        .total-label {
            color: #495057;
            float: left;
            width: 55%;
            text-align: left;
        }
        
        .total-value {
            font-weight: bold;
            color: #2c3e50;
            float: right;
            width: 43%;
            text-align: right;
        }
        
        .total-row.final-row .total-label,
        .total-row.final-row .total-value {
            color: white;
        }
        
        /* ========== AMOUNT IN WORDS ========== */
        .amount-words-section {
            background: #E8F5E9; /* Vert clair */
            border-left: 3px solid #4CAF50;
            padding: 8px 12px;
            margin-bottom: 10px;
        }
        
        .amount-words-title {
            font-size: 8px;
            color: #4CAF50;
            text-transform: uppercase;
            font-weight: bold;
            margin-bottom: 4px;
        }
        
        .amount-words-text {
            font-size: 9px;
            color: #2E7D32;
            font-weight: bold;
            font-style: italic;
        }
        
        /* ========== LEGAL NOTES ========== */
        .legal-notes-section {
            background: #f8f9fa;
            padding: 8px 12px;
            margin-bottom: 10px;
            border: 1px solid #e0e0e0;
            font-size: 8px;
            color: #424242;
            line-height: 1.4;
            border-left: 3px solid #4CAF50;
        }
        
        .notes-title {
            font-weight: bold;
            margin-bottom: 4px;
            color: #4CAF50;
        }
        
        /* ========== SIGNATURE ========== */
        .signature-section {
            margin-bottom: 15px;
            padding-top: 10px;
        }
        
        .signature-box {
            width: 180px;
            float: right;
            background: #fafafa;
            padding: 12px;
            border: 2px dashed #90a4ae;
            text-align: center;
            min-height: 60px;
        }
        
        .signature-placeholder {
            font-size: 9px;
            color: #607d8b;
            font-weight: bold;
            margin-top: 20px;
        }
        
        /* ========== FOOTER (ORGANIZED) ========== */
        .invoice-footer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            border-top: 2px solid #4CAF50; /* Vert pour les avoirs */
            padding-top: 8px;
            background: #f8f9fa;
        }
        
        .footer-company-name {
            text-align: center;
            font-size: 10px;
            font-weight: bold;
            color: #4CAF50; /* Vert pour les avoirs */
            margin-bottom: 6px;
        }
        
        .footer-details {
            width: 100%;
            margin-bottom: 6px;
        }
        
        .footer-row {
            width: 100%;
            text-align: center;
            margin-bottom: 3px;
            font-size: 7px;
            color: #555;
        }
        
        .footer-item {
            display: inline-block;
            margin: 0 8px;
        }
        
        .footer-label {
            color: #4CAF50; /* Vert pour les avoirs */
            font-weight: bold;
        }
        
        .footer-bottom {
            text-align: center;
            font-size: 7px;
            color: #888;
            padding-top: 5px;
            border-top: 1px solid #ddd;
        }
        
        /* ========== PRINT STYLES ========== */
        @media print {
            body {
                font-size: 8pt;
            }
            
            .page-container {
                page-break-after: always;
            }
            
            .invoice-footer {
                position: fixed;
                bottom: 0;
            }
        }
        
        /* ========== STATUT BADGE ========== */
        .status-badge {
            display: inline-block;
            background: #4CAF50;
            color: white;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 8px;
            font-weight: bold;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="page-container">
        <!-- ========== HEADER ========== -->
        <div class="invoice-header clearfix">
            <div class="company-info">
                @php
                    $logoBase64 = null;
                    if (isset($has_logo) && $has_logo && isset($logo_base64)) {
                        $logoBase64 = $logo_base64;
                    } elseif (isset($company->logo) && $company->logo) {
                        $logoPath = null;
                        $possiblePaths = [
                            public_path($company->logo),
                            storage_path('app/public/' . $company->logo),
                            storage_path('app/' . $company->logo),
                            base_path('public/' . $company->logo),
                        ];
                        
                        foreach ($possiblePaths as $path) {
                            if (file_exists($path)) {
                                $logoPath = $path;
                                break;
                            }
                        }
                        
                        if ($logoPath && file_exists($logoPath)) {
                            try {
                                $imageData = file_get_contents($logoPath);
                                $mimeType = mime_content_type($logoPath);
                                $logoBase64 = 'data:' . $mimeType . ';base64,' . base64_encode($imageData);
                            } catch (Exception $e) {
                                // Logo loading error
                            }
                        }
                    }
                @endphp

                @if($logoBase64)
                    <img src="{{ $logoBase64 }}" alt="{{ $company->raison_sociale ?? 'Entreprise' }}" class="company-logo">
                @endif
                
                <div class="company-name">{{ $company->raison_sociale ?? 'VOTRE ENTREPRISE' }}</div>
                
                <div class="company-details">
                    @if(isset($company->adresse) && $company->adresse)
                        <span class="company-details-line">
                            <strong>Adresse:</strong> {{ $company->adresse }}
                        </span>
                    @endif
                    @if(isset($company->telephone) && $company->telephone)
                        <span class="company-details-line">
                            <strong>Téléphone:</strong> {{ $company->telephone }}
                        </span>
                    @endif
                    @if(isset($company->email) && $company->email)
                        <span class="company-details-line">
                            <strong>Email:</strong> {{ $company->email }}
                        </span>
                    @endif
                    @if(isset($company->site_web) && $company->site_web)
                        <span class="company-details-line">
                            <strong>Site web:</strong> {{ $company->site_web }}
                        </span>
                    @endif
                    @if(isset($company->ice) && $company->ice)
                        <span class="company-details-line">
                            <strong>ICE:</strong> {{ $company->ice }}
                        </span>
                    @endif
                    @if(isset($company->rc) && $company->rc)
                        <span class="company-details-line">
                            <strong>RC:</strong> {{ $company->rc }}
                        </span>
                    @endif
                    @if(isset($company->if) && $company->if)
                        <span class="company-details-line">
                            <strong>IF:</strong> {{ $company->if }}
                        </span>
                    @endif
                </div>
            </div>
            
         <div class="invoice-title-block">
    <div class="invoice-main-title">NOTE DE CRÉDIT</div>
    <div class="invoice-number">N° {{ $avoir->numero ?? 'N/A' }}</div>
    
    <!-- Add spacing wrapper -->
    <div style="margin-top: 15px;"> <!-- Adjust the margin value as needed -->
        <div class="status-badge">ÉMIS</div>
    </div>
    
    <div class="invoice-meta">
        <div class="meta-item">
            <span class="meta-label">Date:</span> {{ isset($avoir->date_emission) ? \Carbon\Carbon::parse($avoir->date_emission)->format('d/m/Y') : date('d/m/Y') }}
        </div>
        @if(isset($facture->numero) && $facture->numero)
            <div class="meta-item">
                <span class="meta-label">Facture:</span> {{ $facture->numero }}
            </div>
        @endif
        <!-- @if(isset($avoir->type) && $avoir->type)
            <div class="meta-item">
                <span class="meta-label">Type:</span> {{ ucfirst($avoir->type) }}
            </div>
        @endif -->
    </div>
</div>
        </div>
        
        <!-- ========== CLIENT & BILLING INFO ========== -->
        <div class="client-billing-container clearfix">
            <div class="client-section">
                <div class="info-card">
                    <div class="section-title">Client</div>
                    <div class="info-content">
                        <p class="highlight">{{ $client->raison_sociale ?? ($client->nom ?? 'Client non spécifié') }}</p>
                        @if(isset($client->adresse) && $client->adresse)
                            <p><strong>Adresse:</strong> {{ $client->adresse }}</p>
                        @endif
                        @if(isset($client->ville) && $client->ville)
                            <p><strong>Ville:</strong> {{ $client->ville }}{{ isset($client->code_postal) ? ', ' . $client->code_postal : '' }}</p>
                        @endif
                        @if(isset($client->telephone) && $client->telephone)
                            <p><strong>Tél:</strong> {{ $client->telephone }}</p>
                        @endif
                        @if(isset($client->email) && $client->email)
                            <p><strong>Email:</strong> {{ $client->email }}</p>
                        @endif
                        @if(isset($client->ice) && $client->ice)
                            <p><strong>ICE:</strong> {{ $client->ice }}</p>
                        @endif
                    </div>
                </div>
            </div>
            
            <div class="billing-section">
                <div class="info-card">
                    <div class="section-title">Informations</div>
                    <div class="info-content">
                        <p><strong>Avoir:</strong> {{ $avoir->numero ?? 'N/A' }}</p>
                        <p><strong>Date:</strong> {{ isset($avoir->date_emission) ? \Carbon\Carbon::parse($avoir->date_emission)->format('d/m/Y') : 'N/A' }}</p>
                        @if(isset($facture->numero) && $facture->numero)
                            <p><strong>Facture:</strong> {{ $facture->numero }}</p>
                        @endif
                        @if(isset($facture->date_emission) && $facture->date_emission)
                            <p><strong>Date Facture:</strong> {{ \Carbon\Carbon::parse($facture->date_emission)->format('d/m/Y') }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        
        <!-- ========== AVOIR DETAILS ========== -->
        <div class="avoir-details-section">
            <div class="details-card">
                <div class="section-title">Détails de l'Avoir</div>
                <table class="details-table">
                    <thead>
                        <tr>
                            <th style="width: 25%;">Facture Associée</th>
                            <th style="width: 20%;">Date Facture</th>
                            <th style="width: 20%;">Date Avoir</th>
                            <th style="width: 35%;">Type</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>{{ $facture->numero ?? 'N/A' }}</td>
                            <td>{{ isset($facture->date_emission) ? \Carbon\Carbon::parse($facture->date_emission)->format('d/m/Y') : 'N/A' }}</td>
                            <td>{{ isset($avoir->date_emission) ? \Carbon\Carbon::parse($avoir->date_emission)->format('d/m/Y') : 'N/A' }}</td>
                            <td>
                                @php
                                    $motif = strtolower($avoir->motif ?? '');
                                    if (str_contains($motif, 'remboursement')) echo 'Remboursement';
                                    elseif (str_contains($motif, 'annulation')) echo 'Annulation';
                                    elseif (str_contains($motif, 'réduction') || str_contains($motif, 'reduction')) echo 'Réduction';
                                    elseif (str_contains($motif, 'retour')) echo 'Retour';
                                    elseif (str_contains($motif, 'erreur') || str_contains($motif, 'correction')) echo 'Correction';
                                    else echo 'Autre';
                                @endphp
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- ========== MOTIF ========== -->
        @if(isset($avoir->motif) && $avoir->motif)
            <div class="motif-section">
                <div class="motif-title">Motif de l'Avoir</div>
                <div class="motif-text">{{ $avoir->motif }}</div>
            </div>
        @endif
        
        <!-- ========== FINANCIAL DETAILS ========== -->
        <div class="financial-table-container">
            <table class="financial-table">
                <thead>
                    <tr>
                        <th style="width: 40%;">Description</th>
                        <th class="text-right" style="width: 20%;">Montant HT</th>
                        <th class="text-right" style="width: 20%;">TVA</th>
                        <th class="text-right" style="width: 20%;">Montant TTC</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Montant de l'avoir</td>
                        <td class="text-right">{{ number_format($avoir->montant_ht ?? 0, 2, ',', ' ') }} DH</td>
                        <td class="text-right">{{ number_format($avoir->montant_tva ?? 0, 2, ',', ' ') }} DH</td>
                        <td class="text-right">{{ number_format($avoir->montant_ttc ?? 0, 2, ',', ' ') }} DH</td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <!-- ========== TOTALS SECTION ========== -->
        <div class="totals-section">
            <div class="totals-card">
                <div class="total-row ht-row clearfix">
                    <span class="total-label">Total HT</span>
                    <span class="total-value">{{ number_format($avoir->montant_ht ?? 0, 2, ',', ' ') }} DH</span>
                </div>
                <div class="total-row clearfix">
                    <span class="total-label">Total TVA</span>
                    <span class="total-value">{{ number_format($avoir->montant_tva ?? 0, 2, ',', ' ') }} DH</span>
                </div>
                <div class="total-row final-row clearfix">
                    <span class="total-label">MONTANT DE L'AVOIR</span>
                    <span class="total-value">{{ number_format($avoir->montant_ttc ?? 0, 2, ',', ' ') }} DH</span>
                </div>
            </div>
        </div>
        
        <!-- ========== AMOUNT IN WORDS ========== -->
        <div class="amount-words-section">
            <div class="amount-words-title">Arrêté la présente note de crédit à la somme de:</div>
            <div class="amount-words-text">
                @php
                    // French number to words function
                    function nombreEnLettres($nombre) {
                        $unites = ['', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf'];
                        $dizaines = ['', 'dix', 'vingt', 'trente', 'quarante', 'cinquante', 'soixante', 'soixante', 'quatre-vingt', 'quatre-vingt'];
                        $centaines = ['', 'cent', 'deux cents', 'trois cents', 'quatre cents', 'cinq cents', 'six cents', 'sept cents', 'huit cents', 'neuf cents'];
                        $exceptions = [
                            11 => 'onze', 12 => 'douze', 13 => 'treize', 14 => 'quatorze', 15 => 'quinze',
                            16 => 'seize', 17 => 'dix-sept', 18 => 'dix-huit', 19 => 'dix-neuf'
                        ];
                        
                        $nombre = round($nombre, 2);
                        $entier = floor($nombre);
                        $decimal = round(($nombre - $entier) * 100);
                        
                        $resultat = '';
                        
                        // Convert integer part
                        if ($entier >= 1000000) {
                            $millions = floor($entier / 1000000);
                            $resultat .= nombreEnLettresSimple($millions) . ' million' . ($millions > 1 ? 's' : '') . ' ';
                            $entier %= 1000000;
                        }
                        
                        if ($entier >= 1000) {
                            $mille = floor($entier / 1000);
                            if ($mille > 1) {
                                $resultat .= nombreEnLettresSimple($mille) . ' ';
                            }
                            $resultat .= 'mille ';
                            $entier %= 1000;
                        }
                        
                        if ($entier > 0) {
                            $resultat .= nombreEnLettresSimple($entier) . ' ';
                        }
                        
                        $resultat .= 'dirhams';
                        
                        // Add decimal part
                        if ($decimal > 0) {
                            $resultat .= ' et ' . nombreEnLettresSimple($decimal) . ' centimes';
                        }
                        
                        return ucfirst(trim($resultat));
                    }
                    
                    function nombreEnLettresSimple($nombre) {
                        if ($nombre == 0) return 'zéro';
                        
                        $unites = ['', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf'];
                        $dizaines = ['', 'dix', 'vingt', 'trente', 'quarante', 'cinquante', 'soixante', 'soixante-dix', 'quatre-vingt', 'quatre-vingt-dix'];
                        $centaines = ['', 'cent', 'deux cents', 'trois cents', 'quatre cents', 'cinq cents', 'six cents', 'sept cents', 'huit cents', 'neuf cents'];
                        
                        $resultat = '';
                        
                        // Hundreds
                        if ($nombre >= 100) {
                            $cent = floor($nombre / 100);
                            $resultat .= $centaines[$cent] . ' ';
                            $nombre %= 100;
                        }
                        
                        // Tens and units
                        if ($nombre >= 10 && $nombre <= 19) {
                            $exceptions = [10 => 'dix', 11 => 'onze', 12 => 'douze', 13 => 'treize', 14 => 'quatorze', 
                                           15 => 'quinze', 16 => 'seize', 17 => 'dix-sept', 18 => 'dix-huit', 19 => 'dix-neuf'];
                            $resultat .= $exceptions[$nombre];
                        } else {
                            if ($nombre >= 20) {
                                $dizaine = floor($nombre / 10);
                                $resultat .= $dizaines[$dizaine] . ' ';
                                $nombre %= 10;
                                
                                if ($nombre == 1 && $dizaine != 8) {
                                    $resultat .= 'et ';
                                }
                            }
                            
                            if ($nombre > 0) {
                                $resultat .= $unites[$nombre];
                            }
                        }
                        
                        return trim($resultat);
                    }
                    
                    // Display amount in words
                    echo nombreEnLettres($avoir->montant_ttc ?? 0);
                @endphp
            </div>
        </div>
        
        <!-- ========== LEGAL NOTES ========== -->
        <!-- <div class="legal-notes-section">
            <div class="notes-title">Conditions et mentions légales</div>
            <p>1. Cet avoir annule partiellement ou totalement la facture référencée ci-dessus.</p>
            <p>2. Le crédit correspondant sera appliqué sur le prochain règlement ou pourra être remboursé sur demande.</p>
            <p>3. Validité: 12 mois à compter de la date d'émission.</p>
            <p>4. Pour toute réclamation, veuillez contacter notre service client dans les 8 jours suivant la réception.</p>
            <p>5. Cet avoir est soumis aux mêmes conditions générales de vente que la facture d'origine.</p>
        </div> -->
        
        <!-- ========== SIGNATURE ========== -->
        <div class="signature-section clearfix">
            <div class="signature-box">
                <div class="signature-placeholder">Signature et cachet</div>
            </div>
        </div>
        
        <!-- ========== FOOTER ========== -->
        <div class="invoice-footer">
            <div class="footer-company-name">{{ $company->raison_sociale ?? 'VOTRE ENTREPRISE' }}</div>
            
            <div class="footer-details">
                <div class="footer-row">
                    @if(isset($company->adresse) && $company->adresse)
                        <span class="footer-item"><span class="footer-label">Adresse:</span> {{ $company->adresse }}</span>
                    @endif
                    @if(isset($company->telephone) && $company->telephone)
                        <span class="footer-item"><span class="footer-label">Tél:</span> {{ $company->telephone }}</span>
                    @endif
                    @if(isset($company->fax) && $company->fax)
                        <span class="footer-item"><span class="footer-label">Fax:</span> {{ $company->fax }}</span>
                    @endif
                </div>
                
                <div class="footer-row">
                    @if(isset($company->capital) && $company->capital)
                        <span class="footer-item"><span class="footer-label">Capital:</span> {{ $company->capital }} DH</span>
                    @endif
                    @if(isset($company->ice) && $company->ice)
                        <span class="footer-item"><span class="footer-label">ICE:</span> {{ $company->ice }}</span>
                    @endif
                    @if(isset($company->rc) && $company->rc)
                        <span class="footer-item"><span class="footer-label">RC:</span> {{ $company->rc }}</span>
                    @endif
                    @if(isset($company->if) && $company->if)
                        <span class="footer-item"><span class="footer-label">IF:</span> {{ $company->if }}</span>
                    @endif
                </div>
                
                <div class="footer-row">
                    @if(isset($company->tp) && $company->tp)
                        <span class="footer-item"><span class="footer-label">TP:</span> {{ $company->tp }}</span>
                    @endif
                    @if(isset($company->cnss) && $company->cnss)
                        <span class="footer-item"><span class="footer-label">CNSS:</span> {{ $company->cnss }}</span>
                    @endif
                    @if(isset($company->email) && $company->email)
                        <span class="footer-item"><span class="footer-label">Email:</span> {{ $company->email }}</span>
                    @endif
                </div>
            </div>
            
            <div class="footer-bottom">
               Avoir généré le {{ now()->format('d/m/Y à H:i') }}
            </div>
        </div>
    </div>
</body>
</html>