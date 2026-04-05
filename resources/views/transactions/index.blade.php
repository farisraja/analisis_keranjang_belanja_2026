@extends('layouts.app')

@section('title', 'Data Penjualan')

@section('content')
<!-- Header & Actions -->
<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-8 gap-4">
    <div>
        <h2 class="text-xl font-display font-bold text-slate-800">Transaction Management</h2>
        <p class="text-slate-500 mt-1">Manage transaction history ({{ $transactions->total() }} records)</p>
    </div>
    
    <div class="flex gap-3">
        <!-- Truncate Button -->
        <button onclick="confirmTruncate()" class="inline-flex items-center px-4 py-2 bg-rose-100 text-rose-700 rounded-lg text-sm font-medium hover:bg-rose-200 transition-colors border border-rose-200 shadow-sm">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
            Reset Database
        </button>
    </div>
</div>

<!-- Table -->
<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs text-slate-500 uppercase tracking-wider">
                    <th class="px-6 py-4 font-semibold">No Faktur</th>
                    <th class="px-6 py-4 font-semibold">Date</th>
                    <th class="px-6 py-4 font-semibold text-center">Items Count</th>
                    <th class="px-6 py-4 font-semibold text-center">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($transactions as $transaction)
                <tr class="hover:bg-blue-50/30 transition-colors group">
                    <td class="px-6 py-4 text-sm font-medium text-slate-900">{{ $transaction->no_faktur }}</td>
                    <td class="px-6 py-4 text-sm text-slate-500">{{ $transaction->created_at->format('d M Y H:i') }}</td>
                    <td class="px-6 py-4 text-center">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700 border border-blue-100">
                            {{ $transaction->details_count }} Items
                        </span>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <button onclick="confirmDelete('{{ $transaction->no_faktur }}')" class="text-rose-400 hover:text-rose-600 transition-colors p-1 rounded hover:bg-rose-50">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="px-6 py-12 text-center text-slate-400">
                        <div class="flex flex-col items-center">
                            <svg class="w-12 h-12 mb-3 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            <p>No transactions found. Import data to get started.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
        {{ $transactions->links() }}
    </div>
</div>

<!-- Forms for actions -->
<form id="truncate-form" action="{{ route('transactions.truncate') }}" method="POST" class="hidden">
    @csrf
</form>

<form id="delete-form" method="POST" class="hidden">
    @csrf
    @method('DELETE')
</form>

<script>
    function confirmTruncate() {
        Swal.fire({
            title: 'Hapus Semua Data?',
            text: "Semua 10.000+ data transaksi akan hilang permanen! Hasil analisis juga akan di-reset.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48', // Rose-600
            cancelButtonColor: '#64748b', // Slate-500
            confirmButtonText: 'Ya, Reset Data!',
            cancelButtonText: 'Batal',
            focusCancel: true
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('truncate-form').submit();
            }
        })
    }

    function confirmDelete(noFaktur) {
        Swal.fire({
            title: 'Hapus Transaksi?',
            text: "Anda yakin ingin menghapus transaksi " + noFaktur + "?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                let form = document.getElementById('delete-form');
                form.action = `/transactions/${noFaktur}`;
                form.submit();
            }
        })
    }
</script>
@endsection
