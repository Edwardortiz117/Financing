<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Subcategory;
use App\Models\Transaction;
use App\Models\User;
use App\Services\InvoiceAmountExtractor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;
use RuntimeException;
use Tests\Feature\Concerns\CreatesBudgetData;
use Tests\TestCase;

class InvoiceSecurityTest extends TestCase
{
    use CreatesBudgetData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    private function fakePdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('factura.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
    }

    public function test_uploaded_invoice_is_stored_on_private_disk(): void
    {
        $sub = $this->createSubcategory();

        $this->actingAs(User::factory()->create())
            ->postJson('/budgets/2026/11/transactions', [
                'subcategory_id' => $sub->id,
                'amount' => 12000,
                'occurred_on' => '2026-11-03',
                'invoice' => $this->fakePdf(),
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $tx = Transaction::firstOrFail();
        $this->assertNotNull($tx->invoice_path);
        Storage::disk('local')->assertExists($tx->invoice_path);
        Storage::disk('public')->assertMissing($tx->invoice_path);
        $this->assertSame(route('invoices.show', $tx), $tx->invoiceUrl());
    }

    public function test_invoice_requires_authentication(): void
    {
        Storage::disk('local')->put('invoices/a.pdf', '%PDF-1.4');
        $tx = $this->createTransaction($this->createSubcategory(), ['invoice_path' => 'invoices/a.pdf']);

        $this->get(route('invoices.show', $tx))->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_invoice(): void
    {
        Storage::disk('local')->put('invoices/a.pdf', '%PDF-1.4');
        $tx = $this->createTransaction($this->createSubcategory(), ['invoice_path' => 'invoices/a.pdf']);

        $this->actingAs(User::factory()->create())
            ->get(route('invoices.show', $tx))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_missing_invoice_file_returns_404(): void
    {
        $tx = $this->createTransaction($this->createSubcategory(), ['invoice_path' => 'invoices/no-existe.pdf']);
        $sinFactura = $this->createTransaction($this->createSubcategory2(), ['invoice_path' => null]);

        $user = User::factory()->create();
        $this->actingAs($user)->get(route('invoices.show', $tx))->assertNotFound();
        $this->actingAs($user)->get(route('invoices.show', $sinFactura))->assertNotFound();
    }

    public function test_deleting_transaction_removes_private_invoice(): void
    {
        Storage::disk('local')->put('invoices/a.pdf', '%PDF-1.4');
        $tx = $this->createTransaction($this->createSubcategory(), ['invoice_path' => 'invoices/a.pdf']);

        $this->actingAs(User::factory()->create())
            ->deleteJson(route('transactions.destroy', $tx))
            ->assertOk();

        Storage::disk('local')->assertMissing('invoices/a.pdf');
    }

    public function test_parse_response_has_no_debug_lines_and_keeps_no_copy(): void
    {
        $this->mock(InvoiceAmountExtractor::class, function (MockInterface $mock) {
            $mock->shouldReceive('extract')->once()->andReturn([
                'amount' => 45000,
                'text' => 'TOTAL A PAGAR 45.000',
                'candidates' => [['amount' => 45000, 'label' => 'total', 'score' => 2000]],
                'method' => 'pdf',
                'debug_lines' => ['TOTAL A PAGAR 45.000'],
            ]);
        });

        $this->actingAs(User::factory()->create())
            ->postJson('/invoices/parse', ['invoice' => $this->fakePdf()])
            ->assertOk()
            ->assertJsonPath('amount', 45000)
            ->assertJsonMissingPath('debug_lines')
            ->assertJsonMissingPath('text');

        $this->assertSame([], Storage::disk('local')->allFiles('invoice-debug'));
    }

    public function test_parse_errors_are_generic_and_logged(): void
    {
        Log::spy();
        $this->mock(InvoiceAmountExtractor::class, function (MockInterface $mock) {
            $mock->shouldReceive('extract')->once()->andThrow(new RuntimeException('detalle interno /var/www/secreto'));
        });

        $this->actingAs(User::factory()->create())
            ->postJson('/invoices/parse', ['invoice' => $this->fakePdf()])
            ->assertStatus(422)
            ->assertJsonPath('message', 'No se pudo leer la factura. Puedes escribir el monto manualmente.')
            ->assertDontSee('secreto');

        Log::shouldHaveReceived('error')->once();
    }

    private function createSubcategory2(): Subcategory
    {
        return Subcategory::create([
            'category_id' => Category::firstOrFail()->id,
            'slug' => 'restaurants',
            'name' => 'Restaurantes',
            'default_max' => 1_000_000,
            'default_amount' => 0,
            'sort_order' => 2,
        ]);
    }
}
