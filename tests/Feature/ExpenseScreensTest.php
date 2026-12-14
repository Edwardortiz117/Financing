<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesBudgetData;
use Tests\TestCase;

class ExpenseScreensTest extends TestCase
{
    use CreatesBudgetData;
    use RefreshDatabase;

    public function test_expense_detail_shows_all_fields(): void
    {
        $tx = $this->createTransaction($this->createSubcategory());

        $this->actingAs(User::factory()->create())
            ->get(route('expenses.show', $tx))
            ->assertOk()
            ->assertSee('Detalle de gasto')
            ->assertSee('$ 45.000')
            ->assertSee('15/11/2026')
            ->assertSee('Comida')
            ->assertSee('Mercado/Comida')
            ->assertSee('Mercado de la semana')
            ->assertSee('Este gasto no tiene factura adjunta.')
            ->assertSee('data-confirm=', false);
    }

    public function test_expense_detail_returns_404_for_missing_transaction(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/gastos/999')
            ->assertNotFound();
    }

    public function test_expense_can_be_deleted_from_detail_form(): void
    {
        $tx = $this->createTransaction($this->createSubcategory());

        $this->actingAs(User::factory()->create())
            ->delete(route('transactions.destroy', $tx))
            ->assertRedirect();

        $this->assertNull(Transaction::find($tx->id));
    }

    public function test_history_lists_months_with_totals(): void
    {
        $this->createTransaction($this->createSubcategory());
        $this->createMonth(2026, 10, 2_000_000);

        $this->actingAs(User::factory()->create())
            ->get('/historial')
            ->assertOk()
            ->assertSeeInOrder(['Noviembre 2026', 'Octubre 2026'])
            ->assertSee('$ 45.000')
            ->assertSee('$ 2.955.000')
            ->assertSee('Ahorro 99%')
            ->assertSee('year=2026&amp;month=11', false);
    }

    public function test_bottom_menu_has_four_tabs(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/historial')
            ->assertSee('Inicio')
            ->assertSee('Mis gastos')
            ->assertSee('Historial')
            ->assertSee('Más');
    }

    public function test_dashboard_payload_links_to_expense_detail(): void
    {
        $tx = $this->createTransaction($this->createSubcategory());

        $this->actingAs(User::factory()->create())
            ->get('/gastos?year=2026&month=11&tab=facturas')
            ->assertOk()
            ->assertSee(str_replace('/', '\\/', route('expenses.show', $tx)), false);
    }
}
