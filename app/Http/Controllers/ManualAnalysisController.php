<?php

namespace App\Http\Controllers;

use App\Services\AnalysisService;
use Illuminate\Http\Request;

class ManualAnalysisController extends Controller
{
    protected $analysisService;

    public function __construct(AnalysisService $analysisService)
    {
        $this->analysisService = $analysisService;
    }

    public function index()
    {
        return view('analysis.manual');
    }

    public function analyze(Request $request)
    {
        $request->validate([
            'dataset_text' => 'required|string',
            'algorithm' => 'required|in:apriori,fpgrowth,eclat',
            'min_support' => 'required|numeric|min:0.001|max:1',
            'min_confidence' => 'required|numeric|min:0.001|max:1',
        ]);

        // Parsing Logic
        $lines = preg_split('/\r\n|\r|\n/', $request->dataset_text);
        
        // Limit input size
        if (count($lines) > 100) {
            return back()->withErrors(['dataset_text' => 'Input limit exceeded. Maximum 100 lines allowed.'])->withInput();
        }

        $dataset = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            $items = explode(',', $line);
            $cleanItems = [];
            foreach ($items as $item) {
                $item = trim($item);
                if ($item !== '') {
                    $cleanItems[] = ucwords(strtolower($item)); // Normalize: "roti " -> "Roti"
                }
            }

            // Remove duplicates within same transaction and sort
            $cleanItems = array_unique($cleanItems);
            sort($cleanItems);

            if (!empty($cleanItems)) {
                $dataset[] = array_values($cleanItems);
            }
        }

        if (empty($dataset)) {
             return back()->withErrors(['dataset_text' => 'No valid transactions found.'])->withInput();
        }

        // Run Analysis
        try {
            $analysisResult = $this->analysisService->analyzeManual(
                $dataset,
                $request->algorithm,
                (float) $request->min_support,
                (float) $request->min_confidence
            );

            return view('analysis.manual', [
                'results' => $analysisResult,
                'input' => $request->all()
            ]);

        } catch (\Exception $e) {
            return back()->with('error', 'Analysis failed: ' . $e->getMessage())->withInput();
        }
    }
}
