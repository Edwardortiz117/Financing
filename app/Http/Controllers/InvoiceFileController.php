<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceFileController extends Controller
{
    /**
     * Sirve la factura de un gasto desde el disco privado (solo usuarios autenticados).
     */
    public function show(Transaction $transaction): StreamedResponse
    {
        $path = $transaction->invoice_path;
        $disk = Storage::disk('local');

        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, basename($path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
