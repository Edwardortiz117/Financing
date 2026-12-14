<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Subcategory;
use App\Models\User;
use App\Services\InvoiceAmountExtractor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mockery\MockInterface;
use Tests\Feature\Concerns\CreatesBudgetData;
use Tests\TestCase;

class AiTest extends TestCase
{
    use CreatesBudgetData;
    use RefreshDatabase;

    private const KEY = 'clave-falsa-de-prueba';

    private Subcategory $sub;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.gemini.key' => self::KEY,
            'services.gemini.model' => 'gemini-3.8-flash',
            'services.gemini.timeout' => 5,
            'services.gemini.thinking_level' => 'LOW',
        ]);

        $this->sub = $this->createSubcategory();
        $this->actingAs(User::factory()->create());
    }

    /**
     * @param  array<string, mixed>  $json
     */
    private function geminiReply(array $json)
    {
        return Http::response([
            'candidates' => [['content' => ['parts' => [['text' => json_encode($json)]]], 'finishReason' => 'STOP']],
        ]);
    }

    public function test_valid_category_suggestion_is_returned(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => $this->geminiReply(['subcategory_id' => $this->sub->id])]);

        $this->postJson('/ia/categoria', ['description' => 'Almuerzo con amigos'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('subcategory_id', $this->sub->id)
            ->assertJsonPath('label', 'Comida — Mercado/Comida');

        Http::assertSentCount(1);
    }

    public function test_api_key_goes_in_header_and_never_in_the_url(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => $this->geminiReply(['subcategory_id' => $this->sub->id])]);

        $this->postJson('/ia/categoria', ['description' => 'Almuerzo'])->assertOk();

        Http::assertSent(function (Request $request) {
            return $request->method() === 'POST'
                && $request->hasHeader('x-goog-api-key', self::KEY)
                && ! str_contains($request->url(), self::KEY)
                && ! str_contains($request->url(), 'key=')
                && str_starts_with($request->url(), 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash:generateContent')
                && $request['generationConfig']['responseMimeType'] === 'application/json'
                && $request['generationConfig']['thinkingConfig']['thinkingLevel'] === 'LOW'
                && isset($request['generationConfig']['responseJsonSchema']);
        });
    }

    public function test_nonexistent_subcategory_id_is_discarded(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => $this->geminiReply(['subcategory_id' => 99999])]);

        $this->postJson('/ia/categoria', ['description' => 'Algo raro'])
            ->assertOk()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('subcategory_id', null);
    }

    public function test_non_json_answer_is_handled(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'esto no es json']]]]],
        ])]);

        $this->postJson('/ia/categoria', ['description' => 'Taxi'])
            ->assertOk()
            ->assertJsonPath('ok', false);
    }

    public function test_without_api_key_nothing_is_sent_and_message_is_friendly(): void
    {
        config(['services.gemini.key' => null]);
        Http::fake();

        $this->postJson('/ia/categoria', ['description' => 'Almuerzo'])
            ->assertOk()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('message', 'La sugerencia con IA no está disponible en este momento. Elige la categoría manualmente.');

        Http::assertNothingSent();
    }

    public function test_timeout_returns_friendly_result_and_logs_only_the_exception_class(): void
    {
        Log::spy();
        Http::fake(['generativelanguage.googleapis.com/*' => fn () => throw new ConnectionException('cURL error 28: timeout '.self::KEY)]);

        $this->postJson('/ia/categoria', ['description' => 'Almuerzo secreto'])
            ->assertOk()
            ->assertJsonPath('ok', false);

        Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context) {
            $dump = json_encode([$message, $context]);

            return ($context['exception'] ?? null) === ConnectionException::class
                && ($context['curl_errno'] ?? null) === 28
                && ! str_contains($dump, self::KEY)
                && ! str_contains($dump, 'Almuerzo secreto');
        });
    }

    public function test_http_500_returns_friendly_result_and_logs_status(): void
    {
        Log::spy();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'boom']], 500)]);

        $this->postJson('/ia/categoria', ['description' => 'Almuerzo'])
            ->assertOk()
            ->assertJsonPath('ok', false);

        Log::shouldHaveReceived('warning')->once()->withArgs(
            fn (string $message, array $context) => ($context['status'] ?? null) === 500
                && ! str_contains(json_encode($context), self::KEY)
        );
    }

    public function test_category_requires_description_or_invoice(): void
    {
        Http::fake();

        $this->postJson('/ia/categoria', [])
            ->assertOk()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('message', 'Escribe una descripción o carga una factura para sugerir la categoría.');

        Http::assertNothingSent();
    }

    public function test_category_validates_description_length(): void
    {
        $this->postJson('/ia/categoria', ['description' => str_repeat('a', 256)])
            ->assertStatus(422)
            ->assertJsonPath('errors.description.0', 'La descripción no puede superar 255 caracteres.');
    }

    public function test_parse_stores_ocr_text_in_session_and_it_is_sent_trimmed_and_redacted(): void
    {
        $long = 'TOTAL A PAGAR 45.000 NIT 900777063123 correo@empresa.com '.str_repeat('x ', 3000);
        $this->mock(InvoiceAmountExtractor::class, function (MockInterface $mock) use ($long) {
            $mock->shouldReceive('extract')->once()->andReturn([
                'amount' => 45000,
                'text' => $long,
                'candidates' => [['amount' => 45000, 'label' => 'total', 'score' => 2000]],
                'method' => 'ocr',
                'debug_lines' => [],
            ]);
        });

        $this->postJson('/invoices/parse', ['invoice' => UploadedFile::fake()->createWithContent('f.pdf', "%PDF-1.4\n%%EOF\n")])
            ->assertOk()
            ->assertJsonMissingPath('text')
            ->assertSessionHas('invoice_ocr_text');

        Http::fake(['generativelanguage.googleapis.com/*' => $this->geminiReply(['subcategory_id' => $this->sub->id])]);

        $this->postJson('/ia/categoria', ['description' => 'Compra', 'use_invoice' => true])
            ->assertOk()
            ->assertJsonPath('ok', true);

        Http::assertSent(function (Request $request) {
            $prompt = $request['contents'][0]['parts'][0]['text'];

            return str_contains($prompt, 'TOTAL A PAGAR 45.000')
                && str_contains($prompt, '[num]')
                && str_contains($prompt, '[correo]')
                && ! str_contains($prompt, '900777063123')
                && ! str_contains($prompt, 'correo@empresa.com')
                && mb_strlen($prompt) < 3500
                && ! str_contains(json_encode($request->data()), 'inlineData');
        });
    }

    public function test_ocr_text_is_not_used_unless_requested(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => $this->geminiReply(['subcategory_id' => $this->sub->id])]);

        $this->withSession(['invoice_ocr_text' => 'TEXTO-DE-FACTURA-ANTERIOR'])
            ->postJson('/ia/categoria', ['description' => 'Compra'])
            ->assertOk();

        Http::assertSent(fn (Request $r) => ! str_contains($r['contents'][0]['parts'][0]['text'], 'TEXTO-DE-FACTURA-ANTERIOR'));
    }

    public function test_advice_sends_only_aggregated_data(): void
    {
        $this->createTransaction($this->sub, [
            'note' => 'NOTA-PRIVADA-DEL-GASTO',
            'invoice_path' => 'invoices/factura-privada.pdf',
        ]);
        Http::fake(['generativelanguage.googleapis.com/*' => $this->geminiReply([
            'tips' => ['Reduce el mercado.', 'Fija un tope semanal.', 'Revisa suscripciones.'],
        ])]);

        $this->getJson('/ia/consejos/2026/11')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('ai_generated', true)
            ->assertJsonCount(3, 'tips');

        Http::assertSent(function (Request $request) {
            $prompt = $request['contents'][0]['parts'][0]['text'];
            $all = json_encode($request->data());

            return str_contains($prompt, '"ingreso":3000000')
                && str_contains($prompt, '"gasto_real":45000')
                && str_contains($prompt, '"nombre":"Comida"')
                && str_contains($prompt, '"variacion_gasto_vs_mes_anterior_pct"')
                && ! str_contains($all, 'NOTA-PRIVADA-DEL-GASTO')
                && ! str_contains($all, 'factura-privada')
                && ! str_contains($all, 'invoices/')
                && ! str_contains($all, 'Mercado/Comida')
                && $request->hasHeader('x-goog-api-key', self::KEY)
                && ! str_contains($request->url(), self::KEY);
        });
    }

    public function test_advice_with_fewer_than_three_valid_tips_is_rejected(): void
    {
        $this->createTransaction($this->sub);
        Http::fake(['generativelanguage.googleapis.com/*' => $this->geminiReply(['tips' => ['Solo uno', '', 5]])]);

        $this->getJson('/ia/consejos/2026/11')
            ->assertOk()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('tips', []);
    }

    public function test_advice_limits_to_five_tips(): void
    {
        $this->createTransaction($this->sub);
        Http::fake(['generativelanguage.googleapis.com/*' => $this->geminiReply([
            'tips' => ['a1', 'a2', 'a3', 'a4', 'a5', 'a6', 'a7'],
        ])]);

        $this->getJson('/ia/consejos/2026/11')->assertOk()->assertJsonCount(5, 'tips');
    }

    public function test_advice_without_expenses_does_not_call_the_api(): void
    {
        $this->createMonth();
        Http::fake();

        $this->getJson('/ia/consejos/2026/11')
            ->assertOk()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('message', 'Registra algunos gastos este mes para recibir consejos.');

        Http::assertNothingSent();
    }

    public function test_advice_without_key_or_on_failure_is_friendly(): void
    {
        $this->createTransaction($this->sub);

        config(['services.gemini.key' => null]);
        Http::fake();
        $this->getJson('/ia/consejos/2026/11')->assertOk()->assertJsonPath('ok', false)->assertJsonPath('tips', []);
        Http::assertNothingSent();

        config(['services.gemini.key' => self::KEY]);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response('error', 503)]);
        $this->getJson('/ia/consejos/2026/11')->assertOk()->assertJsonPath('ok', false);
    }

    public function test_advice_validates_month_and_year(): void
    {
        $this->getJson('/ia/consejos/2026/13')->assertNotFound();
        $this->getJson('/ia/consejos/1999/5')->assertNotFound();
    }

    public function test_guests_cannot_use_ai_endpoints(): void
    {
        $this->app['auth']->forgetGuards();
        Http::fake();

        $this->postJson('/ia/categoria', ['description' => 'x'])->assertUnauthorized();
        $this->getJson('/ia/consejos/2026/11')->assertUnauthorized();
        $this->post('/ia/categoria', ['description' => 'x'])->assertRedirect('/login');
        $this->get('/ia/consejos/2026/11')->assertRedirect('/login');

        Http::assertNothingSent();
    }

    public function test_ai_endpoints_are_throttled(): void
    {
        config(['services.gemini.key' => null]);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/ia/categoria', ['description' => 'x'])->assertOk();
        }

        $this->postJson('/ia/categoria', ['description' => 'x'])->assertStatus(429);
        $this->getJson('/ia/consejos/2026/11')->assertStatus(429);
    }

    public function test_screens_expose_ai_controls_with_ai_notice(): void
    {
        Category::firstOrFail();

        $this->get('/')
            ->assertOk()
            ->assertSee('Sugerir categoría con IA')
            ->assertSee('data-ai-category-url', false);

        $this->get('/mas')
            ->assertOk()
            ->assertSee('Consejos de ahorro con IA')
            ->assertSee('Generado por IA');
    }
}
