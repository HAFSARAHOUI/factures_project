<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Reçu de Paiement - {{ $payment->reference ?? $payment->id }}</title>
    <style>
        /* SIMPLIFIED CSS FOR DOMPDF COMPATIBILITY */
        body {
            font-family: 'Courier New', monospace;
            max-width: 260px; /* Narrow width to match thermal roll */
            margin: 0 auto;
            padding: 12px 8px;
            background: #ffffff;
            color: #333333;
            font-size: 11px;
        }
        
        .receipt-container {
            /* No outer border so it looks like a simple receipt on paper */
            border: none;
            border-radius: 0;
            padding: 0;
            background: #ffffff;
        }
        
        /* Company header */
        .company-header {
            text-align: center;
            padding-bottom: 20px;
            border-bottom: 2px dashed #999999;
            margin-bottom: 20px;
        }
        
        .company-logo {
            max-width: 120px;
            max-height: 80px;
            margin-bottom: 10px;
        }
        
        .company-name {
            font-size: 14px;
            font-weight: bold;
            margin: 4px 0;
            text-transform: uppercase;
        }
        
        .company-info {
            font-size: 9px;
            color: #666666;
            line-height: 1.4;
        }
        
        /* Receipt title */
        .receipt-title {
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            margin: 16px 0 4px 0;
            letter-spacing: 2px;
        }
        
        .receipt-subtitle {
            text-align: center;
            font-size: 9px;
            color: #666666;
            margin-bottom: 14px;
        }
        
        /* Dashed separator */
        .separator {
            border-top: 2px dashed #999999;
            margin: 10px 0;
        }
        
        /* Receipt details */
        .receipt-info {
            margin: 15px 0;
        }
        
        /* REPLACED FLEX WITH TABLES */
        .info-row {
            display: table;
            width: 100%;
            padding: 5px 0;
            font-size: 11px;
        }
        
        .info-label {
            display: table-cell;
            width: 40%;
            font-weight: bold;
            text-transform: uppercase;
            color: #555555;
        }
        
        .info-value {
            display: table-cell;
            width: 60%;
            text-align: right;
        }
        
        /* Items section */
        .items-section {
            margin: 20px 0;
        }
        
        /* REPLACED FLEX WITH TABLES */
        .item-row {
            display: table;
            width: 100%;
            padding: 6px 0;
            font-size: 11px;
        }
        
        .item-name {
            display: table-cell;
            width: 70%;
        }
        
        .item-price {
            display: table-cell;
            width: 30%;
            text-align: right;
            font-weight: bold;
        }
        
        /* Payment details box */
        .payment-details {
            background: #f5f5f5;
            padding: 10px;
            margin: 14px 0;
            border-radius: 4px;
            border: 1px solid #dddddd;
        }
        
        /* Total section */
        .totals-section {
            margin: 20px 0;
        }
        
        /* REPLACED FLEX WITH TABLES */
        .total-row {
            display: table;
            width: 100%;
            padding: 4px 0;
            font-size: 11px;
        }
        
        .total-label {
            display: table-cell;
            width: 50%;
        }
        
        .total-value {
            display: table-cell;
            width: 50%;
            text-align: right;
        }
        
        .grand-total {
            font-size: 14px;
            font-weight: bold;
            border-top: 2px solid #333333;
            border-bottom: 2px solid #333333;
            padding: 8px 0;
            margin-top: 8px;
        }
        
        /* Thank you message */
        .thank-you {
            text-align: center;
            font-weight: bold;
            margin: 14px 0;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        /* Barcode */
        .barcode {
            text-align: center;
            margin: 14px 0;
        }
        
        .barcode-image {
            width: 150px;
            height: 40px;
            background-color: #000000;
            margin: 0 auto;
        }
        
        .barcode-text {
            font-size: 8px;
            margin-top: 5px;
            letter-spacing: 2px;
        }
        
        /* Footer */
        .receipt-footer {
            text-align: center;
            font-size: 8px;
            color: #999999;
            margin-top: 14px;
            padding-top: 10px;
            border-top: 2px dashed #999999;
        }
        
        /* Method specific details */
        .method-details {
            background: #fafafa;
            padding: 10px;
            margin: 10px 0;
            border-left: 3px solid #333333;
            font-size: 10px;
        }
        
        .method-details-title {
            font-weight: bold;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        
        .method-details-row {
            padding: 2px 0;
        }
        
        /* Removed unsupported properties */
        /* .receipt-container:before { ... } - REMOVED complex background gradients */
        
        /* Added for tables */
        .table {
            display: table;
            width: 100%;
        }
        
        .table-row {
            display: table-row;
        }
        
        .table-cell {
            display: table-cell;
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        
        <!-- Company Header with Logo (from Company model) -->
        <div class="company-header">
            @php
                // Prefer the same company info source as invoices
                $logoBase64 = null;
                if (isset($company) && $company && $company->logo) {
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
                            // Ignore logo errors on receipt
                        }
                    }
                }
            @endphp

            @if($logoBase64)
                <img src="{{ $logoBase64 }}" alt="{{ $company->raison_sociale }}" class="company-logo">
            @endif

            <div class="company-name">
                {{ $company->raison_sociale ?? 'VOTRE ENTREPRISE' }}
            </div>

            <div class="company-info">
                @if(!empty($company->adresse))
                    {{ $company->adresse }}<br>
                @endif
                @if(!empty($company->telephone))
                    Tél: {{ $company->telephone }}
                @endif
                @if(!empty($company->email))
                    @if(!empty($company->telephone)) | @endif
                    Email: {{ $company->email }}
                @endif
                @if(!empty($company->adresse) || !empty($company->telephone) || !empty($company->email))
                    <br>
                @endif
                @if(!empty($company->ice) || !empty($company->rc) || !empty($company->if))
                    @if(!empty($company->ice))
                        ICE: {{ $company->ice }}
                    @endif
                    @if(!empty($company->rc))
                        @if(!empty($company->ice)) | @endif
                        RC: {{ $company->rc }}
                    @endif
                    @if(!empty($company->if))
                        @if(!empty($company->ice) || !empty($company->rc)) | @endif
                        IF: {{ $company->if }}
                    @endif
                @endif
            </div>
        </div>
        
        <!-- Receipt Title -->
        <div class="receipt-title">*** REÇU ***</div>
        <div class="receipt-subtitle">
            CAISSIER #{{ $user->id ?? '1' }} &nbsp;&nbsp;&nbsp; 
            {{ \Carbon\Carbon::parse($payment->date_paiement)->format('d/m/Y - H:i') }}
        </div>
        
        <div class="separator"></div>
        
        <!-- Client & Invoice Info -->
        <div class="receipt-info">
            <div class="info-row">
                <div class="info-label">Client:</div>
                <div class="info-value">{{ $client->nom ?? $client->raison_sociale ?? $payment->client_name ?? 'Client' }}</div>
            </div>
            
            @if($invoice && $invoice->numero)
            <div class="info-row">
                <div class="info-label">Facture N°:</div>
                <div class="info-value">{{ $invoice->numero }}</div>
            </div>
            @endif
            
            <div class="info-row">
                <div class="info-label">Référence:</div>
                <div class="info-value">{{ $payment->reference ?? $payment->id }}</div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Méthode:</div>
                <div class="info-value">{{ $methodLabels[$payment->methode] ?? $payment->methode }}</div>
            </div>
        </div>
        
        <div class="separator"></div>
        
        <!-- Items Section (if invoice exists) -->
        @if($invoice)
        <div class="items-section">
            <div class="item-row" style="font-weight: bold; border-bottom: 1px solid #cccccc;">
                <div class="item-name">ARTICLE</div>
                <div class="item-price">MONTANT</div>
            </div>
            
            <div class="item-row">
                <div class="item-name">Facture {{ $invoice->numero }}</div>
                <div class="item-price">{{ number_format($invoice->montant_ttc, 2) }} DH</div>
            </div>
            
            @if($invoice->montant_paye > 0 && $invoice->montant_paye != $payment->montant)
            <div class="item-row" style="color: #666666;">
                <div class="item-name">&nbsp;&nbsp;Déjà payé</div>
                <div class="item-price">-{{ number_format($invoice->montant_paye - $payment->montant, 2) }} DH</div>
            </div>
            @endif
        </div>
        
        <div class="separator"></div>
        @endif
        
        <!-- Totals Section -->
        <div class="totals-section">
            @if($invoice)
            <div class="total-row">
                <div class="total-label">SOUS-TOTAL</div>
                <div class="total-value">{{ number_format($invoice->montant_ttc, 2) }} DH</div>
            </div>
            @endif
            
            <div class="total-row grand-total">
                <div class="total-label">MONTANT PAYÉ</div>
                <div class="total-value">{{ number_format($payment->montant, 2) }} DH</div>
            </div>
            
            @if($invoice && ($invoice->montant_ttc - $invoice->montant_paye) > 0)
            <div class="total-row" style="color: #d9534f;">
                <div class="total-label">RESTE À PAYER</div>
                <div class="total-value">{{ number_format($invoice->montant_ttc - $invoice->montant_paye, 2) }} DH</div>
            </div>
            @endif
        </div>
        
        <div class="separator"></div>
        
        <!-- Payment Method Specific Details -->
        @if($payment->methode === 'cheque' && $cheque_details)
        <div class="method-details">
            <div class="method-details-title">Détails du Chèque</div>
            @if(isset($cheque_details['numero']))
            <div class="method-details-row">Numéro: {{ $cheque_details['numero'] }}</div>
            @endif
            @if(isset($cheque_details['banque']))
            <div class="method-details-row">Banque: {{ $cheque_details['banque'] }}</div>
            @endif
            @if(isset($cheque_details['date']))
            <div class="method-details-row">Date: {{ $cheque_details['date'] }}</div>
            @endif
        </div>
        @elseif($payment->methode === 'carte' && $carte_details)
        <div class="method-details">
            <div class="method-details-title">Détails Carte Bancaire</div>
            @if(isset($carte_details['type']))
            <div class="method-details-row">Type: {{ $carte_details['type'] }}</div>
            @endif
            @if(isset($carte_details['last4']))
            <div class="method-details-row">Carte: **** **** **** {{ $carte_details['last4'] }}</div>
            @endif
        </div>
        @elseif($payment->methode === 'virement' && $virement_details)
        <div class="method-details">
            <div class="method-details-title">Détails Virement</div>
            @if(isset($virement_details['reference']))
            <div class="method-details-row">Référence: {{ $virement_details['reference'] }}</div>
            @endif
            @if(isset($virement_details['banque']))
            <div class="method-details-row">Banque: {{ $virement_details['banque'] }}</div>
            @endif
        </div>
        @endif
        
        <!-- Notes -->
        @if($payment->notes)
        <div class="payment-details">
            <strong>Notes:</strong><br>
            {{ $payment->notes }}
        </div>
        @endif
        
        <div class="separator"></div>
        
        <!-- Thank You Message -->
        <div class="thank-you">
            MERCI DE VOTRE CONFIANCE !
        </div>
        
        <div class="separator"></div>
        
        <!-- Barcode -->
        <div class="barcode">
            <div class="barcode-image"></div>
            <div class="barcode-text">{{ $payment->reference ?? str_pad($payment->id, 12, '0', STR_PAD_LEFT) }}</div>
        </div>
        
        <!-- Footer -->
        <div class="receipt-footer">
            Document généré le {{ $date }}<br>
            Ce reçu est valable comme preuve de paiement<br>
            En cas de problème, veuillez contacter le service client
        </div>
        
    </div>
</body>
</html>