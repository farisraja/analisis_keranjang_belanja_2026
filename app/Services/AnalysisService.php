<?php

namespace App\Services;

use App\Models\AnalysisResult;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Support\Facades\DB;

class AnalysisService
{
    protected $dataset = [];
    protected $minSupport;
    protected $minConfidence;
    protected $totalTransactions;

    public function analyze(string $algorithm, float $minSupport, float $minConfidence): AnalysisResult
    {
        // 1. Setup & Resource Management
        set_time_limit(300); // 5 minutes max
        
        $startTime = microtime(true);
        $startMemory = memory_get_usage();

        $this->minSupport = $minSupport;
        $this->minConfidence = $minConfidence;

        // 2. Data Preparation (Extract & Transform)
        $this->dataset = $this->prepareData();
        $this->totalTransactions = count($this->dataset);

        // 3. Initialize Result Structure
        $resultData = [
            'total_transactions' => $this->totalTransactions,
            // Standardized Keys for All Algorithms
            'stage_1_candidates' => [],
            'stage_2_frequent_1' => [],
            'stage_3_frequent_2' => [],
            'stage_4_frequent_3' => [],
            'final_rules' => []
        ];

        // 4. Run Algorithm
        if ($this->totalTransactions > 0) {
            switch ($algorithm) {
                case 'apriori':
                    $aprioriOutput = $this->apriori();
                    // Merge Apriori output which now matches the standard structure
                    $resultData = array_merge($resultData, $aprioriOutput);
                    break;
                case 'fpgrowth':
                    $fpgrowth = new FpGrowthService();
                    $output = $fpgrowth->run($this->dataset, $minSupport, $minConfidence);
                    $resultData['final_rules'] = $output['rules'];
                    if (isset($output['debug_stages'])) {
                        $resultData = array_merge($resultData, $output['debug_stages']);
                    }
                    break;
                case 'eclat':
                    $eclat = new EclatService();
                    $output = $eclat->run($this->dataset, $minSupport, $minConfidence);
                    $resultData['final_rules'] = $output['rules'];
                    if (isset($output['debug_stages'])) {
                        $resultData = array_merge($resultData, $output['debug_stages']);
                    }
                    break;
            }
        }

        // 5. Finalize & Cleanup
        $endTime = microtime(true);
        $endMemory = memory_get_peak_usage(true);
        
        // Clear dataset from memory
        $this->dataset = [];

        // 6. Save & Return Result
        return AnalysisResult::create([
            'algorithm_type' => $algorithm,
            'parameters' => [
                'min_support' => $minSupport,
                'min_confidence' => $minConfidence
            ],
            'execution_time' => round($endTime - $startTime, 4),
            'memory_usage' => round($endMemory / 1024 / 1024, 2),
            'rules_found' => $resultData
        ]);
    }

    /**
     * Manual Analysis without Database Saving
     * Used for Sandbox/Simulation Mode
     */
    public function analyzeManual(array $dataset, string $algorithm, float $minSupport, float $minConfidence): array
    {
        // 1. Setup
        $this->minSupport = $minSupport;
        $this->minConfidence = $minConfidence;
        $this->dataset = $dataset;
        $this->totalTransactions = count($dataset);
        
        $startTime = microtime(true);
        $startMemory = memory_get_usage();

        // 2. Initialize Result Structure
        $resultData = [
            'total_transactions' => $this->totalTransactions,
            'stage_1_candidates' => [],
            'stage_2_frequent_1' => [],
            'stage_3_frequent_2' => [],
            'stage_4_frequent_3' => [],
            'final_rules' => []
        ];

        // 3. Run Algorithm
        if ($this->totalTransactions > 0) {
            switch ($algorithm) {
                case 'apriori':
                    $aprioriOutput = $this->apriori();
                    $resultData = array_merge($resultData, $aprioriOutput);
                    break;
                case 'fpgrowth':
                    $fpgrowth = new FpGrowthService();
                    $output = $fpgrowth->run($this->dataset, $minSupport, $minConfidence);
                    $resultData['final_rules'] = $output['rules'];
                    if (isset($output['debug_stages'])) {
                        $resultData = array_merge($resultData, $output['debug_stages']);
                    }
                    break;
                case 'eclat':
                    $eclat = new EclatService();
                    $output = $eclat->run($this->dataset, $minSupport, $minConfidence);
                    $resultData['final_rules'] = $output['rules'];
                    if (isset($output['debug_stages'])) {
                        $resultData = array_merge($resultData, $output['debug_stages']);
                    }
                    break;
            }
        }
        
        $endTime = microtime(true);
        $endMemory = memory_get_peak_usage(true);

        // 4. Return Result with Metadata
        return [
            'algorithm' => $algorithm,
            'execution_time' => round($endTime - $startTime, 4),
            'memory_usage' => round($endMemory / 1024 / 1024, 2),
            'metrics' => [
                'total_transactions' => $this->totalTransactions,
                'min_support' => $minSupport,
                'min_confidence' => $minConfidence
            ],
            'results' => $resultData
        ];
    }

    /**
     * Prepare Data: Load from DB and transform to Basket Format
     * Output: [['ItemA', 'ItemB'], ['ItemA', 'ItemC'], ...]
     */
    protected function prepareData(): array
    {
        // Use efficient query to load details grouped by transaction
        // We use Eloquent/DB query builder to fetch and map in chunks if needed,
        // but for 10k items, `get()` is fine.
        
        $limit = (int) get_setting('max_transaction_limit', 10000);
        
        // Get latest N transaction IDs
        $latestTransactionIds = DB::table('transactions')
            ->orderBy('id', 'desc')
            ->limit($limit)
            ->pluck('id');

        $transactions = DB::table('transaction_details')
            ->select('transaction_id', 'product_name')
            ->whereIn('transaction_id', $latestTransactionIds)
            ->orderBy('transaction_id')
            ->get();

        // Group by transaction_id and transform to list of items
        $grouped = $transactions->groupBy('transaction_id')->map(function ($items) {
            return $items->pluck('product_name')
                         ->unique() // Remove duplicates within same transaction
                         ->sort()   // Sort for consistent processing
                         ->values() // Reset keys
                         ->all();   // Convert to array
        });

        return $grouped->values()->all(); // Return simple array of arrays
    }

    /**
     * Calculate Support for Itemsets
     * @param array $transactions List of transactions (itemsets)
     * @param int $k Itemset size
     * @return array ['item1,item2' => frequency]
     */
    protected function calculateItemSupport(array $transactions, int $k): array
    {
        $counts = [];

        foreach ($transactions as $transaction) {
            // For k=1, just count individual items
            if ($k === 1) {
                foreach ($transaction as $item) {
                    if (!isset($counts[$item])) $counts[$item] = 0;
                    $counts[$item]++;
                }
            } else {
                // For k>1, generate combinations and count
                $combinations = $this->getCombinations($transaction, $k);
                foreach ($combinations as $combination) {
                    $key = implode(',', $combination);
                    if (!isset($counts[$key])) $counts[$key] = 0;
                    $counts[$key]++;
                }
            }
        }

        // Calculate Support (Frequency / Total)
        $support = [];
        foreach ($counts as $item => $count) {
            $support[$item] = $count / $this->totalTransactions;
        }

        return $support; // Returns support fraction (0.0 - 1.0)
    }

    protected function filterBySupport(array $itemCounts): array
    {
        return array_filter($itemCounts, function ($support) {
            return $support >= $this->minSupport;
        });
    }

    protected function generateCandidates(array $frequentItems, int $k): array
    {
        // Join step for Apriori
        // $frequentItems is array of arrays: [['A'], ['B']] or [['A','B'], ['A','C']]
        // Simple implementation:
        // 1. Flatten unique items from frequent itemsets
        // 2. Generate combinations of size k
        // 3. Prune candidates that have infrequent subsets (optional optimization)
        
        // Simplified approach: Just generate combinations from the pool of items in L(k-1)
        // Note: A robust implementation joins L(k-1) with itself.
        
        // Extract unique single items involved in frequent itemsets
        $items = [];
        foreach ($frequentItems as $itemset) {
            foreach ($itemset as $item) {
                $items[$item] = true;
            }
        }
        $uniquePool = array_keys($items);
        sort($uniquePool);
        
        return $this->getCombinations($uniquePool, $k);
    }

    protected function countSupport(array $candidates): array
    {
        // Count support for generated candidates against the dataset
        // This is the expensive part.
        // We iterate over transactions and check if candidate is subset.
        
        $counts = [];
        // Optimization: Use a map for candidates for O(1) lookup if possible? 
        // No, we need to check if candidate is in transaction.
        
        foreach ($candidates as $candidate) {
            $key = implode(',', $candidate);
            $counts[$key] = 0;
        }
        
        foreach ($this->dataset as $transaction) {
            // Optimization: Filter transaction to only items in candidates? (Complex)
            // Naive check:
            $transactionMap = array_flip($transaction);
            
            foreach ($candidates as $candidate) {
                $allPresent = true;
                foreach ($candidate as $item) {
                    if (!isset($transactionMap[$item])) {
                        $allPresent = false;
                        break;
                    }
                }
                if ($allPresent) {
                    $counts[implode(',', $candidate)]++;
                }
            }
        }
        
        $support = [];
        foreach ($counts as $key => $count) {
            if ($count > 0) {
                $support[$key] = $count / $this->totalTransactions;
            }
        }
        
        return $support;
    }

    protected function getCombinations(array $items, int $k): array
    {
        if ($k === 1) {
            return array_map(fn($item) => [$item], $items);
        }
        
        $combinations = [];
        $n = count($items);
        
        if ($k > $n) return [];
        
        // Iterative approach to avoid recursion depth issues
        $indices = range(0, $k - 1);
        $combinations[] = array_map(fn($i) => $items[$i], $indices);
        
        while (true) {
            $i = $k - 1;
            while ($i >= 0 && $indices[$i] == $n - $k + $i) {
                $i--;
            }
            
            if ($i < 0) break;
            
            $indices[$i]++;
            for ($j = $i + 1; $j < $k; $j++) {
                $indices[$j] = $indices[$j - 1] + 1;
            }
            
            $combinations[] = array_map(fn($idx) => $items[$idx], $indices);
        }
        
        return $combinations;
    }

    protected function apriori(): array
    {
        $stages = [
            'stage_1_candidates' => [],
            'stage_2_frequent_1' => [],
            'stage_3_frequent_2' => [],
            'stage_4_frequent_3' => [],
            'final_rules' => []
        ];

        // Stage 1: All items support (Candidates)
        $itemCounts = $this->calculateItemSupport($this->dataset, 1);
        
        // Format for display
        foreach ($itemCounts as $key => $support) {
            $stages['stage_1_candidates'][] = [
                'items' => $key,
                'support' => round($support, 4), // Consistent decimal format
                'count' => round($support * $this->totalTransactions)
            ];
        }

        // Stage 2: Filter by Min Support (L1)
        $frequentL1 = $this->filterBySupport($itemCounts);
        foreach ($frequentL1 as $key => $support) {
            $stages['stage_2_frequent_1'][] = [
                'items' => $key,
                'support' => round($support, 4),
                'count' => round($support * $this->totalTransactions)
            ];
        }

        if (empty($frequentL1)) return $stages;

        $allFrequentItemsets = $frequentL1;

        // Stage 3: 2-Itemsets (L2)
        // Generate candidates from L1
        $currentL = array_keys($frequentL1);
        $candidatesL2 = $this->getCombinations($currentL, 2);
        
        // Count support for L2
        $countsL2 = $this->countSupport($candidatesL2);
        
        // Filter L2
        $frequentL2 = $this->filterBySupport($countsL2);
        
        foreach ($frequentL2 as $key => $support) {
            $stages['stage_3_frequent_2'][] = [
                'items' => $key,
                'support' => round($support, 4),
                'count' => round($support * $this->totalTransactions)
            ];
            $allFrequentItemsets[$key] = $support;
        }

        // Stage 4: 3-Itemsets (L3)
        if (!empty($frequentL2)) {
            // Generate candidates from L2 items
            // Extract unique items from L2 to form pool
            $itemsInL2 = [];
            foreach (array_keys($frequentL2) as $pair) {
                foreach (explode(',', $pair) as $item) $itemsInL2[$item] = true;
            }
            $poolL3 = array_keys($itemsInL2);
            sort($poolL3);
            
            if (count($poolL3) >= 3) {
                $candidatesL3 = $this->getCombinations($poolL3, 3);
                $countsL3 = $this->countSupport($candidatesL3);
                $frequentL3 = $this->filterBySupport($countsL3);

                foreach ($frequentL3 as $key => $support) {
                    $stages['stage_4_frequent_3'][] = [
                        'items' => $key,
                        'support' => round($support, 4),
                        'count' => round($support * $this->totalTransactions)
                    ];
                    $allFrequentItemsets[$key] = $support;
                }
            }
        }

        // Generate Rules
        $stages['final_rules'] = $this->generateRules($allFrequentItemsets);

        return $stages;
    }

    protected function generateRules(array $supportMap): array
    {
        $rules = [];
        
        // Only generate rules from itemsets with size >= 2
        foreach ($supportMap as $itemsetKey => $support) {
            $items = explode(',', $itemsetKey);
            if (count($items) < 2) continue;

            // Generate all non-empty proper subsets
            $subsets = $this->getAllSubsets($items);

            foreach ($subsets as $subset) {
                if (empty($subset) || count($subset) == count($items)) continue;

                $antecedentKey = implode(',', $subset);
                
                // Consequent is Items - Antecedent
                $consequent = array_values(array_diff($items, $subset));
                $consequentKey = implode(',', $consequent);

                // Get Support(Antecedent)
                if (!isset($supportMap[$antecedentKey])) continue;
                $antecedentSupport = $supportMap[$antecedentKey];

                if ($antecedentSupport == 0) continue;

                // Calculate Confidence
                $confidence = $support / $antecedentSupport;

                if ($confidence >= $this->minConfidence) {
                    // Calculate Lift
                    // Support(Consequent) might not be in supportMap if it wasn't frequent?
                    // But Apriori property says if AUB is frequent, A and B must be frequent.
                    // So they should be in map.
                    $consequentSupport = $supportMap[$consequentKey] ?? 0;
                    
                    $lift = ($consequentSupport > 0) ? ($confidence / $consequentSupport) : 0;

                    $rules[] = [
                        'antecedent' => implode(', ', $subset),
                        'consequent' => implode(', ', $consequent),
                        'support' => round($support, 4),
                        'confidence' => round($confidence, 4),
                        'lift' => round($lift, 4)
                    ];
                }
            }
        }

        // Sort by Lift desc
        usort($rules, fn($a, $b) => $b['lift'] <=> $a['lift']);

        return $rules;
    }

    protected function getAllSubsets(array $items): array
    {
        $subsets = [[]];
        foreach ($items as $item) {
            foreach ($subsets as $subset) {
                $subsets[] = array_merge($subset, [$item]);
            }
        }
        return $subsets;
    }
    
    // Remove these placeholders as they are now handled by separate services
    // protected function fpgrowth() { return []; }
    // protected function eclat() { return []; }
}
