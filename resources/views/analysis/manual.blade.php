@extends('layouts.app')

@section('title', 'Simulation Lab')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Simulation Lab</h1>
            <p class="text-slate-500 text-sm">Sandbox mode for manual transaction analysis</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('analysis.index') }}" class="text-sm text-slate-500 hover:text-slate-800">Back to History</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Input Zone (Left) -->
        <div class="lg:col-span-4 space-y-6">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sticky top-24">
                <div class="flex items-center mb-6">
                    <div class="w-10 h-10 bg-slate-900 rounded-lg flex items-center justify-center text-white mr-3 shadow-lg shadow-slate-900/20">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.384-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-display font-bold text-slate-800">Configuration</h3>
                        <p class="text-xs text-slate-500">Define data & parameters</p>
                    </div>
                </div>

                <form action="{{ route('simulation.analyze') }}" method="POST" x-data="{ loading: false }" @submit="loading = true">
                    @csrf
                    
                    <!-- Textarea -->
                    <div class="mb-6">
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-sm font-semibold text-slate-700">Transaction Data</label>
                            <button type="button" onclick="loadDemoData()" class="text-xs text-blue-600 hover:text-blue-700 font-medium">
                                Load Demo Data
                            </button>
                        </div>
                        <textarea 
                            name="dataset_text" 
                            id="dataset_text" 
                            rows="10" 
                            class="w-full rounded-xl border-slate-200 focus:border-blue-500 focus:ring-blue-500 text-sm font-mono text-slate-600 leading-relaxed bg-slate-50"
                            placeholder="Roti, Susu, Telur&#10;Roti, Popok, Bir&#10;..."
                        >{{ old('dataset_text', $input['dataset_text'] ?? '') }}</textarea>
                        @error('dataset_text')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                        <p class="mt-2 text-xs text-slate-400">Format: One transaction per line, items separated by commas. Max 100 lines.</p>
                    </div>

                    <!-- Parameters -->
                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Min. Support</label>
                            <div class="relative">
                                <input type="number" step="0.001" min="0.001" max="1" name="min_support" value="{{ old('min_support', $input['min_support'] ?? 0.3) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                                <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                                    <span class="text-slate-400 text-xs">Threshold</span>
                                </div>
                            </div>
                            <p class="text-xs text-slate-400 mt-1.5">Recommended: 0.3 (30%)</p>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Min. Confidence</label>
                            <div class="relative">
                                <input type="number" step="0.001" min="0.001" max="1" name="min_confidence" value="{{ old('min_confidence', $input['min_confidence'] ?? 0.7) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                                <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                                    <span class="text-slate-400 text-xs">Threshold</span>
                                </div>
                            </div>
                            <p class="text-xs text-slate-400 mt-1.5">Recommended: 0.7 (70%)</p>
                        </div>
                    </div>

                    <!-- Algorithm -->
                    <div class="mb-8">
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Algorithm</label>
                        <div class="relative">
                            <select name="algorithm" class="w-full appearance-none bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all cursor-pointer hover:bg-white">
                                <option value="apriori" {{ old('algorithm', $input['algorithm'] ?? 'apriori') == 'apriori' ? 'selected' : '' }}>Apriori (Standard)</option>
                                <option value="fpgrowth" {{ old('algorithm', $input['algorithm'] ?? '') == 'fpgrowth' ? 'selected' : '' }}>FP-Growth (Fast)</option>
                                <option value="eclat" {{ old('algorithm', $input['algorithm'] ?? '') == 'eclat' ? 'selected' : '' }}>Eclat (Vertical)</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-slate-500">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-slate-900 text-white font-medium py-3.5 px-4 rounded-xl hover:bg-slate-800 focus:ring-4 focus:ring-slate-200 transition-all shadow-lg shadow-slate-900/20 disabled:opacity-75 disabled:cursor-not-allowed flex justify-center items-center" :disabled="loading">
                        <span x-show="!loading">
                            <svg class="w-5 h-5 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            Simulate Analysis
                        </span>
                        <span x-show="loading" class="flex items-center" x-cloak>
                            <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Processing...
                        </span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Result Zone (Right) -->
        <div class="lg:col-span-8">
            @if(isset($results))
                @php
                    $resultData = $results['results'];
                    $rules = $resultData['final_rules'] ?? [];
                    $stage1 = $resultData['stage_1_candidates'] ?? [];
                    $stage2 = $resultData['stage_2_frequent_1'] ?? [];
                    $stage3 = $resultData['stage_3_frequent_2'] ?? [];
                    $stage4 = $resultData['stage_4_frequent_3'] ?? [];
                @endphp

                <div class="space-y-6" x-data="{ activeTab: 'summary' }">
                    <!-- Metrics Cards -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                         <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
                            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Time</div>
                            <div class="text-lg font-bold text-slate-900">{{ $results['execution_time'] }}s</div>
                        </div>
                        <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
                            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Memory</div>
                            <div class="text-lg font-bold text-slate-900">{{ $results['memory_usage'] }} MB</div>
                        </div>
                        <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
                            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Transactions</div>
                            <div class="text-lg font-bold text-slate-900">{{ $results['metrics']['total_transactions'] }}</div>
                        </div>
                         <div class="bg-gradient-to-br from-blue-600 to-blue-700 p-4 rounded-xl shadow-lg text-white">
                            <div class="text-xs font-semibold text-blue-200 uppercase tracking-wider mb-1">Rules</div>
                            <div class="text-2xl font-bold">{{ count($rules) }}</div>
                        </div>
                    </div>

                    <!-- Tabs -->
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                        <div class="border-b border-slate-200 px-6">
                            <nav class="-mb-px flex space-x-6 overflow-x-auto" aria-label="Tabs">
                                <button @click="activeTab = 'summary'" :class="activeTab === 'summary' ? 'border-blue-500 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700'" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                                    Final Rules
                                </button>
                                <button @click="activeTab = 'stage1'" :class="activeTab === 'stage1' ? 'border-blue-500 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700'" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                                    Stage 1 (Candidates)
                                </button>
                                <button @click="activeTab = 'stage2'" :class="activeTab === 'stage2' ? 'border-blue-500 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700'" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                                    Stage 2 (L1)
                                </button>
                                <button @click="activeTab = 'stage3'" :class="activeTab === 'stage3' ? 'border-blue-500 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700'" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                                    Stage 3 (L2)
                                </button>
                                <button @click="activeTab = 'stage4'" :class="activeTab === 'stage4' ? 'border-blue-500 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700'" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors">
                                    Stage 4 (L3)
                                </button>
                            </nav>
                        </div>

                        <!-- Tab Content -->
                        <div class="p-0">
                            <!-- Rules Tab -->
                            <div x-show="activeTab === 'summary'" class="overflow-x-auto">
                                <table class="w-full text-left border-collapse">
                                    <thead class="bg-slate-50">
                                        <tr class="text-xs text-slate-500 uppercase tracking-wider">
                                            <th class="px-6 py-3 font-semibold border-b border-slate-200">Rule</th>
                                            <th class="px-6 py-3 font-semibold border-b border-slate-200 text-center">Support</th>
                                            <th class="px-6 py-3 font-semibold border-b border-slate-200 text-center">Conf.</th>
                                            <th class="px-6 py-3 font-semibold border-b border-slate-200 text-center">Lift</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse($rules as $rule)
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-6 py-3 text-sm text-slate-700">
                                                <span class="font-medium text-slate-900">{{ $rule['antecedent'] }}</span>
                                                <span class="text-slate-400 mx-2">→</span>
                                                <span class="font-medium text-blue-600">{{ $rule['consequent'] }}</span>
                                            </td>
                                            <td class="px-6 py-3 text-sm text-center font-mono">{{ number_format($rule['support'] * 100, 1) }}%</td>
                                            <td class="px-6 py-3 text-sm text-center font-mono">{{ number_format($rule['confidence'] * 100, 1) }}%</td>
                                            <td class="px-6 py-3 text-sm text-center font-mono {{ $rule['lift'] > 1 ? 'text-emerald-600 font-bold' : 'text-rose-500' }}">
                                                {{ number_format($rule['lift'], 2) }}
                                            </td>
                                        </tr>
                                        @empty
                                        <tr><td colspan="4" class="px-6 py-8 text-center text-slate-400">No rules found matching criteria.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <!-- Stage 1 -->
                            <div x-show="activeTab === 'stage1'" class="overflow-x-auto" style="display: none;">
                                <table class="w-full text-left border-collapse">
                                    <thead class="bg-slate-50">
                                        <tr class="text-xs text-slate-500 uppercase tracking-wider">
                                            <th class="px-6 py-3 font-semibold border-b border-slate-200">Item</th>
                                            <th class="px-6 py-3 font-semibold border-b border-slate-200 text-center">Support</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse($stage1 as $item)
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-6 py-3 text-sm text-slate-700">{{ $item['items'] }}</td>
                                            <td class="px-6 py-3 text-sm text-center font-mono">{{ number_format($item['support'] * 100, 1) }}%</td>
                                        </tr>
                                        @empty
                                        <tr><td colspan="2" class="px-6 py-8 text-center text-slate-400">No data</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <!-- Stage 2 -->
                            <div x-show="activeTab === 'stage2'" class="overflow-x-auto" style="display: none;">
                                <table class="w-full text-left border-collapse">
                                    <thead class="bg-slate-50">
                                        <tr class="text-xs text-slate-500 uppercase tracking-wider">
                                            <th class="px-6 py-3 font-semibold border-b border-slate-200">Item</th>
                                            <th class="px-6 py-3 font-semibold border-b border-slate-200 text-center">Support</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse($stage2 as $item)
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-6 py-3 text-sm text-slate-700 font-medium">{{ $item['items'] }}</td>
                                            <td class="px-6 py-3 text-sm text-center font-mono text-blue-600">{{ number_format($item['support'] * 100, 1) }}%</td>
                                        </tr>
                                        @empty
                                        <tr><td colspan="2" class="px-6 py-8 text-center text-slate-400">No filtered items</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <!-- Stage 3 -->
                            <div x-show="activeTab === 'stage3'" class="overflow-x-auto" style="display: none;">
                                <table class="w-full text-left border-collapse">
                                    <thead class="bg-slate-50">
                                        <tr class="text-xs text-slate-500 uppercase tracking-wider">
                                            <th class="px-6 py-3 font-semibold border-b border-slate-200">Pair</th>
                                            <th class="px-6 py-3 font-semibold border-b border-slate-200 text-center">Support</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse($stage3 as $item)
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-6 py-3 text-sm text-slate-700 font-medium">{{ $item['items'] }}</td>
                                            <td class="px-6 py-3 text-sm text-center font-mono text-emerald-600">{{ number_format($item['support'] * 100, 1) }}%</td>
                                        </tr>
                                        @empty
                                        <tr><td colspan="2" class="px-6 py-8 text-center text-slate-400">No frequent pairs</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <!-- Stage 4 -->
                            <div x-show="activeTab === 'stage4'" class="overflow-x-auto" style="display: none;">
                                <table class="w-full text-left border-collapse">
                                    <thead class="bg-slate-50">
                                        <tr class="text-xs text-slate-500 uppercase tracking-wider">
                                            <th class="px-6 py-3 font-semibold border-b border-slate-200">Triple</th>
                                            <th class="px-6 py-3 font-semibold border-b border-slate-200 text-center">Support</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse($stage4 as $item)
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-6 py-3 text-sm text-slate-700 font-medium">{{ $item['items'] }}</td>
                                            <td class="px-6 py-3 text-sm text-center font-mono text-purple-600">{{ number_format($item['support'] * 100, 1) }}%</td>
                                        </tr>
                                        @empty
                                        <tr><td colspan="2" class="px-6 py-8 text-center text-slate-400">No frequent triples</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <!-- Empty State -->
                <div class="h-full min-h-[400px] flex flex-col items-center justify-center text-slate-400 bg-slate-50 rounded-xl border-2 border-dashed border-slate-200">
                    <svg class="w-16 h-16 mb-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                    <p class="text-lg font-medium">Ready to Simulate</p>
                    <p class="text-sm">Enter transaction data on the left to begin</p>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
function loadDemoData() {
    const demoData = `Roti, Susu, Telur
Roti, Popok, Bir
Susu, Diapers, Bir, Telur
Roti, Susu, Diapers, Bir
Roti, Susu, Diapers, Cola`;
    document.getElementById('dataset_text').value = demoData;
}
</script>
@endsection
