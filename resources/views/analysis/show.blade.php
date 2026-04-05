@extends('layouts.app')

@section('title', 'Analysis Results')

@php
    $results = $analysisResult->rules_found ?? [];
    
    // Determine if we have detailed stages data (checking new or old keys)
    $isDetailed = isset($results['stage_1_candidates']) || isset($results['stage_1_support']);
    
    // Extract rules safely
    if (isset($results['final_rules'])) {
        $rules = $results['final_rules'];
    } else {
        // Fallback: if not detailed structure, assume results itself is the rules array
        // But guard against the case where it's the new structure but empty rules
        $rules = isset($results['total_transactions']) ? [] : $results;
    }

    // Map stages (Priority: New Standard Keys -> Fallback: Old Legacy Keys)
    $stage1 = $results['stage_1_candidates'] ?? ($results['stage_1_support'] ?? []);
    $stage2 = $results['stage_2_frequent_1'] ?? ($results['stage_2_filtered'] ?? []);
    $stage3 = $results['stage_3_frequent_2'] ?? ($results['stage_3_two_itemsets'] ?? []);
    $stage4 = $results['stage_4_frequent_3'] ?? ($results['stage_4_three_itemsets'] ?? []);
    
    $totalTrans = $results['total_transactions'] ?? 0;
@endphp

@section('content')
<div class="space-y-6" x-data="{ activeTab: 'summary' }">
    <!-- Header Navigation -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <a href="{{ route('analysis.index') }}" class="group inline-flex items-center text-sm font-medium text-slate-500 hover:text-slate-800 transition-colors">
                <div class="w-8 h-8 rounded-full bg-white border border-slate-200 flex items-center justify-center mr-3 group-hover:border-slate-300 transition-colors">
                    <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </div>
                Back to History
            </a>
            <div class="text-xs text-slate-400 border-l border-slate-200 pl-4">Analysis ID: #{{ $analysisResult->id }}</div>
        </div>
        
        <!-- Export Button -->
        <a href="{{ route('analysis.export', $analysisResult->id) }}" class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg transition-colors shadow-sm">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            Export to Excel
        </a>
    </div>

    <!-- Performance Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 flex flex-col justify-center">
            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Algorithm</div>
            <div class="text-xl font-bold text-slate-900 capitalize flex items-center">
                <span class="w-3 h-3 rounded-full {{ $analysisResult->algorithm_type == 'apriori' ? 'bg-blue-500' : ($analysisResult->algorithm_type == 'fpgrowth' ? 'bg-purple-500' : 'bg-emerald-500') }} mr-2"></span>
                {{ $analysisResult->algorithm_type }}
            </div>
        </div>
        
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Execution Time</div>
            <div class="text-2xl font-bold text-slate-900">{{ $analysisResult->execution_time }}s</div>
            <div class="text-xs text-emerald-600 font-medium mt-1">Recorded</div>
        </div>
        
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Memory Usage</div>
            <div class="text-2xl font-bold text-slate-900">{{ $analysisResult->memory_usage }} MB</div>
            <div class="text-xs text-emerald-600 font-medium mt-1">Peak usage</div>
        </div>
        
        <div class="bg-gradient-to-br from-blue-600 to-blue-700 p-6 rounded-2xl shadow-lg shadow-blue-900/20 text-white">
            <div class="text-xs font-semibold text-blue-200 uppercase tracking-wider mb-1">Rules Found</div>
            <div class="text-3xl font-bold">{{ count($rules) }}</div>
            <div class="text-xs text-blue-100 mt-1">Strong associations</div>
        </div>
    </div>

    <!-- Configuration Info -->
    <div class="bg-slate-900 text-slate-300 px-6 py-4 rounded-xl flex items-center justify-between text-sm">
        <div class="flex gap-8">
            <div>
                <span class="text-slate-500 block text-xs uppercase tracking-wider">Min Support</span>
                <span class="font-mono text-white">{{ $analysisResult->parameters['min_support'] }}</span>
            </div>
            <div>
                <span class="text-slate-500 block text-xs uppercase tracking-wider">Min Confidence</span>
                <span class="font-mono text-white">{{ $analysisResult->parameters['min_confidence'] }}</span>
            </div>
            @if($totalTrans > 0)
            <div>
                <span class="text-slate-500 block text-xs uppercase tracking-wider">Total Transactions</span>
                <span class="font-mono text-white">{{ number_format($totalTrans) }}</span>
            </div>
            @endif
        </div>
        <div class="text-xs text-slate-500">
            Generated {{ $analysisResult->created_at->format('M d, Y H:i:s') }}
        </div>
    </div>

    <!-- Tabs Navigation -->
    @if($isDetailed)
    <div class="border-b border-slate-200">
        <nav class="-mb-px flex space-x-8" aria-label="Tabs">
            <button @click="activeTab = 'summary'" :class="activeTab === 'summary' ? 'border-blue-500 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                Summary (Rules)
            </button>
            <button @click="activeTab = 'stage1'" :class="activeTab === 'stage1' ? 'border-blue-500 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                Stage 1 (Candidates)
            </button>
            <button @click="activeTab = 'stage2'" :class="activeTab === 'stage2' ? 'border-blue-500 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                Stage 2 (L1 Frequent)
            </button>
            <button @click="activeTab = 'stage3'" :class="activeTab === 'stage3' ? 'border-blue-500 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                Stage 3 (L2 Pairs)
            </button>
            <button @click="activeTab = 'stage4'" :class="activeTab === 'stage4' ? 'border-blue-500 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                Stage 4 (L3 Triples)
            </button>
        </nav>
    </div>
    @endif

    <!-- Rules Table (Summary Tab) -->
    <div x-show="activeTab === 'summary'" class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs text-slate-500 uppercase tracking-wider">
                        <th class="px-6 py-4 font-semibold">No</th>
                        <th class="px-6 py-4 font-semibold">Antecedent (Jika beli...)</th>
                        <th class="px-6 py-4 font-semibold">Consequent (Maka beli...)</th>
                        <th class="px-6 py-4 font-semibold text-center">Support</th>
                        <th class="px-6 py-4 font-semibold text-center">Confidence</th>
                        <th class="px-6 py-4 font-semibold text-center">Lift Ratio</th>
                        <th class="px-6 py-4 font-semibold text-center">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rules as $index => $rule)
                    <tr class="hover:bg-blue-50/30 transition-colors">
                        <td class="px-6 py-4 text-slate-500 text-sm">{{ $loop->iteration }}</td>
                        <td class="px-6 py-4 text-slate-700 text-sm font-medium">{{ $rule['antecedent'] }}</td>
                        <td class="px-6 py-4 text-slate-700 text-sm font-medium">{{ $rule['consequent'] }}</td>
                        <td class="px-6 py-4 text-center text-sm">{{ number_format($rule['support'] * 100, 2) }}%</td>
                        <td class="px-6 py-4 text-center text-sm">{{ number_format($rule['confidence'] * 100, 2) }}%</td>
                        <td class="px-6 py-4 text-center text-sm font-mono {{ $rule['lift'] > 1 ? 'text-emerald-600 font-bold' : 'text-rose-500' }}">
                            {{ number_format($rule['lift'], 2) }}
                        </td>
                        <td class="px-6 py-4 text-center text-sm">
                            @if($rule['lift'] > 1)
                                <span class="px-2 py-1 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold">Positif (Kuat)</span>
                            @elseif($rule['lift'] < 1)
                                <span class="px-2 py-1 rounded-full bg-rose-100 text-rose-700 text-xs font-medium">Negatif (Lemah)</span>
                            @else
                                <span class="px-2 py-1 rounded-full bg-slate-100 text-slate-600 text-xs">Netral</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                            No rules generated based on current threshold.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Stage 1 Table -->
    @if($isDetailed)
    <div x-show="activeTab === 'stage1'" class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden" style="display: none;">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
            <h3 class="font-semibold text-slate-800">Stage 1: Candidate 1-Itemsets</h3>
            <p class="text-sm text-slate-500">Frekuensi kemunculan setiap item tunggal</p>
        </div>
        <div class="overflow-x-auto max-h-[500px]">
            <table class="w-full text-left border-collapse">
                <thead class="sticky top-0 bg-slate-50 z-10 shadow-sm">
                    <tr class="text-xs text-slate-500 uppercase tracking-wider">
                        <th class="px-6 py-3 font-semibold border-b border-slate-200">Item Name</th>
                        <th class="px-6 py-3 font-semibold border-b border-slate-200 text-center">Support (%)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($stage1 as $item)
                    <tr class="hover:bg-slate-50">
                        <td class="px-6 py-3 text-sm text-slate-700">{{ $item['items'] }}</td>
                        <td class="px-6 py-3 text-sm text-center font-mono">{{ number_format($item['support'] * 100, 2) }}%</td>
                    </tr>
                    @empty
                    <tr><td colspan="2" class="px-6 py-4 text-center text-slate-400">No data</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Stage 2 Table -->
    <div x-show="activeTab === 'stage2'" class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden" style="display: none;">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
            <h3 class="font-semibold text-slate-800">Stage 2: Frequent 1-Itemsets (Filtered)</h3>
            <p class="text-sm text-slate-500">Item yang lolos minimum support > {{ $analysisResult->parameters['min_support'] * 100 }}%</p>
        </div>
        <div class="overflow-x-auto max-h-[500px]">
            <table class="w-full text-left border-collapse">
                <thead class="sticky top-0 bg-slate-50 z-10 shadow-sm">
                    <tr class="text-xs text-slate-500 uppercase tracking-wider">
                        <th class="px-6 py-3 font-semibold border-b border-slate-200">Item Name</th>
                        <th class="px-6 py-3 font-semibold border-b border-slate-200 text-center">Support (%)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($stage2 as $item)
                    <tr class="hover:bg-slate-50">
                        <td class="px-6 py-3 text-sm text-slate-700 font-medium">{{ $item['items'] }}</td>
                        <td class="px-6 py-3 text-sm text-center font-mono text-blue-600 font-bold">{{ number_format($item['support'] * 100, 2) }}%</td>
                    </tr>
                    @empty
                    <tr><td colspan="2" class="px-6 py-4 text-center text-slate-400">No data passed the filter</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Stage 3 Table -->
    <div x-show="activeTab === 'stage3'" class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden" style="display: none;">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
            <h3 class="font-semibold text-slate-800">Stage 3: Frequent 2-Itemsets</h3>
            <p class="text-sm text-slate-500">Pasangan item yang sering dibeli bersamaan</p>
        </div>
        <div class="overflow-x-auto max-h-[500px]">
            <table class="w-full text-left border-collapse">
                <thead class="sticky top-0 bg-slate-50 z-10 shadow-sm">
                    <tr class="text-xs text-slate-500 uppercase tracking-wider">
                        <th class="px-6 py-3 font-semibold border-b border-slate-200">Item Combination</th>
                        <th class="px-6 py-3 font-semibold border-b border-slate-200 text-center">Support (%)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($stage3 as $item)
                    <tr class="hover:bg-slate-50">
                        <td class="px-6 py-3 text-sm text-slate-700 font-medium">{{ $item['items'] }}</td>
                        <td class="px-6 py-3 text-sm text-center font-mono text-emerald-600 font-bold">{{ number_format($item['support'] * 100, 2) }}%</td>
                    </tr>
                    @empty
                    <tr><td colspan="2" class="px-6 py-4 text-center text-slate-400">No 2-item combinations found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Stage 4 Table -->
    <div x-show="activeTab === 'stage4'" class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden" style="display: none;">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
            <h3 class="font-semibold text-slate-800">Stage 4: Frequent 3-Itemsets</h3>
            <p class="text-sm text-slate-500">Kombinasi 3 item yang sering dibeli bersamaan</p>
        </div>
        <div class="overflow-x-auto max-h-[500px]">
            <table class="w-full text-left border-collapse">
                <thead class="sticky top-0 bg-slate-50 z-10 shadow-sm">
                    <tr class="text-xs text-slate-500 uppercase tracking-wider">
                        <th class="px-6 py-3 font-semibold border-b border-slate-200">Item Combination</th>
                        <th class="px-6 py-3 font-semibold border-b border-slate-200 text-center">Support (%)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($stage4 as $item)
                    <tr class="hover:bg-slate-50">
                        <td class="px-6 py-3 text-sm text-slate-700 font-medium">{{ $item['items'] }}</td>
                        <td class="px-6 py-3 text-sm text-center font-mono text-purple-600 font-bold">{{ number_format($item['support'] * 100, 2) }}%</td>
                    </tr>
                    @empty
                    <tr><td colspan="2" class="px-6 py-4 text-center text-slate-400">No 3-item combinations found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
@endsection
