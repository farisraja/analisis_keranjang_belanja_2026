@php
    $options = $setting->options ? json_decode($setting->options, true) : [];
@endphp

<div class="group">
    <label for="{{ $setting->key }}" class="block text-sm font-medium text-slate-700 mb-1 group-hover:text-blue-600 transition-colors">
        {{ $setting->label }}
    </label>
    
    @if($setting->type === 'select')
        <div class="relative">
            <select name="{{ $setting->key }}" id="{{ $setting->key }}" class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm shadow-sm">
                @foreach($options as $value => $label)
                    <option value="{{ $value }}" {{ $setting->value == $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <div class="absolute inset-y-0 right-0 flex items-center px-2 pointer-events-none">
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
            </div>
        </div>

    @elseif($setting->type === 'boolean')
        <label class="relative inline-flex items-center cursor-pointer mt-1">
            <input type="checkbox" name="{{ $setting->key }}" value="1" class="sr-only peer" {{ $setting->value ? 'checked' : '' }}>
            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
            <span class="ml-3 text-sm font-medium text-slate-500">{{ $setting->value ? 'Enabled' : 'Disabled' }}</span>
        </label>

    @else
        <input type="{{ $setting->type === 'number' ? 'number' : 'text' }}" 
               name="{{ $setting->key }}" 
               id="{{ $setting->key }}" 
               value="{{ $setting->value }}"
               step="{{ $setting->key === 'default_min_support' ? '0.001' : ($setting->key === 'default_min_confidence' ? '0.01' : '1') }}"
               class="w-full rounded-lg border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm shadow-sm"
        >
    @endif
</div>
