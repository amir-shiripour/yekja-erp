{{--
    Form field label (CLAUDE.md section 4): xs bold label, optional red asterisk, optional (i) info-tip BESIDE it.

    <x-ui.field-label for="name">نام سامانه</x-ui.field-label>
    <x-ui.field-label for="name" :required="true" tip="متن راهنما" tip-title="عنوان">نام سامانه</x-ui.field-label>
    <x-ui.field-label tip-expr="step.description" tip-title-expr="step.title">عنوان</x-ui.field-label>   (Alpine expressions)

    Extra attributes merge onto the label element. mb-2 is applied to the label, or to the flex row when a tip exists.
--}}
@props([
    'for' => null,
    'required' => false,
    'tip' => null,
    'tipTitle' => null,
    'tipExpr' => null,
    'tipTitleExpr' => null,
])

@php($hasTip = $tip !== null || $tipExpr !== null)

@if ($hasTip)
<div class="flex items-center gap-1.5 mb-2">
@endif
    <label @if($for) for="{{ $for }}" @endif {{ $attributes->merge(['class' => 'block text-xs font-bold text-gray-700 dark:text-gray-300'.($hasTip ? '' : ' mb-2')]) }}>
        {{ $slot }}@if($required) <span class="text-red-500 font-bold">*</span>@endif
    </label>
@if ($hasTip)
    <x-ui.info-tip :text="$tip" :title="$tipTitle" :text-expr="$tipExpr" :title-expr="$tipTitleExpr"/>
</div>
@endif
