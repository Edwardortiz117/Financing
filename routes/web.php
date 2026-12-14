<?php

use App\Http\Controllers\AiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\InvoiceFileController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/', [BudgetController::class, 'index'])->name('home');
    Route::get('/gastos', [BudgetController::class, 'expenses'])->name('expenses');
    Route::get('/gastos/{transaction}', [TransactionController::class, 'show'])
        ->whereNumber('transaction')
        ->name('expenses.show');
    Route::get('/historial', [BudgetController::class, 'history'])->name('history');
    Route::get('/mas', [BudgetController::class, 'more'])->name('more');

    Route::get('/budgets/{year}/{month}', [BudgetController::class, 'show'])
        ->whereNumber(['year', 'month'])
        ->name('budgets.show');
    Route::put('/budgets/{year}/{month}', [BudgetController::class, 'update'])
        ->whereNumber(['year', 'month'])
        ->name('budgets.update');

    Route::post('/budgets/{year}/{month}/transactions', [TransactionController::class, 'store'])
        ->whereNumber(['year', 'month'])
        ->name('transactions.store');
    Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])
        ->name('transactions.destroy');

    Route::get('/facturas/{transaction}', [InvoiceFileController::class, 'show'])
        ->whereNumber('transaction')
        ->name('invoices.show');
    Route::post('/ia/categoria', [AiController::class, 'suggestCategory'])
        ->middleware('throttle:ai')
        ->name('ai.category');
    Route::get('/ia/consejos/{year}/{month}', [AiController::class, 'advice'])
        ->whereNumber(['year', 'month'])
        ->middleware('throttle:ai')
        ->name('ai.advice');

    Route::post('/invoices/parse', [InvoiceController::class, 'parse'])
        ->name('invoices.parse');
});
