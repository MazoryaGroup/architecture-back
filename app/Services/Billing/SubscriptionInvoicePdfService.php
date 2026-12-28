<?php

namespace App\Services\Billing;

use App\Models\SubscriptionInvoice;
use Illuminate\Support\Facades\File;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class SubscriptionInvoicePdfService
{
    public function render(
        SubscriptionInvoice $invoice,
        string $lang = 'fa'
    ): string {

        $lang = $lang === 'en' ? 'en' : 'fa';

        $tempDir = storage_path(
            'app/private/mpdf-tmp'
        );

        File::ensureDirectoryExists(
            $tempDir,
            0750,
            true
        );

        $fonts = (new FontVariables())
            ->getDefaults()['fontdata'];

        $fonts['dejavusans']['useOTL'] = 0xFF;

        $pdf = new Mpdf([

            'mode' => 'utf-8',

            'format' => 'A4',

            'default_font' => 'dejavusans',

            'default_font_size' => 10,

            'fontdata' => $fonts,

            'tempDir' => $tempDir,

            'margin_left' => 16,

            'margin_right' => 16,

            'margin_top' => 18,

            'margin_bottom' => 18,

        ]);

        $pdf->SetDirectionality(
            $lang === 'fa' ? 'rtl' : 'ltr'
        );

        $pdf->SetTitle(
            'DUNA - ' . $invoice->invoice_number
        );

        $pdf->WriteHTML(
            view('pdf.subscription-invoice', [
                'invoice' => $invoice,
                'lang' => $lang,
            ])->render()
        );

        return $pdf->Output(
            '',
            Destination::STRING_RETURN
        );
    }
}
