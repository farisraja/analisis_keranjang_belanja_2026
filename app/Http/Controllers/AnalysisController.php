<?php

namespace App\Http\Controllers;

use App\Models\AnalysisResult;
use App\Services\AnalysisService;
use Illuminate\Http\Request;

class AnalysisController extends Controller
{
    protected $analysisService;

    public function __construct(AnalysisService $analysisService)
    {
        $this->analysisService = $analysisService;
    }

    public function index()
    {
        $histories = AnalysisResult::latest()->paginate(10);
        return view('analysis.index', compact('histories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'algorithm' => 'required|in:apriori,fpgrowth,eclat',
            'min_support' => 'required|numeric|min:0.001|max:1',
            'min_confidence' => 'required|numeric|min:0.001|max:1',
        ]);

        try {
            $result = $this->analysisService->analyze(
                $request->algorithm,
                (float) $request->min_support,
                (float) $request->min_confidence
            );

            return back()->with('success', 'Analysis completed in ' . $result->execution_time . 's');
        } catch (\Exception $e) {
            return back()->with('error', 'Analysis failed: ' . $e->getMessage());
        }
    }

    public function show(AnalysisResult $analysisResult)
    {
        return view('analysis.show', compact('analysisResult'));
    }
}
