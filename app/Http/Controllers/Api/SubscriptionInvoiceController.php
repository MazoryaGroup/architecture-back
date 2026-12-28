<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionInvoice;
use Illuminate\Http\Request;
use App\Services\Billing\SubscriptionInvoicePdfService;

class SubscriptionInvoiceController extends Controller
{
    public function index(Request $request)
    {
        $client = auth('client')->user();

        $lang = $this->language(
            $request,
            $client->locale
        );

        $invoices = SubscriptionInvoice::query()

            ->forClient($client->id)

            ->with('order')

            ->latest('id')

            ->paginate(20);

        return response()->json([

            'is_status' => true,

            'statusCode' => 200,

            'data' => [

                'items' => $invoices->getCollection()
                    ->map(fn (SubscriptionInvoice $invoice) =>
                    $this->serializeInvoice($invoice, $lang)
                    ),

                'meta' => [

                    'current_page' => $invoices->currentPage(),

                    'last_page' => $invoices->lastPage(),

                    'total' => $invoices->total(),

                    'per_page' => $invoices->perPage(),

                ],

            ],

        ])->header('Cache-Control', 'private, no-store');
    }

    /*
    |--------------------------------------------------------------------------
    | Show Invoice
    |--------------------------------------------------------------------------
    */

    public function show(
        Request $request,
        string $invoice
    ) {

        $client = auth('client')->user();

        $lang = $this->language(
            $request,
            $client->locale
        );

        $record = SubscriptionInvoice::query()

            ->forClient($client->id)

            ->where('public_id', $invoice)

            ->with('order')

            ->firstOrFail();

        return response()->json([

            'is_status' => true,

            'statusCode' => 200,

            'data' => $this->serializeInvoice(
                $record,
                $lang
            ),

        ])->header('Cache-Control', 'private, no-store');
    }

    /*
    |--------------------------------------------------------------------------
    | Format Invoice
    |--------------------------------------------------------------------------
    */

    private function serializeInvoice(
        SubscriptionInvoice $invoice,
        string $lang
    ): array {

        return [

            'id' => $invoice->public_id,

            'invoice_number' => $invoice->invoice_number,

            'order_id' => $invoice->order->public_id,

            'client_name' => $invoice->client_name,

            'title' => $invoice->getLocalizedTitle($lang),

            'amount_rial' => $invoice->amount_rial,

            'amount_toman' => $invoice->amountInToman(),

            'currency' => $invoice->currency,

            'duration_days' => $invoice->duration_days,

            'is_sandbox' => $invoice->isSandbox(),

            'limits' => [

                'analysis' => $invoice->analysis_limit,

                'image' => $invoice->image_limit,

                'panorama' => $invoice->panorama_limit,

            ],

            'payment' => [

                'gateway' => $invoice->payment_gateway,

                'reference' => $invoice->payment_ref_id,

            ],

            'starts_at' =>
                $invoice->subscription_starts_at->toIso8601String(),

            'expires_at' =>
                $invoice->subscription_expires_at->toIso8601String(),

            'paid_at' =>
                $invoice->paid_at->toIso8601String(),

            'issued_at' =>
                $invoice->issued_at->toIso8601String(),

        ];
    }

    private function language(
        Request $request,
        ?string $default = 'fa'
    ): string {

        $validated = $request->validate([
            'lang' => 'nullable|in:fa,en',
        ]);

        return $validated['lang']
            ?? ($default === 'en' ? 'en' : 'fa');
    }
    public function download(
        Request $request,
        string $invoice
    ) {

        $client = auth('client')->user();

        $lang = $this->language(
            $request,
            $client->locale
        );

        $record = SubscriptionInvoice::query()

            ->forClient($client->id)

            ->where('public_id', $invoice)

            ->firstOrFail();

        $pdf = app(
            SubscriptionInvoicePdfService::class
        )->render($record, $lang);

        $filename = preg_replace(
                '/[^A-Za-z0-9_-]/',
                '-',
                $record->invoice_number
            ) . '.pdf';

        return response($pdf, 200, [

            'Content-Type' => 'application/pdf',

            'Content-Disposition' =>
                'attachment; filename="' . $filename . '"',

            'Cache-Control' => 'private, no-store',

            'X-Content-Type-Options' => 'nosniff',

        ]);
    }
}
