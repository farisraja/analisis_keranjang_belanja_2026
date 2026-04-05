<?php

namespace App\Services;

class FpNode
{
    public $item;
    public $count;
    public $parent;
    public $children = [];
    public $next = null; // For header table linking

    public function __construct($item = null, $count = 0, $parent = null)
    {
        $this->item = $item;
        $this->count = $count;
        $this->parent = $parent;
    }
}

class FpGrowthService
{
    protected $minSupport;
    protected $minConfidence;
    protected $totalTransactions;
    protected $frequentItemsets = [];
    protected $headerTable = [];
    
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
        
        // Reset debug stages to ensure no data leakage between runs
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

        // 1. Count Frequencies (L1)
        $frequencies = [];
        foreach ($dataset as $transaction) {
            foreach ($transaction as $item) {
                if (!isset($frequencies[$item])) {
                    $frequencies[$item] = 0;
                }
                $frequencies[$item]++;
            }
        }
        
        // Stage 1: Candidates (All Items)
        // Extract from initial frequency count
        foreach ($frequencies as $item => $count) {
            $this->debugStages['stage_1_candidates'][] = [
                'items' => $item,
                'support' => round($count / $this->totalTransactions, 4),
                'count' => $count
            ];
        }

        // Filter by Min Support and Sort Descending
        $frequentItems = [];
        foreach ($frequencies as $item => $count) {
            if ($count >= $minCount) {
                $frequentItems[$item] = $count;
                // Stage 2: Frequent 1-Itemsets (L1)
                $this->debugStages['stage_2_frequent_1'][] = [
                    'items' => $item,
                    'support' => round($count / $this->totalTransactions, 4),
                    'count' => $count
                ];
            }
        }
        
        // Sort frequent items by count desc, then lexically
        uksort($frequentItems, function($a, $b) use ($frequentItems) {
            if ($frequentItems[$a] === $frequentItems[$b]) {
                return strcmp($a, $b);
            }
            return $frequentItems[$b] - $frequentItems[$a];
        });

        // 2. Build FP-Tree
        $root = new FpNode(null, 0, null);
        $this->headerTable = []; // ['item' => headNode]
        
        foreach ($dataset as $transaction) {
            // Filter and Sort transaction items
            $filteredItems = [];
            foreach ($transaction as $item) {
                if (isset($frequentItems[$item])) {
                    $filteredItems[] = $item;
                }
            }

            // Sort transaction items based on global frequency order
            usort($filteredItems, function($a, $b) use ($frequentItems) {
                $countA = $frequentItems[$a];
                $countB = $frequentItems[$b];
                if ($countA === $countB) {
                    return strcmp($a, $b);
                }
                return $countB - $countA;
            });

            if (!empty($filteredItems)) {
                $this->insertTree($filteredItems, $root, $this->headerTable);
            }
        }

        // 3. Mine FP-Tree
        // Convert header table to array of items sorted by frequency ASCENDING (bottom-up)
        $sortedItems = array_keys($frequentItems);
        $sortedItems = array_reverse($sortedItems);

        $this->mineTree($this->headerTable, $sortedItems, []);

        // 4. Generate Rules
        $rules = $this->generateRules();

        $endTime = microtime(true);
        $endMemory = memory_get_peak_usage(true);

        return $this->formatOutput(
            round($endTime - $startTime, 4),
            round($endMemory / 1024 / 1024, 2) . ' MB',
            $rules
        );
    }

    protected function insertTree(array $items, FpNode $node, array &$headerTable)
    {
        $first = array_shift($items);
        
        if (!isset($node->children[$first])) {
            $newNode = new FpNode($first, 0, $node);
            $node->children[$first] = $newNode;

            // Link to Header Table
            if (!isset($headerTable[$first])) {
                $headerTable[$first] = $newNode;
            } else {
                // Find last node in chain and append
                $current = $headerTable[$first];
                while ($current->next !== null) {
                    $current = $current->next;
                }
                $current->next = $newNode;
            }
        }

        $node->children[$first]->count++;

        if (!empty($items)) {
            $this->insertTree($items, $node->children[$first], $headerTable);
        }
    }

    /**
     * Recursive Mining of FP-Tree
     * Captures Stage 3 (L2) and Stage 4 (L3) itemsets
     */
    protected function mineTree(array $headerTable, array $itemList, array $suffix)
    {
        foreach ($itemList as $item) {
            // Form new frequent itemset: item + suffix
            $newFreqSet = array_merge([$item], $suffix);
            
            // Support of this itemset is the support of the item in the current conditional tree
            $supportCount = 0;
            $node = $headerTable[$item] ?? null;
            while ($node !== null) {
                $supportCount += $node->count;
                $node = $node->next;
            }

            // Store frequent itemset
            sort($newFreqSet);
            $key = implode(',', $newFreqSet);
            $support = $supportCount / $this->totalTransactions;
            $this->frequentItemsets[$key] = $support;

            // Debug Stages Collection (Step Recording)
            $itemCount = count($newFreqSet);
            if ($itemCount === 2) {
                $this->debugStages['stage_3_frequent_2'][] = [
                    'items' => implode(', ', $newFreqSet),
                    'support' => round($support, 4),
                    'count' => $supportCount
                ];
            } elseif ($itemCount === 3) {
                $this->debugStages['stage_4_frequent_3'][] = [
                    'items' => implode(', ', $newFreqSet),
                    'support' => round($support, 4),
                    'count' => $supportCount
                ];
            }

            // Construct Conditional Pattern Base
            $conditionalPatterns = [];
            $node = $headerTable[$item] ?? null;
            
            while ($node !== null) {
                $path = [];
                $parent = $node->parent;
                while ($parent->item !== null) { // Stop at root
                    $path[] = $parent->item;
                    $parent = $parent->parent;
                }
                if (!empty($path)) {
                    $path = array_reverse($path);
                    for ($i = 0; $i < $node->count; $i++) {
                        $conditionalPatterns[] = $path; 
                    }
                }
                $node = $node->next;
            }

            if (!empty($conditionalPatterns)) {
                // Count frequencies in conditional patterns
                $condFrequencies = [];
                foreach ($conditionalPatterns as $pat) {
                    foreach ($pat as $pItem) {
                        $condFrequencies[$pItem] = ($condFrequencies[$pItem] ?? 0) + 1;
                    }
                }

                $minCount = ceil($this->minSupport * $this->totalTransactions);
                
                // Filter items
                $condFrequentItems = [];
                foreach ($condFrequencies as $cItem => $cCount) {
                    if ($cCount >= $minCount) {
                        $condFrequentItems[$cItem] = $cCount;
                    }
                }
                
                if (!empty($condFrequentItems)) {
                    // Sort
                    uksort($condFrequentItems, function($a, $b) use ($condFrequentItems) {
                        if ($condFrequentItems[$a] === $condFrequentItems[$b]) {
                            return strcmp($a, $b);
                        }
                        return $condFrequentItems[$b] - $condFrequentItems[$a];
                    });

                    // Build Conditional Tree
                    $condRoot = new FpNode(null, 0, null);
                    $condHeaderTable = [];

                    foreach ($conditionalPatterns as $pat) {
                        $filteredPat = [];
                        foreach ($pat as $pItem) {
                            if (isset($condFrequentItems[$pItem])) {
                                $filteredPat[] = $pItem;
                            }
                        }
                        
                        // Sort
                        usort($filteredPat, function($a, $b) use ($condFrequentItems) {
                            $countA = $condFrequentItems[$a];
                            $countB = $condFrequentItems[$b];
                            if ($countA === $countB) {
                                return strcmp($a, $b);
                            }
                            return $countB - $countA;
                        });

                        if (!empty($filteredPat)) {
                            $this->insertTree($filteredPat, $condRoot, $condHeaderTable);
                        }
                    }

                    // Recursive call
                    $condSortedItems = array_keys($condFrequentItems);
                    $condSortedItems = array_reverse($condSortedItems);
                    
                    $this->mineTree($condHeaderTable, $condSortedItems, $newFreqSet);
                }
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
            'algorithm' => 'FP-Growth',
            'execution_time' => $time,
            'memory_usage' => $memory,
            'metrics' => [
                'total_transactions' => $this->totalTransactions,
                'min_support' => $this->minSupport,
                'min_confidence' => $this->minConfidence
            ],
            // Strict Output Format: Include Debug Stages
            'debug_stages' => $this->debugStages,
            'rules' => $rules
        ];
    }
}
