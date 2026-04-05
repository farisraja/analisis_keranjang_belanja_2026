<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\AnalysisResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function index()
    {
        $transactions = Transaction::withCount('details')->latest()->paginate(10);
        return view('transactions.index', compact('transactions'));
    }

    public function destroy($no_faktur)
    {
        // Find transaction by no_faktur (assuming it's a column, or if it's ID, handle accordingly)
        // User requested deleting by no_faktur.
        // If no_faktur is not the PK, we search for it.
        $transaction = Transaction::where('no_faktur', $no_faktur)->firstOrFail();
        
        // Delete details first (though cascade on DB might handle it, we do it explicitly to be safe or if DB cascade isn't set)
        // But user requirement says: "Cascading: Saat satu Faktur dihapus... pastikan SEMUA item... ikut terhapus"
        // Eloquent 'delete' on model triggers deleting event, but doesn't auto-delete related unless configured.
        // We can use DB transaction.
        
        DB::transaction(function () use ($transaction) {
            $transaction->details()->delete();
            $transaction->delete();
        });

        return back()->with('success', 'Transaction ' . $no_faktur . ' and its details deleted successfully.');
    }

    public function truncate()
    {
        Schema::disableForeignKeyConstraints();
        
        // Truncate main tables
        Transaction::truncate();
        TransactionDetail::truncate();
        
        // Reset analysis results as data is gone
        AnalysisResult::truncate();
        
        Schema::enableForeignKeyConstraints();

        return back()->with('success', 'All transactions and analysis results have been reset successfully.');
    }
}
