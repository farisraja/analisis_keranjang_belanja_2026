<?php

namespace App\Imports;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithBatchInserts;

class TransactionImport implements ToCollection, WithHeadingRow, WithChunkReading
{
    /**
     * @param Collection $rows
     */
    public function collection(Collection $rows)
    {
        // Use DB Transaction to ensure data integrity
        DB::transaction(function () use ($rows) {
            // 1. Pre-process rows: Filter empty and normalize data
            $validRows = $rows->filter(function ($row) {
                return !empty($row['no_faktur']) && !empty($row['nama_produk']);
            })->map(function ($row) {
                return [
                    'no_faktur' => trim((string)$row['no_faktur']),
                    'nama_produk' => trim((string)$row['nama_produk']),
                    'qt' => isset($row['qt']) ? (int)$row['qt'] : 1,
                ];
            });

            if ($validRows->isEmpty()) {
                return;
            }

            // 2. Identify Unique Invoices in this chunk
            $uniqueFakturs = $validRows->pluck('no_faktur')->unique();

            // 3. Resolve Transaction IDs (Find existing or Create new)
            // fetch existing IDs map: [no_faktur => id]
            $existingTransactions = Transaction::whereIn('no_faktur', $uniqueFakturs)
                ->pluck('id', 'no_faktur')
                ->toArray();

            // Determine which fakturs are missing in DB
            $missingFakturs = $uniqueFakturs->diff(array_keys($existingTransactions));

            // Create missing transactions
            $newTransactions = [];
            $now = now();
            foreach ($missingFakturs as $faktur) {
                // We use insertGetId or create. For bulk, insert is faster but we need IDs.
                // Loop create is safer for IDs.
                $transaction = Transaction::create([
                    'no_faktur' => $faktur,
                    'created_at' => $now,
                    'updated_at' => $now
                ]);
                $existingTransactions[$faktur] = $transaction->id;
            }

            // 4. Prepare Transaction Details
            $detailsToInsert = [];
            foreach ($validRows as $row) {
                $transactionId = $existingTransactions[$row['no_faktur']] ?? null;

                if ($transactionId) {
                    $detailsToInsert[] = [
                        'transaction_id' => $transactionId,
                        'product_name'   => $row['nama_produk'],
                        'qt'             => $row['qt'],
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ];
                }
            }

            // 5. Bulk Insert Details
            // Use array_chunk to avoid hitting query size limits if chunk is large
            foreach (array_chunk($detailsToInsert, 500) as $chunk) {
                TransactionDetail::insert($chunk);
            }
        });
    }

    public function chunkSize(): int
    {
        return 1000; // Process 1000 rows per chunk
    }
}
