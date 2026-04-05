@extends('layouts.app')

@section('title', 'Application Settings')

@section('content')
<div class="space-y-6" x-data="{ activeTab: 'analysis' }">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Settings</h1>
            <p class="text-slate-500 text-sm">Configure application behavior and performance</p>
        </div>
        
        <!-- Tabs Navigation (Pills) -->
        <div class="flex p-1 space-x-1 bg-slate-200/50 rounded-xl">
            <button @click="activeTab = 'analysis'" :class="activeTab === 'analysis' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600 hover:text-slate-800'" class="px-4 py-2 text-sm font-medium rounded-lg transition-all">
                Analysis Config
            </button>
            <button @click="activeTab = 'maintenance'" :class="activeTab === 'maintenance' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600 hover:text-slate-800'" class="px-4 py-2 text-sm font-medium rounded-lg transition-all">
                Maintenance
            </button>
        </div>
    </div>

    <!-- Main Form -->
    <form action="{{ route('settings.update') }}" method="POST">
        @csrf
        @method('PUT')
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Settings Content (Left) -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Analysis Configuration Tab -->
                <div x-show="activeTab === 'analysis'" class="bg-white p-6 rounded-xl shadow-sm border border-slate-200 space-y-6">
                    <div class="border-b border-slate-100 pb-4 mb-4">
                        <h3 class="text-lg font-semibold text-slate-800">Analysis Configuration</h3>
                        <p class="text-sm text-slate-500">Set default parameters for data mining algorithms.</p>
                    </div>
                    
                    @foreach($settings['analysis'] ?? [] as $setting)
                        @include('settings.partials.field', ['setting' => $setting])
                    @endforeach
                </div>

                <!-- Maintenance Tab -->
                <div x-show="activeTab === 'maintenance'" class="bg-white p-6 rounded-xl shadow-sm border border-slate-200 space-y-6" style="display: none;">
                     <div class="border-b border-slate-100 pb-4 mb-4">
                        <h3 class="text-lg font-semibold text-slate-800">Data Maintenance</h3>
                        <p class="text-sm text-slate-500">Cleanup policies and cache management.</p>
                    </div>

                    @foreach($settings['maintenance'] ?? [] as $setting)
                        @include('settings.partials.field', ['setting' => $setting])
                    @endforeach

                    <!-- Special Action for Cache -->
                    <div class="pt-6 border-t border-slate-100">
                        <label class="block text-sm font-medium text-slate-700 mb-2">Application Cache</label>
                        <div class="flex items-center justify-between bg-slate-50 p-4 rounded-lg border border-slate-200">
                            <div>
                                <p class="text-sm text-slate-800 font-medium">Clear Application Cache</p>
                                <p class="text-xs text-slate-500">Run artisan optimize:clear to refresh config and routes.</p>
                            </div>
                            <button type="submit" form="clear-cache-form" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 text-sm font-medium rounded-lg hover:bg-slate-50 transition-colors shadow-sm">
                                Clear Cache
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sticky Action Card (Right) -->
            <div class="lg:col-span-1">
                <div class="sticky top-6">
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
                        <h3 class="font-semibold text-slate-800 mb-4">Save Changes</h3>
                        <p class="text-sm text-slate-500 mb-6">
                            Make sure to double-check system configurations before saving, as they might affect application stability.
                        </p>
                        
                        <button type="submit" class="w-full py-3 px-4 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow-sm transition-colors flex items-center justify-center">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>
                            Save Settings
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
    
    <!-- Hidden Form for Clear Cache -->
    <form id="clear-cache-form" action="{{ route('settings.clear_cache') }}" method="POST" class="hidden">
        @csrf
    </form>
</div>
@endsection
