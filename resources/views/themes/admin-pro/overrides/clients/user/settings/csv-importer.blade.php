@php
    $title = 'ایمپورت مشتریان';
    $labelPlural = config('clients.labels.plural', 'مشتریان');
    $mappingOptions = collect($formFields ?? [])->map(fn ($label, $fieldId) => [
        'value' => (string) $fieldId,
        'label' => $label,
    ])->values()->all();
@endphp

<div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8"
     @if($importing && !$isFinished) wire:poll.750ms="processChunk" @endif>

    <header class="space-y-2.5 sm:space-y-3">
        <x-ui.breadcrumb :items="[
            ['label' => $labelPlural, 'href' => route('user.clients.index')],
            ['label' => 'ایمپورت از CSV'],
        ]"/>

        <div class="flex items-center justify-between gap-2.5 sm:gap-6">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <span
                    class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                    <svg class="w-5 h-5 sm:w-5.5 sm:h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                        ایمپورت {{ $labelPlural }} از CSV
                    </h1>
                    <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                        بارگذاری فایل CSV و تطبیق ستون‌ها با فیلدهای پرونده
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                @if($isParsed)
                    <button type="button" wire:click="resetState"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-400 border border-rose-200/70 dark:border-rose-800/50 transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>انصراف و شروع مجدد</span>
                    </button>
                @endif

                <a href="{{ route('user.clients.index') }}"
                   class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors shrink-0">
                    <svg class="w-4 h-4 rtl:rotate-180 text-gray-400" fill="none" viewBox="0 0 24 24"
                         stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>بازگشت</span>
                </a>
            </div>
        </div>
    </header>

    @if($isFinished)
        <div
            class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200/80 dark:border-gray-800 shadow-xs p-8 text-center space-y-5">
            <div
                class="w-20 h-20 mx-auto bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 rounded-full flex items-center justify-center text-emerald-600 dark:text-emerald-400">
                <svg class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <div>
                <h2 class="text-xl font-black text-gray-900 dark:text-white">عملیات ایمپورت کامل شد</h2>
                <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                    {{ $importCount }} {{ $labelPlural }} جدید ایجاد و {{ $updateCount }} مورد موجود به‌روزرسانی شد.
                </p>
            </div>

            @if(count($importErrors) > 0)
                <div class="max-w-2xl mx-auto text-right">
                    <x-ui.alert type="error" title="خطاها ({{ count($importErrors) }} مورد)">
                        <ul class="list-disc list-inside text-xs space-y-1 max-h-40 overflow-y-auto mt-1">
                            @foreach($importErrors as $error)
                                <li>ردیف {{ $error['row'] }}: {{ $error['error'] }}</li>
                            @endforeach
                        </ul>
                    </x-ui.alert>
                </div>
            @endif

            <div class="pt-2">
                <button type="button" wire:click="resetState"
                        class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-bold text-white bg-indigo-600 rounded-xl shadow-xs hover:bg-indigo-700 transition-all active:scale-95 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                    <span>ایمپورت فایل جدید</span>
                </button>
            </div>
        </div>

    @elseif($importing)
        <div
            class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200/80 dark:border-gray-800 shadow-xs p-8 text-center space-y-5">
            <div class="relative w-28 h-28 mx-auto">
                <svg class="w-full h-full" viewBox="0 0 36 36">
                    <path class="text-gray-200 dark:text-gray-800" stroke-width="3.5" stroke="currentColor" fill="none"
                          d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"/>
                    <path class="text-indigo-600" stroke-width="3.5" stroke-linecap="round" stroke="currentColor"
                          fill="none"
                          stroke-dasharray="{{ ($totalRows > 0 ? ($processedRows / $totalRows) * 100 : 0) }}, 100"
                          d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"/>
                </svg>
                <div
                    class="absolute inset-0 flex items-center justify-center text-xl font-black text-gray-900 dark:text-white">
                    {{ number_format($totalRows > 0 ? ($processedRows / $totalRows) * 100 : 0, 0) }}%
                </div>
            </div>
            <div>
                <h2 class="text-lg font-black text-gray-900 dark:text-white">در حال پردازش فایل...</h2>
                <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">لطفاً تا پایان عملیات صبر کنید. این
                    فرآیند ممکن است چند لحظه طول بکشد.</p>
                <div class="mt-3">
                    <x-ui.badge color="indigo" size="sm">{{ number_format($processedRows) }}
                        / {{ number_format($totalRows) }} ردیف پردازش شد
                    </x-ui.badge>
                </div>
            </div>
        </div>

    @elseif(!$isParsed)
        <section
            class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200/80 dark:border-gray-800 shadow-xs p-5 sm:p-6 space-y-5">
            <div class="flex items-center gap-2.5 pb-3.5 border-b border-gray-100 dark:border-gray-800">
                <span
                    class="flex items-center justify-center w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/50">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-gray-900 dark:text-white">انتخاب فایل CSV</h2>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">فایل حاوی اطلاعات را آپلود کنید تا پیش‌نمایش
                        و تطبیق ستون‌ها نمایش داده شود</p>
                </div>
            </div>

            <div wire:ignore
                 x-on:file-upload-cleared.window="$wire.clearUploadedFile()">
                <x-ui.file-upload
                    wire:model="file"
                    name="file"
                    accept=".csv,.txt"
                    hint="فایل CSV یا TXT را اینجا بکشید و رها کنید یا کلیک کنید"
                    maxSize="۱۰ مگابایت"
                />
            </div>

            @error('file')
            <x-ui.alert type="error">{{ $message }}</x-ui.alert>
            @enderror

            <div
                class="pt-4 border-t border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <span class="text-xs text-gray-500 dark:text-gray-400">
                    @if($filePath ?? null)
                        فایل با موفقیت بارگذاری شد. برای بررسی ستون‌ها روی دکمه تایید کلیک کنید.
                    @else
                        پس از انتخاب و بارگذاری فایل، دکمه تایید فعال می‌شود.
                    @endif
                </span>

                <button type="button"
                        wire:click="confirmUpload"
                        wire:loading.attr="disabled"
                        @if(!($filePath ?? null)) disabled @endif
                        class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs sm:text-sm font-black shadow-xs transition-all active:scale-95 cursor-pointer shrink-0 whitespace-nowrap">
                    <span wire:loading.remove wire:target="confirmUpload,file" class="inline-flex items-center gap-2">
                        <span>تایید و ادامه</span>
                    </span>
                    <span wire:loading wire:target="confirmUpload,file">
                        <span class="inline-flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4 text-white shrink-0" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                      d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span>در حال پردازش...</span>
                        </span>
                    </span>
                </button>
            </div>
        </section>

    @else
        <div class="space-y-6">
            <section
                class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200/80 dark:border-gray-800 shadow-xs overflow-hidden">
                <div
                    class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-900/50 flex justify-between items-center gap-3">
                    <h2 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <span>پیش‌نمایش داده‌ها (۵ ردیف اول)</span>
                    </h2>
                    <x-ui.badge color="indigo" size="sm">مجموع ردیف‌ها: {{ number_format($totalRows) }}</x-ui.badge>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-right">
                        <thead class="bg-gray-50/80 dark:bg-gray-800/50 border-b border-gray-100 dark:border-gray-800">
                        <tr>
                            @foreach($csvHeaders as $header)
                                <th class="px-4 py-3 text-xs font-bold text-gray-600 dark:text-gray-300 whitespace-nowrap">{{ $header }}</th>
                            @endforeach
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach($previewData as $row)
                            @if($row)
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40 transition-colors">
                                    @foreach($row as $cell)
                                        <td class="px-4 py-2.5 whitespace-nowrap text-xs text-gray-700 dark:text-gray-300">{{ Str::limit($cell, 35) }}</td>
                                    @endforeach
                                </tr>
                            @endif
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section
                class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200/80 dark:border-gray-800 shadow-xs p-5 sm:p-6 space-y-5">
                <div class="flex items-center gap-2.5 pb-3.5 border-b border-gray-100 dark:border-gray-800">
                    <span
                        class="flex items-center justify-center w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/50">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-gray-900 dark:text-white">تطبیق ستون‌ها</h2>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">مشخص کنید هر ستون از فایل CSV به کدام
                            فیلد در پرونده متصل شود</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($csvHeaders as $index => $header)
                        <div
                            class="bg-gray-50/70 dark:bg-gray-800/40 p-3.5 rounded-xl border border-gray-200/70 dark:border-gray-800 space-y-2">
                            <label
                                class="block text-xs font-bold text-gray-800 dark:text-gray-200">{{ $header }}</label>
                            <x-ui.select
                                wire:model="fieldMapping.{{ $index }}"
                                :value="$fieldMapping[$index] ?? ''"
                                :options="$mappingOptions"
                                placeholder="-- نادیده گرفتن --"
                                :searchable="true"
                                :clearable="true"
                            />
                        </div>
                    @endforeach
                </div>
            </section>

            <section
                class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200/80 dark:border-gray-800 shadow-xs p-5 sm:p-6 space-y-3">
                <div
                    class="p-4 rounded-xl bg-gray-50/70 dark:bg-gray-800/40 border border-gray-200/70 dark:border-gray-800 flex items-center justify-between gap-4">
                    <div>
                        <label for="hasHeaders"
                               class="block text-xs sm:text-sm font-bold text-gray-900 dark:text-white cursor-pointer">
                            فایل دارای ردیف هدر است
                        </label>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                            ردیف اول فایل به عنوان عنوان ستون‌ها در نظر گرفته شده و ایمپورت نمی‌شود.
                        </p>
                    </div>
                    <x-ui.toggle wire:model.live="hasHeaders" id="hasHeaders"/>
                </div>

                <div
                    class="p-4 rounded-xl bg-gray-50/70 dark:bg-gray-800/40 border border-gray-200/70 dark:border-gray-800 flex items-center justify-between gap-4">
                    <div>
                        <label for="updateExisting"
                               class="block text-xs sm:text-sm font-bold text-gray-900 dark:text-white cursor-pointer">
                            به‌روزرسانی پرونده‌های موجود
                        </label>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                            اگر رکوردی با موبایل، ایمیل، کد ملی یا شماره پرونده یکسان وجود داشته باشد، اطلاعات آن آپدیت
                            می‌شود.
                        </p>
                    </div>
                    <x-ui.toggle wire:model="updateExisting" id="updateExisting"/>
                </div>
            </section>

            <x-ui.submit-bar
                cancel-wire-click="resetState"
                cancel-label="انصراف و شروع مجدد"
                wire-click="startImport"
                wire-target="startImport"
                :submit-label="'شروع عملیات ایمپورت (' . number_format($totalRows) . ' ردیف)'"
                loading-label="در حال ایمپورت..."
            />
        </div>
    @endif
</div>
