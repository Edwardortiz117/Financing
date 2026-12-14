<?php

namespace App\Http\Controllers;

use App\Services\Ai\AiAdvisor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiController extends Controller
{
    public function __construct(private AiAdvisor $advisor) {}

    /**
     * Sugiere la subcategoría de un gasto (descripción + texto OCR de la última factura analizada).
     */
    public function suggestCategory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'description' => ['nullable', 'string', 'max:255'],
            'use_invoice' => ['nullable', 'boolean'],
        ], [
            'description.string' => 'La descripción debe ser texto.',
            'description.max' => 'La descripción no puede superar 255 caracteres.',
            'use_invoice.boolean' => 'El indicador de factura no es válido.',
        ]);

        // El texto OCR lo guardó /invoices/parse en la sesión; el navegador nunca lo reenvía.
        $ocr = ($validated['use_invoice'] ?? false) ? $request->session()->get('invoice_ocr_text') : null;

        return response()->json($this->advisor->suggestCategory($validated['description'] ?? null, $ocr));
    }

    /**
     * Consejos de ahorro del mes a partir de cifras agregadas.
     */
    public function advice(int $year, int $month): JsonResponse
    {
        abort_unless($month >= 1 && $month <= 12, 404);
        abort_unless($year >= 2000 && $year <= 2100, 404);

        return response()->json($this->advisor->monthAdvice($year, $month));
    }
}
