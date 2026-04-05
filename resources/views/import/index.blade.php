@extends('layouts.app')

@section('title', 'Data Management')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-8">
            <div class="mb-8 text-center">
                <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                </div>
                <h2 class="text-2xl font-display font-bold text-slate-900">Import Data Source</h2>
                <p class="text-slate-500 mt-2">Upload your product catalog or transaction history to begin analysis.</p>
            </div>

            <form action="{{ route('import.store') }}" method="POST" enctype="multipart/form-data" class="space-y-8" x-data="{ type: 'transactions', loading: false }" @submit="loading = true">
                @csrf
                
                <!-- Type Selection -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <label class="relative group cursor-pointer">
                        <input type="radio" name="type" value="products" x-model="type" class="peer sr-only">
                        <div class="p-4 rounded-xl border-2 border-slate-200 hover:border-blue-400 peer-checked:border-blue-600 peer-checked:bg-blue-50/50 transition-all flex items-start gap-4">
                            <div class="p-2 rounded-lg bg-slate-100 text-slate-500 peer-checked:bg-blue-600 peer-checked:text-white transition-colors">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                            </div>
                            <div>
                                <span class="block font-semibold text-slate-900">Products Catalog</span>
                                <span class="text-xs text-slate-500 mt-1 block">Cols: Product_Name, Category, Price</span>
                            </div>
                        </div>
                    </label>

                    <label class="relative group cursor-pointer">
                        <input type="radio" name="type" value="transactions" x-model="type" class="peer sr-only">
                        <div class="p-4 rounded-xl border-2 border-slate-200 hover:border-blue-400 peer-checked:border-blue-600 peer-checked:bg-blue-50/50 transition-all flex items-start gap-4">
                            <div class="p-2 rounded-lg bg-slate-100 text-slate-500 peer-checked:bg-blue-600 peer-checked:text-white transition-colors">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                            </div>
                            <div>
                                <span class="block font-semibold text-slate-900">Transactions</span>
                                <span class="text-xs text-slate-500 mt-1 block">Cols: no_faktur, nama_produk, qt</span>
                            </div>
                        </div>
                    </label>
                </div>

                <!-- Upload Component -->
                <x-upload-form name="file" />

                <!-- Submit Button -->
                <button type="submit" class="w-full bg-slate-900 text-white font-medium py-3.5 px-4 rounded-xl hover:bg-slate-800 focus:ring-4 focus:ring-slate-200 transition-all disabled:opacity-75 disabled:cursor-not-allowed flex items-center justify-center" :disabled="loading">
                    <span x-show="!loading">Start Import Process</span>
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
        
        <div class="bg-blue-50/50 px-8 py-6 border-t border-blue-100">
            <h4 class="text-sm font-semibold text-blue-900 mb-3 flex items-center">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                Technical Requirements
            </h4>
            <ul class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs text-blue-700">
                <li class="flex items-center"><span class="w-1.5 h-1.5 bg-blue-400 rounded-full mr-2"></span>Large files (10k+ rows) handled via automatic chunking</li>
                <li class="flex items-center"><span class="w-1.5 h-1.5 bg-blue-400 rounded-full mr-2"></span>Duplicate invoices merged automatically</li>
                <li class="flex items-center"><span class="w-1.5 h-1.5 bg-blue-400 rounded-full mr-2"></span>Supported formats: .xlsx, .csv</li>
                <li class="flex items-center"><span class="w-1.5 h-1.5 bg-blue-400 rounded-full mr-2"></span>Max execution time: 300s</li>
            </ul>
        </div>
    </div>
</div>
@endsection
