<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Receipt;
use App\Support\OrderAccess;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function show(Request $request, string $orderNumber): View|RedirectResponse
    {
        $data = $this->load($request, $orderNumber);
        if ($data instanceof RedirectResponse) {
            return $data;
        }

        [$order, $receipt, $payment] = $data;

        return view('receipts.show', compact('order', 'receipt', 'payment'));
    }

    public function pdf(Request $request, string $orderNumber): Response|RedirectResponse
    {
        $data = $this->load($request, $orderNumber);
        if ($data instanceof RedirectResponse) {
            return $data;
        }

        [$order, $receipt, $payment] = $data;

        $html = view('receipts.pdf', compact('order', 'receipt', 'payment'))->render();

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A5', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="struk-'.$receipt->receipt_number.'.pdf"',
        ]);
    }

    /** @return array{0: Order, 1: Receipt, 2: Payment}|RedirectResponse */
    private function load(Request $request, string $orderNumber): array|RedirectResponse
    {
        $order = OrderAccess::resolve($request, $orderNumber);

        if (! $order) {
            return redirect(route('home').'#lacak')
                ->withInput(['lookup_order_number' => strtoupper($orderNumber)])
                ->withErrors(
                    ['lookup_order_number' => 'Masukkan nomor WhatsApp untuk membuka pesanan ini.'],
                    'lookup'
                );
        }

        $order->load(['customer', 'vehicle', 'mechanic.user', 'services', 'parts', 'payment', 'receipt']);

        abort_if(
            ! $order->receipt || ! $order->payment || $order->payment->status !== 'berhasil',
            404,
            'Struk belum tersedia.'
        );

        return [$order, $order->receipt, $order->payment];
    }
}