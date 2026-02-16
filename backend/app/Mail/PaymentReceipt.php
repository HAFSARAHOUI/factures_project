<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Barryvdh\DomPDF\Facade\Pdf;

class PaymentReceipt extends Mailable
{
    use Queueable, SerializesModels;

    public $payment;
    public $customMessage;
    public $subject;
    public $includePdf;

    /**
     * Create a new message instance.
     */
    public function __construct($data)
    {
        $this->payment = $data['payment'];
        $this->customMessage = $data['custom_message'] ?? '';
        $this->subject = $data['subject'] ?? 'Payment Receipt';
        $this->includePdf = $data['include_pdf'] ?? true;
    }

    /**
     * Build the message.
     */
    public function build()
    {
        $email = $this->subject($this->subject)
            ->markdown('emails.payment.receipt')
            ->with([
                'payment' => $this->payment,
                'messageContent' => $this->customMessage,
                'methodLabels' => [
                    'especes' => 'Espèces',
                    'virement' => 'Virement bancaire',
                    'carte' => 'Carte bancaire',
                    'cheque' => 'Chèque',
                    'autre' => 'Autre',
                ]
            ]);

        // Attach PDF if requested
        if ($this->includePdf) {
            $pdf = $this->generatePdf();
            $email->attachData($pdf, 
                'receipt_' . $this->payment->id . '_' . date('Y-m-d') . '.pdf',
                ['mime' => 'application/pdf']
            );
        }

        return $email;
    }

    /**
     * Generate PDF receipt
     */
    private function generatePdf()
    {
        $data = [
            'payment' => $this->payment,
            'company' => [
                'name' => config('app.company_name', 'VOTRE ENTREPRISE'),
                'address' => config('app.company_address', '123 Rue de Commerce'),
                'city' => config('app.company_city', 'Ville, Code Postal'),
                'phone' => config('app.company_phone', '+212 5 00 00 00 00'),
                'email' => config('app.company_email', 'contact@votresociete.com')
            ]
        ];

        return Pdf::loadView('pdf.payment-receipt', $data)->output();
    }
}