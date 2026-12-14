<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Comando opcional y manual: copia las facturas antiguas del disco "public"
 * (storage/app/public/invoices) al disco privado "local" (storage/app/private/invoices).
 * No borra ni mueve los originales; eso queda a decisión del responsable.
 */
class MigratePublicInvoices extends Command
{
    protected $signature = 'invoices:copy-to-private {--dry-run : Solo muestra qué se copiaría}';

    protected $description = 'Copia las facturas existentes del disco public al disco privado (no borra los originales)';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        $dryRun = (bool) $this->option('dry-run');

        $copied = 0;
        $skipped = 0;
        $missing = 0;

        Transaction::query()
            ->whereNotNull('invoice_path')
            ->orderBy('id')
            ->each(function (Transaction $transaction) use ($public, $private, $dryRun, &$copied, &$skipped, &$missing) {
                $path = $transaction->invoice_path;

                if ($private->exists($path)) {
                    $skipped++;

                    return;
                }

                if (! $public->exists($path)) {
                    $missing++;
                    $this->warn("Gasto #{$transaction->id}: no se encontró el archivo en el disco public.");

                    return;
                }

                if (! $dryRun) {
                    $private->writeStream($path, $public->readStream($path));
                }

                $copied++;
            });

        $verb = $dryRun ? 'Se copiarían' : 'Copiadas';
        $this->info("{$verb}: {$copied}. Ya existían en privado: {$skipped}. No encontradas: {$missing}.");
        $this->line('Los originales en storage/app/public/invoices no se tocaron.');

        return self::SUCCESS;
    }
}
