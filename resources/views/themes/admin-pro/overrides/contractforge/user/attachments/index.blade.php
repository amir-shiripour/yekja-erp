@extends('layouts.user')

@section('title', 'پیوست‌های قرارداد')

@php
    use Modules\ContractForge\App\Models\ContractAttachment;

    $toFa = static function ($value): string {
        return str_replace(['0','1','2','3','4','5','6','7','8','9'], ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], (string) $value);
    };

    $typeFilterOptions = [
        ['value' => '', 'label' => 'همه انواع پیوست'],
        ['value' => ContractAttachment::TYPE_COMPOSITE, 'label' => 'گروه ترکیبی (چندآیتمی)'],
        ['value' => ContractAttachment::TYPE_IMAGE, 'label' => 'تصویر (مهر / لوگو / امضا)'],
        ['value' => ContractAttachment::TYPE_TEXT, 'label' => 'متن / بند پیوست'],
        ['value' => ContractAttachment::TYPE_FILE, 'label' => 'فایل ضمیمه (PDF / Word / ...)'],
    ];

    $statusFilterOptions = [
        ['value' => '', 'label' => 'همه وضعیت‌ها'],
        ['value' => 'active', 'label' => 'فعال'],
        ['value' => 'inactive', 'label' => 'غیرفعال'],
    ];

    $activeFiltersCount = count(array_filter(request()->only(['search', 'type', 'status']), fn ($v) => $v !== null && $v !== ''));

    $quickAccessItems = [
        [
            'label' => 'قراردادهای صادر شده',
            'description' => 'مشاهده، چاپ و پیگیری قراردادها',
            'href' => route('user.contracts.index'),
            'variant' => 'indigo',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
        ],
        [
            'label' => 'قالب‌های قرارداد',
            'description' => 'طراحی و ویرایش قالب‌ها',
            'href' => route('user.contracts.templates.index'),
            'variant' => 'emerald',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/></svg>',
        ],
        [
            'label' => 'پیوست‌های قرارداد',
            'description' => 'مهر، لوگو، فایل و متن پیوست',
            'href' => route('user.contracts.attachments.index'),
            'variant' => 'purple',
            'active' => true,
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>',
        ],
        [
            'label' => 'قوانین تولید خودکار',
            'description' => 'شرط‌های صدور اتوماتیک',
            'href' => route('user.contracts.rules.index'),
            'variant' => 'sky',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>',
        ],
        [
            'label' => 'تنظیمات شماره‌گذاری',
            'description' => 'الگو و شمارشگر قراردادها',
            'href' => route('user.contracts.settings.edit'),
            'variant' => 'amber',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
        ],
    ];
@endphp

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8">
        {{-- Header --}}
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all">
            <div class="flex items-center justify-between gap-2.5 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 border border-purple-100 dark:border-purple-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            پیوست‌های قرارداد
                        </h1>
                        <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400 mt-1">
                            مدیریت مهر، لوگو، متن‌های آماده و فایل‌های ضمیمه قابل فراخوانی در قالب‌های قرارداد
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <x-ui.filter-trigger target="attachments-filter" :active-count="$activeFiltersCount" />
                    <x-ui.quick-access label="دسترسی سریع" :items="$quickAccessItems" />
                    <a href="{{ route('user.contracts.attachments.create') }}"
                       class="inline-flex items-center justify-center gap-1.5 sm:gap-2 px-3 sm:px-4 py-2 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span class="hidden sm:inline">ایجاد پیوست جدید</span>
                        <span class="sm:hidden">پیوست جدید</span>
                    </a>
                </div>
            </div>
        </header>

        {{-- Alerts --}}
        @if(session('success'))
            <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز" :dismissible="true">{{ session('success') }}</x-ui.alert>
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" title="بروز خطا" :dismissible="true">{{ session('error') }}</x-ui.alert>
        @endif

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <x-ui.kpi-card label="کل پیوست‌ها" :value="$toFa($totalCount)" variant="indigo">
                <x-slot:icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="مهر و لوگو (تصویر)" :value="$toFa($imageCount)" variant="purple">
                <x-slot:icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="فایل‌های ضمیمه" :value="$toFa($fileCount)" variant="amber">
                <x-slot:icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="پیوست‌های ترکیبی" :value="$toFa($compositeCount ?? 0)" variant="emerald">
                <x-slot:icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('user.contracts.attachments.index') }}">
            <x-ui.filter-bar id="attachments-filter" title="فیلتر و جستجوی پیوست‌ها" grid-class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-center">
                <div class="relative lg:col-span-4">
                    <div class="absolute inset-y-0 start-0 ps-3.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="جستجو در نام، کد یا نام فایل..."
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900/50 ps-10 pe-3.5 py-2.5 text-xs text-gray-900 dark:text-white placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all outline-hidden"
                    >
                </div>

                <div class="lg:col-span-3">
                    <x-ui.searchable-select name="type" :options="$typeFilterOptions" :value="request('type', '')" placeholder="همه انواع پیوست" />
                </div>

                <div class="lg:col-span-2">
                    <x-ui.searchable-select name="status" :options="$statusFilterOptions" :value="request('status', '')" placeholder="همه وضعیت‌ها" />
                </div>

                <div class="sm:col-span-2 lg:col-span-3 flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 h-10 inline-flex items-center justify-center gap-1.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                        </svg>
                        <span>اعمال فیلتر</span>
                    </button>
                    @if($activeFiltersCount > 0)
                        <a href="{{ route('user.contracts.attachments.index') }}"
                           class="h-10 inline-flex items-center justify-center px-3.5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold transition-colors whitespace-nowrap">
                            پاک کردن
                        </a>
                    @endif
                </div>
            </x-ui.filter-bar>
        </form>

        {{-- Attachments List --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
            @if($attachments->isEmpty())
                <div class="p-6 sm:p-10">
                    <x-ui.empty-state
                        title="هیچ پیوستی ثبت نشده است"
                        description="مهر، لوگو، متن پیوست یا فایل‌های ضمیمه (PDF/Word) خود را بسازید و در قالب‌های قرارداد فراخوانی کنید."
                        action-label="ایجاد پیوست جدید"
                        :action-url="route('user.contracts.attachments.create')"
                    />
                </div>
            @else
                {{-- Desktop Table --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-right border-collapse">
                        <thead>
                            <tr class="bg-gray-50/80 dark:bg-gray-900/40 border-b border-gray-100 dark:border-gray-700/60 text-gray-500 dark:text-gray-400 text-xs font-bold">
                                <th class="px-5 py-3.5">پیوست</th>
                                <th class="px-5 py-3.5">نوع</th>
                                <th class="px-5 py-3.5">توکن فراخوانی</th>
                                <th class="px-5 py-3.5">جزئیات</th>
                                <th class="px-5 py-3.5">وضعیت</th>
                                <th class="px-5 py-3.5 text-center">عملیات</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-sm">
                            @foreach($attachments as $attachment)
                                @php
                                    $typeConfig = match($attachment->type) {
                                        ContractAttachment::TYPE_COMPOSITE => ['label' => 'گروه ترکیبی (' . $toFa(count($attachment->normalizedItems())) . ' آیتم)', 'variant' => 'indigo'],
                                        ContractAttachment::TYPE_IMAGE => ['label' => 'تصویر (مهر/لوگو)', 'variant' => 'purple'],
                                        ContractAttachment::TYPE_FILE => ['label' => 'فایل ضمیمه', 'variant' => 'amber'],
                                        default => ['label' => 'متن پیوست', 'variant' => 'emerald'],
                                    };
                                @endphp
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-900/30 transition-colors">
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-3">
                                            @if($attachment->type === ContractAttachment::TYPE_IMAGE && $attachment->file_url)
                                                <img src="{{ $attachment->file_url }}" alt="{{ $attachment->name }}"
                                                     class="w-10 h-10 rounded-xl object-contain bg-gray-50 dark:bg-gray-900 border border-gray-200/80 dark:border-gray-700 p-1 shrink-0">
                                            @else
                                                <span class="w-10 h-10 rounded-xl bg-gray-100 dark:bg-gray-900 border border-gray-200/70 dark:border-gray-700 flex items-center justify-center text-gray-500 shrink-0">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                                                    </svg>
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <div class="font-bold text-gray-900 dark:text-gray-100 truncate">{{ $attachment->name }}</div>
                                                @if($attachment->file_name)
                                                    <div class="text-[11px] text-gray-400 truncate" dir="ltr">{{ $attachment->file_name }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <x-ui.badge :variant="$typeConfig['variant']" size="sm">{{ $typeConfig['label'] }}</x-ui.badge>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="inline-flex items-center gap-1.5">
                                            <code class="px-2 py-1 rounded-lg bg-gray-100 dark:bg-gray-900 text-indigo-600 dark:text-indigo-400 text-xs font-mono" dir="ltr">{{ $attachment->token }}</code>
                                            <x-ui.copy-button :text="$attachment->token" size="sm" />
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-xs text-gray-500 dark:text-gray-400">
                                        @if($attachment->type === ContractAttachment::TYPE_IMAGE)
                                            عرض: {{ $toFa($attachment->image_width ?: 140) }}px · {{ $attachment->formatted_size }}
                                        @elseif($attachment->type === ContractAttachment::TYPE_FILE)
                                            {{ $attachment->formatted_size }}
                                        @else
                                            {{ \Illuminate\Support\Str::limit(strip_tags((string) $attachment->content), 45) }}
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        @if($attachment->is_active)
                                            <x-ui.badge variant="emerald" :dot="true">فعال</x-ui.badge>
                                        @else
                                            <x-ui.badge variant="slate" :dot="true">غیرفعال</x-ui.badge>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center justify-center gap-1.5">
                                            @if($attachment->file_path)
                                                <x-ui.action-button :href="route('user.contracts.attachments.download', $attachment->id)" target="_blank" variant="sky" size="sm" title="دانلود فایل">
                                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                                    </svg>
                                                </x-ui.action-button>
                                            @endif
                                            <x-ui.action-button :href="route('user.contracts.attachments.edit', $attachment->id)" variant="indigo" size="sm" title="ویرایش">
                                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </x-ui.action-button>
                                            <form action="{{ route('user.contracts.attachments.destroy', $attachment->id) }}" method="POST" class="inline-flex">
                                                @csrf
                                                @method('DELETE')
                                                <x-ui.delete-button size="sm" />
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards --}}
                <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach($attachments as $attachment)
                        @php
                            $typeConfig = match($attachment->type) {
                                ContractAttachment::TYPE_IMAGE => ['label' => 'تصویر (مهر/لوگو)', 'variant' => 'purple'],
                                ContractAttachment::TYPE_FILE => ['label' => 'فایل ضمیمه', 'variant' => 'amber'],
                                default => ['label' => 'متن پیوست', 'variant' => 'emerald'],
                            };
                        @endphp
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    @if($attachment->type === ContractAttachment::TYPE_IMAGE && $attachment->file_url)
                                        <img src="{{ $attachment->file_url }}" alt="{{ $attachment->name }}"
                                             class="w-10 h-10 rounded-xl object-contain bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 p-1 shrink-0">
                                    @endif
                                    <div class="min-w-0">
                                        <h3 class="text-sm font-black text-gray-900 dark:text-white truncate">{{ $attachment->name }}</h3>
                                        <code class="text-[11px] text-indigo-600 dark:text-indigo-400 font-mono" dir="ltr">{{ $attachment->token }}</code>
                                    </div>
                                </div>
                                <x-ui.badge :variant="$typeConfig['variant']" size="sm">{{ $typeConfig['label'] }}</x-ui.badge>
                            </div>

                            <div class="flex items-center justify-between gap-2 pt-2 border-t border-gray-100 dark:border-gray-700/50">
                                @if($attachment->is_active)
                                    <x-ui.badge variant="emerald" :dot="true">فعال</x-ui.badge>
                                @else
                                    <x-ui.badge variant="slate" :dot="true">غیرفعال</x-ui.badge>
                                @endif
                                <div class="flex items-center gap-1.5">
                                    <x-ui.copy-button :text="$attachment->token" size="sm" />
                                    <x-ui.action-button :href="route('user.contracts.attachments.edit', $attachment->id)" variant="indigo" size="sm" title="ویرایش">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </x-ui.action-button>
                                    <form action="{{ route('user.contracts.attachments.destroy', $attachment->id) }}" method="POST" class="inline-flex">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.delete-button size="sm" />
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <x-ui.pagination :paginator="$attachments" item-label="پیوست ثبت‌شده" />
            @endif
        </div>
    </div>
@endsection
