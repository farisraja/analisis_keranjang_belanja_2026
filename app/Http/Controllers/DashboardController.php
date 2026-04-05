<?php

namespace App\Http\Controllers;

use App\Models\AnalysisResult;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $totalProducts = Product::count();
        $totalTransactions = Transaction::count();
        $latestAnalysis = AnalysisResult::latest()->take(5)->get();
        $performanceMetrics = AnalysisResult::selectRaw('avg(execution_time) as avg_time, avg(memory_usage) as avg_memory')->first();

        return view('dashboard.index', compact('totalProducts', 'totalTransactions', 'latestAnalysis', 'performanceMetrics'));
    }
}
