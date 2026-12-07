@extends('layouts.user')

@section('title', 'احراز هویت چندمرحله‌ای')

@section('content')
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        <div
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-black text-gray-900 dark:text-white">احراز هویت چندمرحله‌ای سامانه</h1>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">با تکمیل هر مرحله، قابلیت‌ها و دسترسی‌های
                    تعریف‌شده برای آن مرحله به‌صورت خودکار فعال می‌شوند.</p>
            </div>
            <span
                class="px-4 py-2 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 text-xs font-black">
            وضعیت فعلی: {{ $currentTierLabel }}
        </span>
        </div>

        @if(session('success'))
            <div
                class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">{{ session('success') }}</div>
        @endif
        @if(session('warning'))
            <div
                class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">{{ session('warning') }}</div>
        @endif
        @if($errors->any())
            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Capability Matrix --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-5">
            <h2 class="text-sm font-black text-gray-900 dark:text-white mb-3">وضعیت دسترسی قابلیت‌ها</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($capabilities as $cap)
                    <div
                        class="p-3 rounded-xl border {{ $cap['allowed'] ? 'border-emerald-200 bg-emerald-50/50 dark:bg-emerald-950/20' : 'border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/30' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-gray-900 dark:text-white">{{ $cap['label'] }}</span>
                            <span
                                class="text-[11px] font-bold {{ $cap['allowed'] ? 'text-emerald-600' : 'text-amber-600' }}">
                            {{ $cap['allowed'] ? 'فعال' : 'نیازمند ' . $cap['required_tier_label'] }}
                        </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Dynamic Stage Cards --}}
        @php $prevTierLevel = 0; @endphp
        @foreach($tiers as $tier)
            @php
                $lvl = (int) $tier->level;
                $latestForTier = $submissions->firstWhere('tier', $lvl);
                $isApproved = $currentLevel >= $lvl;
                $isPending = $latestForTier && $latestForTier->isPending();
                $isLocked = $prevTierLevel > 0 && $currentLevel < $prevTierLevel;
                $fields = $fieldsByTier->get($lvl, collect());
                $prevTierLevel = $lvl;
            @endphp

            <div
                class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-6 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="px-2.5 py-0.5 rounded-lg border text-[11px] font-black {{ $tier->badgeClasses() }}">مرحله {{ $lvl }}</span>
                            <h3 class="text-base font-black text-gray-900 dark:text-white">{{ $tier->name }}</h3>
                        </div>
                        @if($tier->description)
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $tier->description }}</p>
                        @endif
                        @if(!empty($tier->unlocked_capabilities))
                            <div class="flex flex-wrap gap-1.5 pt-1">
                                @foreach($tier->unlocked_capabilities as $capKey)
                                    <span
                                        class="px-2 py-0.5 rounded-md bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 text-[11px] font-bold">
                                    ✓ {{ $capabilityLabels[$capKey] ?? $capKey }}
                                </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    @if($isApproved)
                        <span
                            class="px-3 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold">تایید شده</span>
                    @elseif($isPending)
                        <span
                            class="px-3 py-1 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold">در انتظار بررسی مدیر</span>
                    @elseif($isLocked)
                        <span
                            class="px-3 py-1 rounded-lg bg-gray-100 text-gray-500 border border-gray-200 text-xs font-bold">نیازمند تکمیل مرحله قبل</span>
                    @endif
                </div>

                @if($latestForTier && $latestForTier->rejection_reason && !$isApproved && !$isPending)
                    <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold">
                        دلیل رد/ابطال قبلی: {{ $latestForTier->rejection_reason }}
                    </div>
                @endif

                @if(!$isApproved && !$isPending && !$isLocked)
                    <form method="POST" action="{{ route('tenant.kyc.submit', $lvl) }}" enctype="multipart/form-data"
                          class="space-y-4 pt-3 border-t border-gray-100 dark:border-gray-700">
                        @csrf
                        @forelse($fields as $field)
                            @php $type = strtolower((string) ($field->field_type ?? 'text')); @endphp
                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                                    {{ $field->label }}
                                    @if($field->is_required)
                                        <span class="text-rose-500">*</span>
                                    @endif
                                </label>
                                @if($type === 'video')
                                    <input type="file" name="kycFiles[{{ $field->field_name }}]"
                                           accept="video/mp4,video/webm,video/quicktime" capture="user"
                                           class="w-full text-xs border border-gray-300 dark:border-gray-600 rounded-xl p-2 bg-gray-50 dark:bg-gray-900">
                                    <p class="text-[11px] text-gray-500 mt-1">ضبط یا آپلود ویدیو احراز هویت (MP4 / WEBM
                                        / MOV — حداکثر ۲۵ مگابایت)</p>
                                @elseif(in_array($type, ['file', 'image'], true))
                                    <input type="file" name="kycFiles[{{ $field->field_name }}]"
                                           accept="{{ $type === 'image' ? '.jpg,.jpeg,.png,.webp' : '.jpg,.jpeg,.png,.webp,.pdf' }}"
                                           class="w-full text-xs border border-gray-300 dark:border-gray-600 rounded-xl p-2 bg-gray-50 dark:bg-gray-900">
                                    <p class="text-[11px] text-gray-500 mt-1">{{ $type === 'image' ? 'فقط تصاویر JPG / PNG / WEBP — حداکثر ۴ مگابایت' : 'تصویر یا PDF — حداکثر ۴ مگابایت' }}</p>
                                @elseif($type === 'textarea')
                                    <textarea name="kycForm[{{ $field->field_name }}]" rows="2"
                                              class="w-full text-xs border border-gray-300 dark:border-gray-600 rounded-xl p-2.5 bg-gray-50 dark:bg-gray-900">{{ old("kycForm.{$field->field_name}") }}</textarea>
                                @else
                                    <input
                                        type="{{ in_array($type, ['number', 'email', 'tel', 'date'], true) ? $type : 'text' }}"
                                        name="kycForm[{{ $field->field_name }}]"
                                        value="{{ old("kycForm.{$field->field_name}") }}"
                                        class="w-full text-xs border border-gray-300 dark:border-gray-600 rounded-xl p-2.5 bg-gray-50 dark:bg-gray-900">
                                @endif
                            </div>
                        @empty
                            <p class="text-xs text-gray-500">فیلد اختصاصی برای این مرحله تعریف نشده است؛ می‌توانید
                                درخواست این مرحله را مستقیماً ارسال کنید.</p>
                        @endforelse

                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer">
                            {{ $tier->requires_manual_review ? "ارسال مدارک {$tier->name} جهت بررسی" : "ثبت و تایید {$tier->name}" }}
                        </button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
@endsection
