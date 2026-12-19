
@props([
    'href',
    'active' => false,
    'disabled' => false,
])

@if ($disabled)
    <span
        aria-disabled="true"
        class="flex items-center gap-3 px-3 py-2.5 rounded-md text-sm font-medium text-slate-500 cursor-not-allowed opacity-60"
    >
        {{ $slot }}
    </span>
@else
    <a
        href="{{ $href }}"
        @if ($active) aria-current="page" @endif
        @class([
            'relative flex items-center gap-3 px-3 py-2.5 rounded-md text-sm transition-colors duration-200 ease-out',
            'font-semibold text-white bg-[#1E293B] border border-slate-700/70' => $active,
            'font-medium text-slate-400 hover:text-white hover:bg-slate-800/70' => !$active,
        ])
    >
        @if ($active)
            <span class="absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r bg-[#C6A15B]"></span>
        @endif

        {{ $slot }}
    </a>
@endif
