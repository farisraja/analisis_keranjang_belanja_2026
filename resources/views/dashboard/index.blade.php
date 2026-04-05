@extends('layouts.app')

@section('title', 'System Overview')

@section('content')
<div class="space-y-8">
    <!-- Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <x-stat-card 
            title="Total Products" 
            value="{{ number_format($totalProducts) }}" 
            subtext="Items in catalog"
            color="blue"
        >
            <x-slot name="icon">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
            </x-slot>
        </x-stat-card>

        <x-stat-card 
            title="Total Transactions" 
            value="{{ number_format($totalTransactions) }}" 
            subtext="Processed invoices"
            color="indigo"
        >
            <x-slot name="icon">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            </x-slot>
        </x-stat-card>

        <x-stat-card 
            title="Avg. Execution Time" 
            value="{{ number_format($performanceMetrics->avg_time ?? 0, 3) }}s" 
            subtext="Performance Metric"
            trend="up"
            color="emerald"
        >
            <x-slot name="icon">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </x-slot>
        </x-stat-card>

        <x-stat-card 
            title="Avg. Memory Usage" 
            value="{{ number_format($performanceMetrics->avg_memory ?? 0, 1) }}MB" 
            subtext="Resource Efficiency"
            trend="up"
            color="purple"
        >
            <x-slot name="icon">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.384-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
            </svg>
            </x-slot>
        </x-stat-card>
    </div>

    <!-- Main Content Area: Bento Grid Style -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Recent Analysis (2/3 width) -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden flex flex-col">
            <div class="px-6 py-5 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                <h3 class="font-display font-semibold text-slate-800">Recent Analysis Runs</h3>
                <a href="{{ route('analysis.index') }}" class="text-sm font-medium text-blue-600 hover:text-blue-700 transition-colors">View All &rarr;</a>
            </div>
            
            <div class="flex-1 overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="text-xs text-slate-500 uppercase tracking-wider border-b border-slate-100 bg-slate-50/50">
                            <th class="px-6 py-4 font-semibold">Algorithm</th>
                            <th class="px-6 py-4 font-semibold">Date</th>
                            <th class="px-6 py-4 font-semibold">Metrics</th>
                            <th class="px-6 py-4 font-semibold text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse($latestAnalysis as $analysis)
                        <tr class="hover:bg-blue-50/30 transition-colors group">
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <div class="h-8 w-8 rounded-lg flex items-center justify-center mr-3
                                        {{ $analysis->algorithm_type == 'apriori' ? 'bg-blue-100 text-blue-600' : 
                                           ($analysis->algorithm_type == 'fpgrowth' ? 'bg-purple-100 text-purple-600' : 'bg-emerald-100 text-emerald-600') }}">
                                        <span class="font-bold text-xs">{{ strtoupper(substr($analysis->algorithm_type, 0, 1)) }}</span>
                                    </div>
                                    <span class="font-medium text-slate-700 capitalize">{{ $analysis->algorithm_type }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-500">
                                {{ $analysis->created_at->diffForHumans() }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-4 text-xs text-slate-500">
                                    <span class="flex items-center" title="Execution Time">
                                        <svg class="w-3.5 h-3.5 mr-1 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        {{ $analysis->execution_time }}s
                                    </span>
                                    <span class="flex items-center" title="Memory Usage">
                                        <svg class="w-3.5 h-3.5 mr-1 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                                        {{ $analysis->memory_usage }}MB
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('analysis.show', $analysis) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-white border border-slate-200 text-slate-400 hover:text-blue-600 hover:border-blue-200 transition-all shadow-sm">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center text-slate-400">
                                    <svg class="w-12 h-12 mb-3 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                    <p class="text-sm">No analysis history found.</p>
                                    <a href="{{ route('analysis.index') }}" class="mt-2 text-sm text-blue-600 hover:underline">Start your first analysis</a>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Quick Actions (1/3 width) -->
        <div class="space-y-6">
            <!-- Action Card -->
            <div class="bg-gradient-to-br from-slate-900 to-slate-800 rounded-2xl p-6 text-white shadow-xl relative overflow-hidden group">
                <div class="absolute top-0 right-0 -mt-4 -mr-4 w-24 h-24 bg-blue-500 rounded-full opacity-20 group-hover:scale-150 transition-transform duration-700"></div>
                
                <h3 class="font-display font-bold text-xl mb-2 relative z-10">Start New Analysis</h3>
                <p class="text-slate-300 text-sm mb-6 relative z-10">Run advanced algorithms on your latest transaction data to find hidden patterns.</p>
                
                <a href="{{ route('analysis.index') }}" class="inline-flex items-center bg-blue-600 hover:bg-blue-500 text-white font-medium py-2.5 px-4 rounded-lg transition-colors w-full justify-center relative z-10 shadow-lg shadow-blue-900/50">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                    Launch Engine
                </a>
            </div>

            <!-- Import Card -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm hover:shadow-md transition-shadow">
                <div class="flex items-center mb-4">
                    <div class="p-2 bg-emerald-50 text-emerald-600 rounded-lg mr-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                    </div>
                    <h3 class="font-display font-semibold text-slate-800">Import Data</h3>
                </div>
                <p class="text-slate-500 text-sm mb-4">Upload new transactions or product catalogs via CSV/Excel.</p>
                <a href="{{ route('import.index') }}" class="text-sm font-medium text-blue-600 hover:text-blue-700 flex items-center">
                    Go to Upload <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path></svg>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
