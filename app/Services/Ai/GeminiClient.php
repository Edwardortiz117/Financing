<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Cliente mínimo de la API REST de Google Gemini (generateContent), solo en el servidor.
 *
 * - La clave viaja en el encabezado x-goog-api-key, nunca en la URL.
 * - Pide salida JSON estructurada (responseMimeType + responseJsonSchema).
 * - Ante cualquier fallo devuelve null y registra solo la clase del error o el status HTTP;
 *   jamás la clave ni el contenido del prompt.
 */
class GeminiClient
{
    public function isConfigured(): bool
    {
        return trim((string) config('services.gemini.key')) !== '';
    }

    /**
     * @param  array<string, mixed>  $schema  JSON Schema de la respuesta esperada
     * @return array<string, mixed>|null JSON decodificado, o null si no hay clave o falló la llamada
     */
    public function generateJson(string $operation, string $systemInstruction, string $userPrompt, array $schema): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $model = (string) config('services.gemini.model');
        $timeout = max(1, (int) config('services.gemini.timeout'));
        $thinking = strtoupper(trim((string) config('services.gemini.thinking_level')));
        $url = rtrim((string) config('services.gemini.base_url'), '/').'/models/'.$model.':generateContent';

        try {
            $response = Http::withHeaders(['x-goog-api-key' => (string) config('services.gemini.key')])
                ->acceptJson()
                ->asJson()
                ->connectTimeout(min(5, $timeout))
                ->timeout($timeout)
                ->post($url, [
                    'systemInstruction' => ['parts' => [['text' => $systemInstruction]]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => $userPrompt]]]],
                    'generationConfig' => array_filter([
                        'temperature' => 0.3,
                        'maxOutputTokens' => 2048,
                        'responseMimeType' => 'application/json',
                        'responseJsonSchema' => $schema,
                        // Razonamiento bajo: la clasificación y los consejos no lo necesitan y así responde más rápido.
                        'thinkingConfig' => $thinking !== '' ? ['thinkingLevel' => $thinking] : null,
                    ], fn ($v) => $v !== null),
                ]);
        } catch (Throwable $e) {
            Log::warning('Gemini: fallo de conexión o timeout.', [
                'operation' => $operation,
                'exception' => $e::class,
                // Código de cURL (28 = timeout, 6 = DNS, 7 = conexión); nunca el mensaje completo.
                'curl_errno' => preg_match('/cURL error (\d+)/', $e->getMessage(), $m) ? (int) $m[1] : null,
            ]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Gemini: respuesta HTTP no exitosa.', [
                'operation' => $operation,
                'status' => $response->status(),
            ]);

            return null;
        }

        $text = $this->extractText($response->json());
        $decoded = $text !== null ? json_decode($text, true) : null;

        if (! is_array($decoded)) {
            Log::warning('Gemini: respuesta sin JSON válido.', [
                'operation' => $operation,
                'finish_reason' => $response->json('candidates.0.finishReason'),
            ]);

            return null;
        }

        return $decoded;
    }

    /**
     * Une los fragmentos de texto del primer candidato, ignorando los marcados como "thought".
     */
    private function extractText(mixed $body): ?string
    {
        $parts = is_array($body) ? ($body['candidates'][0]['content']['parts'] ?? null) : null;
        if (! is_array($parts)) {
            return null;
        }

        $text = '';
        foreach ($parts as $part) {
            if (is_array($part) && empty($part['thought']) && isset($part['text']) && is_string($part['text'])) {
                $text .= $part['text'];
            }
        }

        return $text !== '' ? $text : null;
    }
}
