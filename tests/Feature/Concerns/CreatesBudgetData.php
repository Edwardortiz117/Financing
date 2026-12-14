<?php

namespace Tests\Feature\Concerns;

use App\Models\BudgetMonth;
use App\Models\Category;
use App\Models\Subcategory;
use App\Models\Transaction;

trait CreatesBudgetData
{
    protected function createSubcategory(): Subcategory
    {
        $category = Category::create([
            'slug' => 'food',
            'name' => 'Comida',
            'color' => '#f97316',
            'sort_order' => 1,
        ]);

        return Subcategory::create([
            'category_id' => $category->id,
            'slug' => 'groceries',
            'name' => 'Mercado/Comida',
            'default_max' => 1_500_000,
            'default_amount' => 300_000,
            'sort_order' => 1,
        ]);
    }

    protected function createMonth(int $year = 2026, int $month = 11, int $income = 3_000_000): BudgetMonth
    {
        return BudgetMonth::firstOrCreate(['year' => $year, 'month' => $month], ['income' => $income]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function createTransaction(Subcategory $subcategory, array $attributes = []): Transaction
    {
        $month = $this->createMonth();

        return Transaction::create(array_merge([
            'budget_month_id' => $month->id,
            'subcategory_id' => $subcategory->id,
            'amount' => 45_000,
            'occurred_on' => '2026-11-15',
            'note' => 'Mercado de la semana',
            'invoice_path' => null,
        ], $attributes));
    }
}
