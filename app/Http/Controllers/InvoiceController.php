<?php

namespace App\Http\Controllers;

use App\Services\InvoiceAmountExtractor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class InvoiceController extends Controller
{
    public function __construct(private InvoiceAmountExtractor $extractor) {}

    public function parse(Request $request): JsonResponse
    {
        $request->validate([
            'invoice' => [
                'required',
                'file',
                'max:10240',
                'mimes:jpg,jpeg,png,webp,gif,pdf',
            ],
        ], [
            'invoice.required' => 'Selecciona una factura.',
            'invoice.file' => 'La factura debe ser un archivo.',
            'invoice.max' => 'La factura no puede superar 10 MB.',
            'invoice.mimes' => 'La factura debe ser JPG, PNG, WEBP, GIF o PDF.',
        ]);

        // Se descarta el texto de una factura anterior; solo vale el de la última analizada.
        $request->session()->forget('invoice_ocr_text');

        try {
            $result = $this->extractor->extract($request->file('invoice'));
        } catch (Throwable $e) {
            // Sin nombre de archivo ni contenido: solo el tipo de error y metadatos no sensibles.
            Log::error('No se pudo analizar una factura.', [
                'exception' => $e::class,
                'mime' => $request->file('invoice')->getMimeType(),
                'size' => $request->file('invoice')->getSize(),
            ]);

            return response()->json([
                'ok' => false,
                'message' => 'No se pudo leer la factura. Puedes escribir el monto manualmente.',
            ], 422);
        }

        // Texto recortado en el servidor para la sugerencia de categoría con IA (nunca se devuelve al cliente).
        $request->session()->put('invoice_ocr_text', Str::limit((string) ($result['text'] ?? ''), 3000, ''));

        $candidateAmounts = array_map(
            fn (array $item) => $item['amount'],
            $result['candidates']
        );

        if ($result['amount'] === null) {
            return response()->json([
                'ok' => false,
                'message' => 'No se detectó un monto total. Puedes escribirlo manualmente o elegir un candidato.',
                'candidates' => $candidateAmounts,
                'candidate_details' => $result['candidates'],
                'method' => $result['method'],
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'amount' => $result['amount'],
            'candidates' => $candidateAmounts,
            'candidate_details' => $result['candidates'],
            'method' => $result['method'],
            'message' => 'Monto detectado: $ '.number_format($result['amount'], 0, ',', '.').'. Si no es correcto, elige otro candidato.',
        ]);
    }
}
