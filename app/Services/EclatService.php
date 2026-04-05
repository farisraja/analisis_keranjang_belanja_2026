<?php

namespace App\Services;

class EclatService
{
    protected $minSupport;
    protected $minConfidence;
    protected $totalTransactions;
    protected $frequentItemsets = [];

    // Debug Stages Collector
    // Used to store intermediate results for UI visualization
    protected $debugStages = [
        'stage_1_candidates' => [],
        'stage_2_frequent_1' => [],
        'stage_3_frequent_2' => [],
        'stage_4_frequent_3' => [],
    ];

    public function run(array $dataset, float $minSupport, float $minConfidence): array
    {
        $startTime = microtime(true);
        $startMemory = memory_get_usage();

        $this->minSupport = $minSupport;
        $this->minConfidence = $minConfidence;
        $this->totalTransactions = count($dataset);
        $this->frequentItemsets = []; // Reset
        
        // Reset debug stages
        $this->debugStages = [
            'stage_1_candidates' => [],
            'stage_2_frequent_1' => [],
            'stage_3_frequent_2' => [],
            'stage_4_frequent_3' => [],
        ];

        if ($this->totalTransactions === 0) {
            return $this->formatOutput(0, 0, []);
        }

        $minCount = ceil($this->minSupport * $this->totalTransactions);

        // 1. Convert to Vertical Format (TID-List)
        // Item -> [TID1, TID2, ...]
        $tidLists = [];
        foreach ($dataset as $tid => $transaction) {
            foreach ($transaction as $item) {
                if (!isset($tidLists[$item])) {
                    $tidLists[$item] = [];
                }
                $tidLists[$item][] = $tid;
            }
        }
        
        // Stage 1: Candidates (All Items with their counts)
        foreach ($tidLists as $item => $tids) {
            $count = count($tids);
            $this->debugStages['stage_1_candidates'][] = [
                'items' => $item,
                'support' => round($count / $this->totalTransactions, 4),
                'count' => $count
            ];
        }

        // Filter by Min Support
        $frequentTidLists = [];
        foreach ($tidLists as $item => $tids) {
            $count = count($tids);
            if ($count >= $minCount) {
                $frequentTidLists[$item] = $tids;
                // Store L1 frequent itemset
                $this->frequentItemsets[$item] = $count / $this->totalTransactions;
                
                // Stage 2: Frequent 1-Itemsets
                $this->debugStages['stage_2_frequent_1'][] = [
                    'items' => $item,
                    'support' => round($count / $this->totalTransactions, 4),
                    'count' => $count
                ];
            }
        }

        // Sort items by support (optimization for Eclat)
        uksort($frequentTidLists, function($a, $b) use ($frequentTidLists) {
            return count($frequentTidLists[$a]) <=> count($frequentTidLists[$b]);
        });

        // 2. Recursive Search (Depth First)
        $this->mine(array_keys($frequentTidLists), $frequentTidLists, $minCount);

        // 3. Generate Rules
        $rules = $this->generateRules();

        $endTime = microtime(true);
        $endMemory = memory_get_peak_usage(true);

        return $this->formatOutput(
            round($endTime - $startTime, 4),
            round($endMemory / 1024 / 1024, 2) . ' MB',
            $rules
        );
    }

    protected function mine(array $items, array $tidLists, int $minCount)
    {
        $count = count($items);
        
        for ($i = 0; $i < $count; $i++) {
            $itemA = $items[$i];
            $tidsA = $tidLists[$itemA];
            
            $nextLevelItems = [];
            $nextLevelTids = [];
            
            for ($j = $i + 1; $j < $count; $j++) {
                $itemB = $items[$j];
                $tidsB = $tidLists[$itemB];
                
                // Intersection
                $intersection = array_intersect($tidsA, $tidsB);
                $sup = count($intersection);
                
                if ($sup >= $minCount) {
                    // Form new itemset key
                    $partsA = explode(',', $itemA);
                    $partsB = explode(',', $itemB);
                    $union = array_unique(array_merge($partsA, $partsB));
                    sort($union);
                    $newKey = implode(',', $union);
                    
                    if (!isset($this->frequentItemsets[$newKey])) {
                        $this->frequentItemsets[$newKey] = $sup / $this->totalTransactions;
                        
                        // Debug Stages Collection
                        $itemCount = count($union);
                        if ($itemCount === 2) {
                            $this->debugStages['stage_3_frequent_2'][] = [
                                'items' => implode(', ', $union),
                                'support' => round($sup / $this->totalTransactions, 4),
                                'count' => $sup
                            ];
                        } elseif ($itemCount === 3) {
                            $this->debugStages['stage_4_frequent_3'][] = [
                                'items' => implode(', ', $union),
                                'support' => round($sup / $this->totalTransactions, 4),
                                'count' => $sup
                            ];
                        }

                        $nextLevelItems[] = $newKey;
                        $nextLevelTids[$newKey] = $intersection;
                    }
                }
            }
            
            if (!empty($nextLevelItems)) {
                $this->mine($nextLevelItems, $nextLevelTids, $minCount);
            }
        }
    }

    protected function generateRules(): array
    {
        $rules = [];
        
        foreach ($this->frequentItemsets as $itemsetKey => $support) {
            $items = explode(',', $itemsetKey);
            
            if (count($items) < 2) continue;

            $subsets = $this->getAllSubsets($items);

            foreach ($subsets as $subset) {
                if (empty($subset) || count($subset) === count($items)) continue;

                sort($subset);
                $antecedentKey = implode(',', $subset);
                
                $antecedentSupport = $this->frequentItemsets[$antecedentKey] ?? 0;
                
                if ($antecedentSupport == 0) continue;

                $confidence = $support / $antecedentSupport;

                if ($confidence >= $this->minConfidence) {
                    $consequent = array_values(array_diff($items, $subset));
                    sort($consequent);
                    $consequentKey = implode(',', $consequent);
                    
                    $consequentSupport = $this->frequentItemsets[$consequentKey] ?? 0;
                    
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

    protected function formatOutput($time, $memory, $rules): array
    {
        return [
            'algorithm' => 'Eclat',
            'execution_time' => $time,
            'memory_usage' => $memory,
            'metrics' => [
                'total_transactions' => $this->totalTransactions,
                'min_support' => $this->minSupport,
                'min_confidence' => $this->minConfidence
            ],
            // Strict Output Format
            'debug_stages' => $this->debugStages,
            'rules' => $rules
        ];
    }
}
