{{-- HeroUI Pro drop-zone look. It is still the page's own <input type="file"> (name, id, accept and any x-on:change pass through),
     so uploads work exactly as before. After picking, the zone turns into a file row (thumbnail, name, size, remove). --}}
@props(['name', 'id' => null, 'accept' => null, 'title' => 'فایل را اینجا رها کنید یا انتخاب کنید', 'hint' => null])
<div x-data="{ file: null, url: null, over: false,
              pick(e) { const f = e.target.files[0] || null; this.file = f; this.url = f && f.type.startsWith('image/') ? URL.createObjectURL(f) : null; },
              size(b) { return b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.ceil(b / 1024) + ' KB'; },
              clear() { this.$refs.input.value = ''; this.file = null; this.url = null; } }">
    <label x-show="!file" @dragover.prevent="over = true" @dragleave="over = false" @drop="over = false"
           class="relative flex cursor-pointer flex-col items-center justify-center gap-2 rounded-3xl border-2 border-dashed px-4 py-7 text-center transition-colors"
           :class="over ? 'border-(--portal-primary) bg-(--portal-tint)' : 'border-gray-200 bg-gray-50 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:hover:bg-gray-700'">
        <input x-ref="input" type="file" name="{{ $name }}" @if($id) id="{{ $id }}" @endif @if($accept) accept="{{ $accept }}" @endif
               @change="pick($event)" {{ $attributes->merge(['class' => 'absolute inset-0 size-full cursor-pointer opacity-0']) }}>
        <span class="grid size-11 place-items-center rounded-full bg-white text-gray-700 shadow-(--portal-shadow) dark:bg-gray-700 dark:text-gray-200">
            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
        </span>
        <span class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $title }}</span>
        @if($hint)<span class="text-xs text-gray-500 dark:text-gray-400">{{ $hint }}</span>@endif
        <span class="mt-1 inline-flex h-9 items-center rounded-full bg-white px-4 text-xs font-medium text-gray-800 shadow-(--portal-shadow) dark:bg-gray-700 dark:text-gray-100">انتخاب فایل</span>
    </label>
    <div x-show="file" x-cloak class="flex items-center gap-3 rounded-3xl bg-gray-50 p-2.5 pe-3 dark:bg-gray-800">
        <template x-if="url"><img :src="url" alt="" class="size-12 shrink-0 rounded-2xl object-cover"></template>
        <template x-if="!url"><span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-white text-gray-500 shadow-(--portal-shadow) dark:bg-gray-700 dark:text-gray-400"><svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg></span></template>
        <span class="min-w-0 flex-1">
            <span class="block truncate text-sm font-medium text-gray-900 dark:text-gray-100" dir="ltr" x-text="file && file.name"></span>
            <span class="text-xs text-gray-500 dark:text-gray-400" dir="ltr" x-text="file && size(file.size)"></span>
        </span>
        <button type="button" @click="clear()" aria-label="حذف فایل" class="grid size-8 shrink-0 place-items-center rounded-full bg-white text-gray-500 shadow-(--portal-shadow) hover:text-rose-600 dark:bg-gray-700 dark:text-gray-400 focus-visible:ring-2 focus-visible:ring-(--portal-primary)">
            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
</div>
