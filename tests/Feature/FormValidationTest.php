<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesBudgetData;
use Tests\TestCase;

class FormValidationTest extends TestCase
{
    use CreatesBudgetData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_store_transaction_returns_field_errors(): void
    {
        $this->postJson('/budgets/2026/11/transactions', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['subcategory_id', 'amount', 'occurred_on'])
            ->assertJsonPath('errors.amount.0', 'Escribe el monto.')
            ->assertJsonPath('errors.subcategory_id.0', 'Selecciona una categoría.')
            ->assertJsonPath('errors.occurred_on.0', 'Selecciona la fecha.');
    }

    public function test_store_transaction_rejects_zero_amount(): void
    {
        $sub = $this->createSubcategory();

        $this->postJson('/budgets/2026/11/transactions', [
            'subcategory_id' => $sub->id,
            'amount' => 0,
            'occurred_on' => '2026-11-10',
        ])
            ->assertStatus(422)
            ->assertJsonPath('errors.amount.0', 'El monto debe ser mayor que cero.');
    }

    public function test_update_budget_returns_field_errors(): void
    {
        $this->putJson('/budgets/2026/11', ['income' => -5, 'allocations' => []])
            ->assertStatus(422)
            ->assertJsonPath('errors.income.0', 'El ingreso no puede ser negativo.');
    }

    public function test_update_budget_validates_year(): void
    {
        $this->putJson('/budgets/1999/11', ['income' => 1, 'allocations' => []])->assertNotFound();
        $this->putJson('/budgets/2101/11', ['income' => 1, 'allocations' => []])->assertNotFound();
    }

    public function test_parse_requires_a_file(): void
    {
        $this->postJson('/invoices/parse')
            ->assertStatus(422)
            ->assertJsonPath('errors.invoice.0', 'Selecciona una factura.');
    }
}
