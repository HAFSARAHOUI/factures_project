<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Devis - {{ $devis->numero }}</title>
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
            border-bottom: 2px solid #d32f2f;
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
            color: #d32f2f;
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
            color: #d32f2f;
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
            border-left: 3px solid #d32f2f;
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
            border-left: 3px solid #d32f2f;
            min-height: 90px;
        }
        
        .section-title {
            font-size: 10px;
            color: #d32f2f;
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
        
        /* ========== ITEMS TABLE (WITH RED HEADERS) ========== */
        .table-container {
            margin-bottom: 12px;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #dee2e6;
            background: #ffffff;
            font-size: 8px;
        }
        
        .items-table thead {
            background: #d32f2f;
        }
        
        .items-table th {
            padding: 8px 4px;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            color: white;
            border-right: 1px solid #b71c1c;
            text-align: left;
        }
        
        .items-table th.text-center {
            text-align: center;
        }
        
        .items-table th.text-right {
            text-align: right;
        }
        
        .items-table th:last-child {
            border-right: none;
        }
        
        .items-table td {
            padding: 6px 4px;
            font-size: 8px;
            color: #495057;
            border-bottom: 1px solid #e9ecef;
            border-right: 1px solid #e9ecef;
            vertical-align: middle;
        }
        
        .items-table td:last-child {
            border-right: none;
        }
        
        .items-table tbody tr:nth-child(even) {
            background-color: #f8fafb;
        }
        
        .items-table tbody tr:hover {
            background-color: #f0f7ff;
        }
        
        /* ========== TOTALS SECTION (WITH RED HEADERS) ========== */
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
            background: #d32f2f;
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
            background: #ffebee;
            border-left: 3px solid #d32f2f;
            padding: 8px 12px;
            margin-bottom: 10px;
        }
        
        .amount-words-title {
            font-size: 8px;
            color: #d32f2f;
            text-transform: uppercase;
            font-weight: bold;
            margin-bottom: 4px;
        }
        
        .amount-words-text {
            font-size: 9px;
            color: #b71c1c;
            font-weight: bold;
            font-style: italic;
        }
        
        /* ========== PAYMENT INFO ========== */
        .payment-info-section {
            background: #fff3cd;
            border-left: 3px solid #ffc107;
            padding: 8px 12px;
            margin-bottom: 10px;
            font-size: 8px;
            color: #856404;
        }
        
        /* ========== NOTES SECTION ========== */
        .notes-section {
            background: #f8f9fa;
            padding: 8px 12px;
            margin-bottom: 10px;
            border: 1px solid #e0e0e0;
            font-size: 8px;
            color: #424242;
            line-height: 1.4;
            border-left: 3px solid #d32f2f;
        }
        
        .notes-title {
            font-weight: bold;
            margin-bottom: 4px;
            color: #d32f2f;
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
            border-top: 2px solid #d32f2f;
            padding-top: 8px;
            background: #f8f9fa;
        }
        
        .footer-company-name {
            text-align: center;
            font-size: 10px;
            font-weight: bold;
            color: #d32f2f;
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
            color: #d32f2f;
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
            
            .items-table tbody tr:hover {
                background-color: inherit;
            }
        }
    </style>
</head>
<body>
    <div class="page-container">
        @php
            $client = $devis->client;
            $company = \App\Models\Company::where('user_id', $devis->user_id)->first();
        @endphp

        <!-- ========== HEADER ========== -->
        <div class="invoice-header clearfix">
            <div class="company-info">
                @php
                    $logoBase64 = null;
                    if ($company && isset($company->logo) && $company->logo) {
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
                                // Ignore logo loading errors
                            }
                        }
                    }
                @endphp

                @if($logoBase64)
                    <img src="{{ $logoBase64 }}" alt="{{ $company->raison_sociale ?? '' }}" class="company-logo">
                @endif
                
                @if($company)
                    <div class="company-name">{{ $company->raison_sociale }}</div>
                    
                    <div class="company-details">
                        @if($company->adresse)
                            <span class="company-details-line">
                                <strong>Adresse:</strong> {{ $company->adresse }}
                            </span>
                        @endif
                        @if($company->telephone)
                            <span class="company-details-line">
                                <strong>Téléphone:</strong> {{ $company->telephone }}
                            </span>
                        @endif
                        @if($company->email)
                            <span class="company-details-line">
                                <strong>Email:</strong> {{ $company->email }}
                            </span>
                        @endif
                        @if($company->site_web)
                            <span class="company-details-line">
                                <strong>Site web:</strong> {{ $company->site_web }}
                            </span>
                        @endif
                        @if($company->ice)
                            <span class="company-details-line">
                                <strong>ICE:</strong> {{ $company->ice }}
                            </span>
                        @endif
                        @if($company->rc)
                            <span class="company-details-line">
                                <strong>RC:</strong> {{ $company->rc }}
                            </span>
                        @endif
                        @if($company->if)
                            <span class="company-details-line">
                                <strong>IF:</strong> {{ $company->if }}
                            </span>
                        @endif
                    </div>
                @endif
            </div>
            
            <div class="invoice-title-block">
                <div class="invoice-main-title">DEVIS</div>
                <div class="invoice-number">N° {{ $devis->numero }}</div>
                
                <div class="invoice-meta">
                    <div class="meta-item">
                        <span class="meta-label">Date:</span> {{ \Carbon\Carbon::parse($devis->date_emission)->format('d/m/Y') }}
                    </div>
                    @php
                        $echeance = $devis->date_echeance ?? $devis->date_expiration ?? null;
                    @endphp
                    @if($echeance)
                        <div class="meta-item">
                            <span class="meta-label">Échéance:</span> {{ \Carbon\Carbon::parse($echeance)->format('d/m/Y') }}
                        </div>
                    @endif
                    @if(!empty($devis->code_client))
                        <div class="meta-item">
                            <span class="meta-label">Client:</span> {{ $devis->code_client }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
        
        <!-- ========== CLIENT & BILLING INFO ========== -->
        <div class="client-billing-container clearfix">
            <div class="client-section">
                <div class="info-card">
                    <div class="section-title">Client</div>
                    <div class="info-content">
                        <p class="highlight">{{ $client->raison_sociale ?? $client->nom ?? '' }}</p>
                        @if(!empty($client->address))<p><strong>Adresse:</strong> {{ $client->address }}</p>@endif
                        @if(!empty($client->phone))<p><strong>Tél:</strong> {{ $client->phone }}</p>@endif
                        @if(!empty($client->email))<p><strong>Email:</strong> {{ $client->email }}</p>@endif
                        @if(!empty($client->ice))<p><strong>ICE:</strong> {{ $client->ice }}</p>@endif
                    </div>
                </div>
            </div>
            
            <div class="billing-section">
                <div class="info-card">
                    <div class="section-title">Devis</div>
                    <div class="info-content">
                        <p><strong>Devis:</strong> {{ $devis->numero }}</p>
                        <p><strong>Date:</strong> {{ \Carbon\Carbon::parse($devis->date_emission)->format('d/m/Y') }}</p>
                        @if($echeance)
                            <p><strong>Échéance:</strong> {{ \Carbon\Carbon::parse($echeance)->format('d/m/Y') }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        
        <!-- ========== ITEMS TABLE ========== -->
        <div class="table-container">
            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width: 40%;">Désignation</th>
                        <th class="text-center" style="width: 8%;">Qté</th>
                        <th class="text-right" style="width: 13%;">PU HT</th>
                        <th class="text-right" style="width: 13%;">Montant HT</th>
                        <th class="text-center" style="width: 8%;">TVA</th>
                        <th class="text-right" style="width: 18%;">Montant TTC</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $totalHT = 0;
                        $totalTVA = 0;
                        $totalTTC = 0;
                    @endphp

                    @foreach($devis->items as $item)
                        @php
                            $itemHT = $item->montant_ht ?? ($item->montant_ttc / (1 + $item->tva_rate/100));
                            $itemPUHT = $item->price_ht ?? ($item->price_ttc / (1 + $item->tva_rate/100));
                            $itemTVA = $item->montant_tva ?? ($item->montant_ttc - $itemHT);
                            
                            $totalHT += $itemHT;
                            $totalTVA += $itemTVA;
                            $totalTTC += $item->montant_ttc;
                        @endphp
                        
                        <tr>
                            <td>{{ $item->designation ?? $item->description }}</td>
                            <td class="text-center">{{ number_format($item->quantity, 0, ',', ' ') }}</td>
                            <td class="text-right">{{ number_format($itemPUHT, 2, ',', ' ') }}</td>
                            <td class="text-right">{{ number_format($itemHT, 2, ',', ' ') }}</td>
                            <td class="text-center">{{ number_format($item->tva_rate, 0, ',', ' ') }}%</td>
                            <td class="text-right">{{ number_format($item->montant_ttc, 2, ',', ' ') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        
        <!-- ========== TOTALS SECTION ========== -->
        <div class="totals-section">
            <div class="totals-card">
                <div class="total-row ht-row clearfix">
                    <span class="total-label">Total HT</span>
                    <span class="total-value">{{ number_format($devis->montant_ht ?? $totalHT, 2, ',', ' ') }} MAD</span>
                </div>
                <div class="total-row clearfix">
                    <span class="total-label">Total TVA</span>
                    <span class="total-value">{{ number_format($devis->montant_tva ?? $totalTVA, 2, ',', ' ') }} MAD</span>
                </div>
                @php
                    $netAPayer = $devis->montant_ttc ?? $totalTTC;
                @endphp
                <div class="total-row final-row clearfix">
                    <span class="total-label">TOTAL TTC</span>
                    <span class="total-value">{{ number_format($netAPayer, 2, ',', ' ') }} MAD</span>
                </div>
            </div>
        </div>
        
        <!-- ========== AMOUNT IN WORDS ========== -->
        <div class="amount-words-section">
            <div class="amount-words-title">Arrêté le présent devis à la somme de:</div>
            <div class="amount-words-text">
                @php
                    // Calculate TOTAL TTC amount
                    $netAPayer = $devis->montant_ttc ?? $totalTTC;
                    
                    // French number to words function
                    function nombreEnLettresDevis($nombre) {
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
                        
                        // Convert integer part (simplified: use TTC as whole amount)
                        if ($entier >= 1000000) {
                            $millions = floor($entier / 1000000);
                            $resultat .= $millions == 1 ? 'un million ' : nombreEnLettresDevis($millions) . ' millions ';
                            $entier %= 1000000;
                        }
                        
                        if ($entier >= 1000) {
                            $milliers = floor($entier / 1000);
                            if ($milliers == 1) {
                                $resultat .= 'mille ';
                            } else {
                                $resultat .= nombreEnLettresDevis($milliers) . ' mille ';
                            }
                            $entier %= 1000;
                        }
                        
                        if ($entier > 0) {
                            if ($entier >= 100) {
                                $cent = floor($entier / 100);
                                $resultat .= $centaines[$cent] . ' ';
                                $entier %= 100;
                            }
                            
                            if ($entier >= 20) {
                                $diz = floor($entier / 10);
                                $unit = $entier % 10;
                                
                                if ($diz == 7 || $diz == 9) {
                                    $resultat .= $dizaines[$diz] . '-' . ($unit == 1 ? 'onze' : $exceptions[10 + $unit] ?? $unites[$unit]);
                                } else {
                                    $resultat .= $dizaines[$diz];
                                    if ($unit == 1 && $diz != 8) {
                                        $resultat .= ' et un';
                                    } elseif ($unit > 0) {
                                        $resultat .= '-' . $unites[$unit];
                                    }
                                }
                            } elseif ($entier >= 10) {
                                $resultat .= $exceptions[$entier] ?? '';
                            } else {
                                $resultat .= $unites[$entier];
                            }
                        }
                        
                        $resultat .= ' dirhams';
                        
                        // Add decimal part
                        if ($decimal > 0) {
                            $resultat .= ' et ' . $decimal . ' centimes';
                        }
                        
                        return ucfirst(trim($resultat));
                    }
                    
                    echo nombreEnLettresDevis($netAPayer);
                @endphp
            </div>
        </div>
        
        <!-- ========== PAYMENT INFO ========== -->
        @if($company)
            <div class="payment-info-section">
                <strong>*</strong> Veuillez libeller votre chèque à l'ordre de : <strong>{{ $company->raison_sociale }}</strong>
            </div>
        @endif
        
        <!-- ========== NOTES SECTION ========== -->
        @if(!empty($devis->notes) || !empty($devis->conditions))
            <div class="notes-section">
                <div class="notes-title">N.B.</div>
                @if(!empty($devis->notes))
                    <div>{{ $devis->notes }}</div>
                @endif
                @if(!empty($devis->conditions))
                    <div><strong>Conditions:</strong> {{ $devis->conditions }}</div>
                @endif
            </div>
        @endif
        
        <!-- ========== SIGNATURE ========== -->
        <div class="signature-section clearfix">
            <div class="signature-box">
                <div class="signature-placeholder">Signature et cachet</div>
            </div>
        </div>
        
        <!-- ========== FOOTER ========== -->
        @if($company)
            <div class="invoice-footer">
                <div class="footer-company-name">{{ $company->raison_sociale }}</div>
                
                <div class="footer-details">
                    <div class="footer-row">
                        @if($company->adresse)
                            <span class="footer-item"><span class="footer-label">Adresse:</span> {{ $company->adresse }}</span>
                        @endif
                        @if($company->telephone)
                            <span class="footer-item"><span class="footer-label">Tél:</span> {{ $company->telephone }}</span>
                        @endif
                        @if($company->fax)
                            <span class="footer-item"><span class="footer-label">Fax:</span> {{ $company->fax }}</span>
                        @endif
                    </div>
                    
                    <div class="footer-row">
                        @if($company->capital)
                            <span class="footer-item"><span class="footer-label">Capital:</span> {{ $company->capital }} DH</span>
                        @endif
                        @if($company->ice)
                            <span class="footer-item"><span class="footer-label">ICE:</span> {{ $company->ice }}</span>
                        @endif
                        @if($company->rc)
                            <span class="footer-item"><span class="footer-label">RC:</span> {{ $company->rc }}</span>
                        @endif
                        @if($company->if)
                            <span class="footer-item"><span class="footer-label">IF:</span> {{ $company->if }}</span>
                        @endif
                    </div>
                    
                    <div class="footer-row">
                        @if($company->tp)
                            <span class="footer-item"><span class="footer-label">TP:</span> {{ $company->tp }}</span>
                        @endif
                        @if($company->cnss)
                            <span class="footer-item"><span class="footer-label">CNSS:</span> {{ $company->cnss }}</span>
                        @endif
                        @if($company->email)
                            <span class="footer-item"><span class="footer-label">Email:</span> {{ $company->email }}</span>
                        @endif
                    </div>
                </div>
                
                <div class="footer-bottom">
                    Page 1/1 | Devis généré le {{ now()->format('d/m/Y à H:i') }}
                </div>
            </div>
        @endif
    </div>
</body>
</html>