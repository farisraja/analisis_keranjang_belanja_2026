@props(['title', 'value', 'subtext' => null, 'icon' => null, 'trend' => null, 'color' => 'blue'])

<div class="bg-white rounded-xl p-6 shadow-sm border border-slate-100 hover:shadow-md transition-shadow duration-300 relative overflow-hidden group">
    <!-- Background Decor -->
    <div class="absolute -right-6 -top-6 w-24 h-24 bg-{{ $color }}-50 rounded-full group-hover:scale-110 transition-transform duration-500"></div>

    <div class="relative z-10 flex justify-between items-start">
        <div>
            <h4 class="text-slate-500 text-xs font-semibold uppercase tracking-wider mb-2">{{ $title }}</h4>
            <div class="text-3xl font-bold text-slate-900 tracking-tight">{{ $value }}</div>
            
            @if($subtext)
            <div class="mt-2 flex items-center">
                @if($trend === 'up')
                    <span class="text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded text-xs font-bold mr-2 flex items-center">
                        <svg class="w-3 h-3 mr-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                        Optimized
                    </span>
                @elseif($trend === 'down')
                    <span class="text-rose-600 bg-rose-50 px-1.5 py-0.5 rounded text-xs font-bold mr-2 flex items-center">
                        <svg class="w-3 h-3 mr-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6"></path></svg>
                        Decrease
                    </span>
                @endif
                <span class="text-slate-400 text-xs">{{ $subtext }}</span>
            </div>
            @endif
        </div>

        @if($icon)
        <div class="p-3 bg-{{ $color }}-50 rounded-lg text-{{ $color }}-600 group-hover:bg-{{ $color }}-600 group-hover:text-white transition-colors duration-300">
            {!! $icon !!}
        </div>
        @endif
    </div>
</div>
