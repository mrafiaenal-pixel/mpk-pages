@props([
    'name' => '',
    'foto' => null,
    'size' => 'md',
    'shape' => 'full',
    'tone' => 'brand',
])

@php
    $ukuran = match ($size) {
        'xs' => 'w-7 h-7 text-[10px]',
        'sm' => 'w-9 h-9 text-xs',
        'lg' => 'w-14 h-14 text-xl',
        'xl' => 'w-[72px] h-[72px] text-xl',
        default => 'w-10 h-10 text-sm',
    };
    $bentuk = $shape === 'rounded' ? 'rounded-xl' : 'rounded-full';
    $warna = $tone === 'none' ? '' : 'bg-gradient-to-tr from-blue-600 to-indigo-600';
    $urlFoto = $foto ? \Illuminate\Support\Facades\Storage::disk('public')->url($foto) : null;
@endphp

<span {{ $attributes->merge(['class' => "inline-flex shrink-0 items-center justify-center overflow-hidden font-black text-white shadow-xs {$warna} {$ukuran} {$bentuk}"]) }}>
    @if ($urlFoto)
        <img src="{{ $urlFoto }}" alt="{{ $name }}" class="h-full w-full object-cover">
    @else
        {{ strtoupper(substr($name ?: 'A', 0, 1)) }}
    @endif
</span>
