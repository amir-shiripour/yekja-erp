{{-- a page or link to open, or a plain checklist item --}}
@php
    $confirm = ['wire:click' => "completeCustomStep('{$c['slug']}')", 'data-prevent-double-click' => ''];
    $actions = [];
    if ($c['url']) {
        // with a confirm button beside it, that one is the main action
        $actions[] = ['label' => $c['external'] ? 'باز کردن لینک' : 'رفتن به صفحه', 'icon' => $c['external'] ? 'M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14' : 'M15 19l-7-7 7-7', 'solid' => !$c['manual'], 'href' => $c['open'] ? $c['url'] : null, 'external' => $c['external']];
    }
    if ($c['manual'] || !$c['url']) {
        $actions[] = ['label' => 'انجام دادم', 'icon' => 'M5 13l4 4L19 7', 'solid' => true, 'attributes' => $confirm];
    }
@endphp
<div class="flex flex-col gap-4 sm:gap-6">
    @include('resellerhub::livewire.dashboard.steps.header')
    @if($c['desc'])
        <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-300 leading-7 wrap-anywhere">{{ $c['desc'] }}</p>
    @endif
</div>
