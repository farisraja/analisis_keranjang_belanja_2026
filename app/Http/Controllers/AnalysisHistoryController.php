<?php

namespace App\Http\Controllers;

use App\Models\AnalysisResult;
use App\Exports\AnalysisResultExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;

class AnalysisHistoryController extends Controller
{
    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $analysisResult = AnalysisResult::findOrFail($id);
        $analysisResult->delete();

        return back()->with('success', 'Riwayat analisis berhasil dihapus.');
    }

    /**
     * Remove all resources from storage.
     */
    public function clearAll()
    {
        // Use truncate to reset IDs and clear all data efficiently
        // Schema::disableForeignKeyConstraints(); // Optional if there are no FKs pointing here, but good practice
        AnalysisResult::truncate();
        // Schema::enableForeignKeyConstraints();

        return back()->with('success', 'Seluruh riwayat analisis berhasil dibersihkan.');
    }

    /**
     * Export the analysis result to Excel.
     */
    public function export($id)
    {
        $analysisResult = AnalysisResult::findOrFail($id);
        
        $filename = 'MarketBasket_Analysis_' . $analysisResult->created_at->format('Ymd_His') . '.xlsx';
        
        return Excel::download(new AnalysisResultExport($analysisResult), $filename);
    }
}
