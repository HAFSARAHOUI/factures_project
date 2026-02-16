<!DOCTYPE html>
<html>
<head>
    <title>Facture {{ $invoice->numero }}</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6; 
            color: #1e293b;
            background-color: #f8fafc;
            margin: 0;
            padding: 0;
        }
        .container { 
            max-width: 650px; 
            margin: 40px auto; 
            background-color: #ffffff;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            border-radius: 8px;
            overflow: hidden;
        }
        .header { 
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: white; 
            padding: 40px 30px; 
            position: relative;
        }
        .header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: #334155;
        }
        .header h1 {
            margin: 0 0 10px 0;
            font-size: 28px;
            font-weight: 600;
            letter-spacing: -0.5px;
        }
        .header p {
            margin: 0;
            font-size: 15px;
            opacity: 0.9;
            font-weight: 300;
        }
        .content { 
            padding: 40px 30px;
        }
        .greeting {
            font-size: 16px;
            color: #334155;
            margin-bottom: 25px;
            line-height: 1.5;
        }
        .greeting strong {
            color: #1e293b;
            font-weight: 600;
        }
        .custom-message {
            background: #f1f5f9;
            padding: 20px;
            border-radius: 6px;
            margin: 25px 0;
            border-left: 4px solid #334155;
        }
        .custom-message p {
            margin: 0;
            color: #334155;
            font-size: 14px;
            line-height: 1.6;
        }
        .info-box { 
            background: #ffffff;
            padding: 0;
            border-radius: 8px; 
            margin: 30px 0;
            border: 1px solid #e2e8f0;
            overflow: hidden;
        }
        .info-box-header {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: white;
            padding: 16px 24px;
            font-size: 16px;
            font-weight: 600;
        }
        .info-box-content {
            padding: 24px;
        }
        ul { 
            list-style: none; 
            padding: 0;
            margin: 0;
        }
        li { 
            padding: 14px 0;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        li:last-child { 
            border-bottom: none;
            padding-bottom: 0;
        }
        .label {
            font-weight: 500;
            color: #334155;
            font-size: 14px;
        }
        .value {
            color: #1e293b;
            font-weight: 600;
            font-size: 14px;
        }
        .total {
            background: linear-gradient(135deg, #334155 0%, #0d9488 100%);
            color: white;
            padding: 20px 24px;
            margin: 20px -24px -24px -24px;
            border-radius: 0 0 8px 8px;
        }
        .total .label {
            color: white;
            font-size: 15px;
            font-weight: 500;
        }
        .total .value {
            color: white;
            font-size: 24px;
            font-weight: 700;
        }
        .payment-instructions {
            background: #f8fafc;
            padding: 24px;
            border-radius: 6px;
            margin: 25px 0;
            border-left: 4px solid #334155;
        }
        .payment-instructions strong {
            color: #1e293b;
            font-size: 15px;
            display: block;
            margin-bottom: 12px;
            font-weight: 600;
        }
        .payment-instructions p {
            color: #334155;
            margin: 0;
            font-size: 14px;
            line-height: 1.7;
        }
        .notes-section {
            background: #fef3c7;
            padding: 24px;
            border-radius: 6px;
            margin: 25px 0;
            border-left: 4px solid #f59e0b;
        }
        .notes-section h4 {
            margin: 0 0 12px 0;
            color: #92400e;
            font-size: 15px;
            font-weight: 600;
        }
        .notes-section p {
            margin: 0;
            color: #78350f;
            font-size: 14px;
            line-height: 1.6;
        }
        .signature {
            margin-top: 40px;
            padding-top: 25px;
            border-top: 2px solid #e2e8f0;
        }
        .signature p {
            margin: 0 0 8px 0;
            color: #64748b;
            font-size: 14px;
        }
        .signature-name {
            color: #334155;
            font-weight: 600;
            font-size: 16px;
        }
        .company-info {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            padding: 24px;
            border-radius: 6px;
            margin-top: 25px;
            font-size: 13px;
            color: #334155;
            border: 1px solid #e2e8f0;
        }
        .company-info strong {
            color: #1e293b;
            display: block;
            margin-bottom: 10px;
            font-size: 15px;
            font-weight: 600;
        }
        .company-info-line {
            margin: 6px 0;
            display: flex;
            align-items: center;
        }
        .company-info-line svg {
            width: 14px;
            height: 14px;
            margin-right: 8px;
            color: #334155;
        }
        .footer { 
            text-align: center; 
            padding: 30px 20px;
            color: #64748b;
            font-size: 13px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
        }
        .footer p {
            margin: 8px 0;
        }
        .footer-copyright {
            color: #94a3b8;
            font-size: 12px;
            margin-top: 12px;
        }
        .icon {
            display: inline-block;
            margin-right: 8px;
            font-style: normal;
        }
        .divider {
            height: 1px;
            background: linear-gradient(to right, transparent, #e2e8f0, transparent);
            margin: 30px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📄 Facture {{ $invoice->numero }}</h1>
            <p>Veuillez trouver votre facture en pièce jointe</p>
        </div>
        
        <div class="content">
            <p class="greeting">Bonjour <strong>{{ $invoice->client->raison_sociale ?? $invoice->client->nom ?? 'Client' }}</strong>,</p>
            
            <p style="color: #334155; font-size: 14px; line-height: 1.6; margin-bottom: 25px;">
                Nous vous remercions pour votre confiance. Vous trouverez ci-dessous les détails de votre facture.
            </p>
            
            @if(!empty($customMessage))
            <div class="custom-message">
                <p>{!! nl2br(e($customMessage)) !!}</p>
            </div>
            @endif
            
            <div class="info-box">
                <div class="info-box-header">
                    Détails de la facture
                </div>
                <div class="info-box-content">
                    <ul>
                        <li>
                            <span class="label"><span class="icon"></span>Numéro de facture :</span>
                            <span class="value">{{ $invoice->numero }}</span>
                        </li>
                        <li>
                            <span class="label"><span class="icon"></span>Date d'émission :</span>
                            <span class="value">{{ \Carbon\Carbon::parse($invoice->date_emission)->format('d/m/Y') }}</span>
                        </li>
                        @if($invoice->date_echeance)
                        <li>
                            <span class="label"><span class="icon"></span>Date d'échéance :</span>
                            <span class="value">{{ \Carbon\Carbon::parse($invoice->date_echeance)->format('d/m/Y') }}</span>
                        </li>
                        @endif
                        <li>
                            <span class="label"><span class="icon"></span>Montant HT :</span>
                            <span class="value">{{ number_format($invoice->montant_ht, 2) }} DH</span>
                        </li>
                        <li>
                            <span class="label"><span class="icon"></span>TVA :</span>
                            <span class="value">{{ number_format($invoice->montant_tva, 2) }} DH</span>
                        </li>
                    </ul>
                    <div class="total">
                        <span class="label"><span class="icon">✨</span>Montant Total TTC</span>
                        <span class="value">{{ number_format($invoice->montant_ttc, 2) }} DH</span>
                    </div>
                </div>
            </div>
            
            <div class="payment-instructions">
                <strong>💳 Instructions de paiement</strong>
                <p>
                    Le paiement peut être effectué par virement bancaire, chèque ou espèces.<br>
                    Veuillez trouver les coordonnées bancaires et informations détaillées dans la facture PDF jointe.
                </p>
            </div>
            
            @if($invoice->notes)
            <div class="notes-section">
                <h4>💡 Notes importantes</h4>
                <p>{!! nl2br(e($invoice->notes)) !!}</p>
            </div>
            @endif
            
            <div class="divider"></div>
            
            <div class="signature">
                <p>Cordialement,</p>
                <p class="signature-name">L'équipe de facturation</p>
            </div>
            
            @if(isset($invoice->user->company_name))
            <div class="company-info">
                <strong>{{ $invoice->user->company_name }}</strong>
                @if($invoice->user->address)
                <div class="company-info-line">
                    <span class="icon">📍</span>{{ $invoice->user->address }}
                </div>
                @endif
                @if($invoice->user->phone)
                <div class="company-info-line">
                    <span class="icon">📞</span>{{ $invoice->user->phone }}
                </div>
                @endif
                @if($invoice->user->email)
                <div class="company-info-line">
                    <span class="icon">✉️</span>{{ $invoice->user->email }}
                </div>
                @endif
            </div>
            @endif
        </div>
        
        <div class="footer">
            <p>Cet email a été envoyé automatiquement. Merci de ne pas y répondre directement.</p>
            <p>Pour toute question, veuillez contacter notre service client.</p>
            <p class="footer-copyright">
                © {{ date('Y') }}  - Tous droits réservés
            </p>
        </div>
    </div>
</body>
</html>