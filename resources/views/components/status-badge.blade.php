{{-- Badge status tugas. Pakai: <x-status-badge :task="$task" /> --}}
@props(['task'])

@php($style = $task->status_style)

<span {{ $attributes->merge(['class' => "badge rounded-pill border bg-{$style['color']}-subtle text-{$style['color']}-emphasis border-{$style['color']}-subtle"]) }}>
    <i class="bi {{ $style['icon'] }}"></i> {{ $task->status_label }}
</span>
