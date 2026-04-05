@extends('layouts.app')

@section('title', 'Analysis Engine')

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-4 gap-8 items-start">
    <!-- Configuration Panel -->
    <div class="xl:col-span-1">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sticky top-24">
            <div class="flex items-center mb-6">
                <div class="w-10 h-10 bg-slate-900 rounded-lg flex items-center justify-center text-white mr-3 shadow-lg shadow-slate-900/20">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.384-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-display font-bold text-slate-800">New Analysis</h3>
                    <p class="text-xs text-slate-500">Configure parameters</p>
                </div>
            </div>

            <form action="{{ route('analysis.store') }}" method="POST" class="space-y-5" x-data="{ loading: false }" @submit="loading = true">
                @csrf
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Algorithm</label>
                    <div class="relative">
                        <select name="algorithm" class="w-full appearance-none bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all cursor-pointer hover:bg-white">
                            <option value="apriori">Apriori (Standard)</option>
                            <option value="fpgrowth">FP-Growth (Fast)</option>
                            <option value="eclat">Eclat (Vertical)</option>
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-slate-500">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Min. Support</label>
                    <div class="relative">
                        <input type="number" step="0.001" name="min_support" value="0.01" min="0.001" max="1" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" required>
                        <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                            <span class="text-slate-400 text-xs">Threshold</span>
                        </div>
                    </div>
                    <p class="text-xs text-slate-400 mt-1.5">Recommended: 0.01 (1%) for large datasets</p>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Min. Confidence</label>
                    <div class="relative">
                        <input type="number" step="0.001" name="min_confidence" value="0.5" min="0.001" max="1" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-4 text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" required>
                         <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                            <span class="text-slate-400 text-xs">Threshold</span>
                        </div>
                    </div>
                    <p class="text-xs text-slate-400 mt-1.5">Recommended: 0.5 (50%) reliability</p>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full bg-slate-900 text-white font-medium py-3.5 px-4 rounded-xl hover:bg-slate-800 focus:ring-4 focus:ring-slate-200 transition-all shadow-lg shadow-slate-900/20 disabled:opacity-75 disabled:cursor-not-allowed flex justify-center items-center" :disabled="loading">
                        <span x-show="!loading">Execute Analysis</span>
                        <span x-show="loading" class="flex items-center" x-cloak>
                            <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Running Engine...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- History Table -->
    <div class="xl:col-span-3">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                <h3 class="font-display font-semibold text-slate-800">History Log</h3>
                @if($histories->count() > 0)
                <button onclick="confirmClearAll()" class="inline-flex items-center px-3 py-1.5 bg-white border border-rose-200 rounded-lg text-xs font-medium text-rose-600 hover:bg-rose-50 transition-colors shadow-sm">
                    <svg class="w-3.5 h-3.5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    Clear Analysis Log
                </button>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="text-xs text-slate-500 uppercase tracking-wider border-b border-slate-100 bg-slate-50/50">
                            <th class="px-6 py-4 font-semibold">ID & Date</th>
                            <th class="px-6 py-4 font-semibold">Algorithm</th>
                            <th class="px-6 py-4 font-semibold">Parameters</th>
                            <th class="px-6 py-4 font-semibold">Metrics</th>
                            <th class="px-6 py-4 font-semibold">Rules</th>
                            <th class="px-6 py-4 font-semibold text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse($histories as $history)
                        <tr class="hover:bg-blue-50/30 transition-colors group">
                            <td class="px-6 py-4">
                                <div class="text-sm font-medium text-slate-900">#{{ $history->id }}</div>
                                <div class="text-xs text-slate-500">{{ $history->created_at->format('M d, H:i') }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium capitalize border {{ $history->algorithm_type == 'apriori' ? 'bg-blue-50 text-blue-700 border-blue-100' : ($history->algorithm_type == 'fpgrowth' ? 'bg-purple-50 text-purple-700 border-purple-100' : 'bg-emerald-50 text-emerald-700 border-emerald-100') }}">
                                    {{ $history->algorithm_type }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-xs text-slate-600 space-y-1">
                                    <div class="flex items-center"><span class="w-12 text-slate-400">Sup:</span> {{ $history->parameters['min_support'] }}</div>
                                    <div class="flex items-center"><span class="w-12 text-slate-400">Conf:</span> {{ $history->parameters['min_confidence'] }}</div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-xs text-slate-600 space-y-1">
                                    <div class="flex items-center"><svg class="w-3 h-3 mr-1 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> {{ $history->execution_time }}s</div>
                                    <div class="flex items-center"><svg class="w-3 h-3 mr-1 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg> {{ $history->memory_usage }} MB</div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-sm font-bold text-slate-900">{{ count($history->rules_found ?? []) }}</span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end space-x-3">
                                    <a href="{{ route('analysis.show', $history) }}" class="text-sm font-medium text-blue-600 hover:text-blue-800 hover:underline">View Report</a>
                                    <button onclick="confirmDelete({{ $history->id }}, '{{ $history->created_at->format('d M Y H:i') }}')" class="text-slate-400 hover:text-rose-600 transition-colors p-1 rounded-full hover:bg-rose-50" title="Hapus riwayat ini">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                No analysis performed yet.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
                {{ $histories->links() }}
            </div>
        </div>
    </div>
</div>

<!-- Forms for actions -->
<form id="clear-all-form" action="{{ route('analysis.clear_all') }}" method="POST" class="hidden">
    @csrf
</form>

<form id="delete-form" method="POST" class="hidden">
    @csrf
    @method('DELETE')
</form>

<script>
    function confirmClearAll() {
        Swal.fire({
            title: 'Bersihkan Seluruh Log?',
            text: "PERINGATAN: Semua riwayat analisis yang pernah disimpan akan dihapus permanen!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#9f1239', // Rose-800
            cancelButtonColor: '#64748b', // Slate-500
            confirmButtonText: 'Ya, Bersihkan Semua!',
            cancelButtonText: 'Batal',
            focusCancel: true
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('clear-all-form').submit();
            }
        })
    }

    function confirmDelete(id, date) {
        Swal.fire({
            title: 'Hapus Riwayat Ini?',
            text: "Data hasil analisis tanggal " + date + " akan hilang.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48', // Rose-600
            cancelButtonColor: '#64748b', // Slate-500
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                let form = document.getElementById('delete-form');
                form.action = `/analysis/${id}`;
                form.submit();
            }
        })
    }
</script>
@endsection
