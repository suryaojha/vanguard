<?php

namespace App\Services;

use App\Models\{Investment, Withdrawal, Invoice};
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class PdfService
{
    public function generateInvoice(Investment $investment): string
    {
        $invoiceNumber = 'VG-INV-' . str_pad($investment->id, 8, '0', STR_PAD_LEFT);
        $data = [
            'invoice_number' => $invoiceNumber,
            'investment'     => $investment->load(['user', 'plan']),
            'company'        => [
                'name'    => setting('company.name', 'Vanguard Group'),
                'address' => setting('company.address'),
                'cin'     => setting('company.cin'),
                'gstin'   => setting('company.gstin'),
                'phone'   => setting('company.phone'),
                'email'   => setting('company.email'),
            ],
            'generated_at'   => now()->format('d M Y H:i'),
        ];

        $pdf  = Pdf::loadView('pdf.investment-invoice', $data);
        $pdf->setPaper('A4', 'portrait');

        $filename = "invoices/{$invoiceNumber}.pdf";
        $path     = storage_path("app/{$filename}");

        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $pdf->save($path);

        // Record in invoices table
        Invoice::updateOrCreate(
            ['investment_id' => $investment->id, 'type' => 'investment'],
            [
                'invoice_number' => $invoiceNumber,
                'user_id'        => $investment->user_id,
                'amount'         => $investment->amount,
                'pdf_path'       => $filename,
            ]
        );

        $investment->update(['invoice_path' => $filename]);

        return $path;
    }

    public function generatePayoutCertificate(Investment $investment): string
    {
        $data = [
            'investment' => $investment->load(['user', 'plan', 'payouts']),
            'company'    => $this->companyDetails(),
        ];

        $pdf      = Pdf::loadView('pdf.payout-certificate', $data);
        $filename = "invoices/payout-cert-{$investment->investment_id}.pdf";
        $path     = storage_path("app/{$filename}");

        $pdf->save($path);
        return $path;
    }

    private function companyDetails(): array
    {
        return [
            'name'    => setting('company.name', 'Vanguard Group'),
            'address' => setting('company.address'),
            'cin'     => setting('company.cin'),
            'phone'   => setting('company.phone'),
            'email'   => setting('company.email'),
        ];
    }
}
