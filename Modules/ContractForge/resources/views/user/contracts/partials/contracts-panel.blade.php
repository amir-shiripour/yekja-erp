@php
    $toFa = static function ($value): string {
        return str_replace(['0','1','2','3','4','5','6','7','8','9'], ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], (string) $value);
    };
    $statusMeta = static fn (string $status): array => match($status) {
        'signed' => ['label' => 'امضا شده', 'variant' => 'emerald'],
        'pending_signature' => ['label' => 'در انتظار امضا', 'variant' => 'amber'],
        'active' => ['label' => 'فعال (آماده امضا)', 'variant' => 'indigo'],
        'draft' => ['label' => 'پیش‌نویس', 'variant' => 'slate'],
        'cancelled' => ['label' => 'لغو شده', 'variant' => 'rose'],
        default => ['label' => $status, 'variant' => 'slate'],
    };
    // chips only for statuses present in the list
    $statusFilterOptions = $contracts->pluck('status')->unique()->mapWithKeys(fn ($st) => [$st => $statusMeta($st)])->all();
@endphp

<div class="space-y-6">
    @if($successMessage)
        <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز" :dismissible="true">
            {{ $successMessage }}
        </x-ui.alert>
    @endif

    @if($errorMessage && ! $showContractModal)
        <x-ui.alert variant="error" title="خطا" :dismissible="true">
            {{ $errorMessage }}
        </x-ui.alert>
    @endif

    {{-- Header Summary --}}
    <div class="max-md:hidden! flex flex-wrap items-center justify-between gap-3 p-4 sm:p-5 rounded-2xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
        <div class="contents md:flex flex-wrap items-center gap-2">
            <div class="w-full md:w-auto flex items-center gap-1.5">
                <h2 class="text-base font-black text-gray-900 dark:text-white">قراردادهای من</h2>
                <x-ui.info-tip title="قراردادهای من"
                               text="مشاهده، چاپ، دریافت PDF و تأیید الکترونیکی چندمرحله‌ای قراردادهای صادرشده برای حساب کاربری شما"/>
            </div>
            @if($pendingCount > 0)
                <x-ui.badge variant="amber" size="sm" :dot="true">
                    {{ $toFa($pendingCount) }} قرارداد در انتظار امضا
                </x-ui.badge>
            @endif
        </div>
        <x-ui.badge variant="gray" size="md" class="tabular-nums">
            مجموعا {{ $toFa($contracts->count()) }} قرارداد
        </x-ui.badge>
    </div>

    {{-- mobile: the box above is hidden; its tip + badges go next to the page's tab title --}}
    @teleport('#profile-tab-header-extra')
        <div x-show="activeTab === 'contracts' && !mobileHome" class="contents md:hidden">
            <x-ui.info-tip title="قراردادهای من"
                           text="مشاهده، چاپ، دریافت PDF و تأیید الکترونیکی چندمرحله‌ای قراردادهای صادرشده برای حساب کاربری شما"/>
            <div class="basis-full flex flex-wrap items-center gap-2">
                @if($pendingCount > 0)
                    <x-ui.badge variant="amber" size="sm" :dot="true">{{ $toFa($pendingCount) }} قرارداد در انتظار امضا</x-ui.badge>
                @endif
                <x-ui.badge variant="gray" size="sm" class="tabular-nums">مجموعا {{ $toFa($contracts->count()) }} قرارداد</x-ui.badge>
            </div>
        </div>
    @endteleport

    @if($contracts->isEmpty())
        <x-ui.empty-state
            title="هنوز قراردادی برای شما ثبت نشده است"
            description="پس از صدور قرارداد جدید توسط سیستم یا مدیریت، در این بخش قابل مشاهده و امضا خواهد بود."
        />
    @else
        <div class="space-y-4" x-data="{ statuses: [] }">
            @if(count($statusFilterOptions) > 1)
                <x-ui.filter-chips model="statuses" :options="$statusFilterOptions" aria-label="فیلتر وضعیت قرارداد"/>
            @endif

            <div class="grid grid-cols-1 gap-4">
            @foreach($contracts as $contract)
                @php
                    $isSignable = in_array($contract->status, ['active', 'pending_signature'], true);
                    $statusBadge = $statusMeta($contract->status);
                    $createdFa = $contract->created_at
                        ? $toFa(\Morilog\Jalali\Jalalian::fromDateTime($contract->created_at)->format('Y/m/d H:i'))
                        : '—';
                    $signedFa = $contract->signed_at
                        ? $toFa(\Morilog\Jalali\Jalalian::fromDateTime($contract->signed_at)->format('Y/m/d H:i'))
                        : null;
                @endphp

                {{-- whole card opens the contract (read, or read + sign) --}}
                <div wire:key="cf-card-{{ $contract->id }}"
                     x-show="!statuses.length || statuses.includes(@js((string) $contract->status))"
                     role="button" tabindex="0"
                     aria-label="{{ $isSignable ? 'مطالعه و امضا' : 'مشاهده متن' }} {{ $contract->contract_number }}"
                     x-on:click="$event.target.closest('[data-card-menu]') || $wire.openContract({{ $contract->id }})"
                     x-on:keydown.enter.self.prevent="$wire.openContract({{ $contract->id }})"
                     x-on:keydown.space.self.prevent="$wire.openContract({{ $contract->id }})"
                     class="relative p-4 sm:p-5 rounded-2xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700/60 shadow-2xs flex items-center justify-between gap-4 cursor-pointer transition-colors hover:border-indigo-200 dark:hover:border-indigo-800/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                    <div class="space-y-1.5 min-w-0 max-md:pe-10">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-black text-gray-900 dark:text-white tabular-nums">
                                {{ $toFa($contract->contract_number) }}
                            </span>
                            <x-ui.badge :variant="$statusBadge['variant']" size="sm" :dot="true">
                                {{ $statusBadge['label'] }}
                            </x-ui.badge>
                        </div>
                        <p class="text-xs font-semibold text-gray-700 dark:text-gray-200 truncate">
                            {{ $contract->title ?: ($contract->template->name ?? 'قرارداد') }}
                        </p>
                        <div class="flex flex-wrap items-center gap-3 text-[11px] text-gray-500 dark:text-gray-400 tabular-nums">
                            <span>صدور: {{ $createdFa }}</span>
                            @if($signedFa)
                                <span class="text-emerald-600 dark:text-emerald-400 font-semibold">امضا: {{ $signedFa }}</span>
                            @endif
                        </div>
                    </div>

                    {{-- print / PDF menu: top-left corner on mobile --}}
                    <div data-card-menu class="shrink-0 max-md:absolute max-md:top-3 max-md:left-3" x-on:keydown.stop>
                        <x-ui.dropdown placement="bottom-end" width="w-44" trigger-label="گزینه‌های قرارداد"
                                       trigger-class="flex size-9 items-center justify-center rounded-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 shadow-2xs transition-colors hover:text-indigo-600 hover:bg-gray-100 dark:hover:text-indigo-400 dark:hover:bg-gray-700 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                            <x-slot:trigger>
                                <svg class="size-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/>
                                </svg>
                            </x-slot:trigger>
                            <x-portal.dropdown-item :href="route('user.contracts.print', $contract->id)" target="_blank"
                                                    icon="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z">چاپ قرارداد</x-portal.dropdown-item>
                            <x-portal.dropdown-item :href="route('user.contracts.pdf', $contract->id)" target="_blank"
                                                    icon="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z">دانلود PDF</x-portal.dropdown-item>
                        </x-ui.dropdown>
                    </div>
                </div>
            @endforeach
            </div>
        </div>
    @endif

    {{-- Multi-Step Contract Preview & Signing Modal --}}
    @if($showContractModal && $viewingContract)
        @php
            $canSignModal = in_array($viewingContract->status, ['active', 'pending_signature'], true);
            $isLastStep = ($currentStepIndex + 1) >= count($activeSteps);
            $showDocument = ! $canSignModal || $currentStepIndex === 0;
            $stepperItems = collect($activeSteps)->map(fn ($s) => [
                'key' => $s['key'],
                'label' => $s['label'],
                'short' => $s['short_label'],
            ])->values()->all();
        @endphp
        <x-ui.modal show="true" close="$wire.closeContractModal()" max-width="max-w-4xl"
                    panel-class="p-0! space-y-0! flex flex-col overflow-hidden! text-start"
                    role="dialog" aria-modal="true" aria-labelledby="cf-contract-modal-title">
                {{-- Modal Header --}}
                <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-gray-100 dark:border-gray-700/70">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <h3 id="cf-contract-modal-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-white truncate">
                                قرارداد شماره {{ $toFa($viewingContract->contract_number) }}
                            </h3>
                            @if($modalSubtitle = ($viewingContract->title ?: ($viewingContract->template->name ?? '')))
                                <x-ui.info-tip :title="'قرارداد شماره ' . $toFa($viewingContract->contract_number)" :text="$modalSubtitle"/>
                            @endif
                        </div>
                    </div>
                    <x-ui.action-button type="button" wire:click="closeContractModal" variant="neutral" size="sm" title="بستن">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </x-ui.action-button>
                </div>

                {{-- Stepper Bar --}}
                @if($canSignModal && count($activeSteps) > 1)
                    <div
                        wire:key="cf-stepper-{{ $viewingContract->id }}-{{ $currentStepIndex }}"
                        class="px-5 py-2.5 bg-gray-50/80 dark:bg-gray-900/40 border-b border-gray-100 dark:border-gray-700/70"
                        x-data="{ step: {{ $currentStepIndex + 1 }} }"
                    >
                        <x-ui.stepper
                            :steps="$stepperItems"
                            model="step"
                            max-unlocked-expr="{{ $currentStepIndex + 1 }}"
                            on-step-click="if (n - 1 < {{ $currentStepIndex }}) $wire.goToStep(n - 1)"
                        />
                    </div>
                @endif

                {{-- Scrollable Contract Document (later signing steps show only their own panel) --}}
                @if($showDocument || $errorMessage || $stepInfoMessage)
                <div
                    class="p-4 sm:p-6 overflow-y-auto flex-1 bg-gray-50/60 dark:bg-gray-900/40 space-y-4"
                    @if($canSignModal && ($signingConfig['require_scroll'] ?? false) && ! $scrolledToBottom)
                        x-data
                        @scroll.debounce.150ms="if ($el.scrollTop + $el.clientHeight >= $el.scrollHeight - 24) { $wire.markScrolledToBottom(); }"
                    @endif
                >
                    @if($errorMessage)
                        <x-ui.alert variant="error" title="خطا" :dismissible="false">
                            {{ $errorMessage }}
                        </x-ui.alert>
                    @endif

                    @if($stepInfoMessage)
                        <x-ui.alert variant="success" title="وضعیت" :dismissible="false">
                            {{ $stepInfoMessage }}
                        </x-ui.alert>
                    @endif

                    @if($showDocument)
                    <div class="bg-white text-gray-900 rounded-xl border border-gray-200 p-4 sm:p-8 shadow-2xs overflow-x-auto">
                        {!! $viewingContract->rendered_body ?? '' !!}
                    </div>
                    @endif
                </div>
                @endif

                {{-- Active Signing Step Panel --}}
                <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-700/70 bg-white dark:bg-gray-800 space-y-4">
                    @if($canSignModal && $currentStep)
                        {{-- STEP 1: CHECKBOX --}}
                        @if($currentStep['key'] === 'checkbox')
                            <div class="space-y-3">
                                @if(($signingConfig['require_scroll'] ?? false) && ! $scrolledToBottom)
                                    <div class="text-xs font-semibold text-amber-600 dark:text-amber-400">
                                        برای فعال‌شدن تأیید، لطفاً متن قرارداد بالا را تا انتها اسکرول و مطالعه کنید.
                                    </div>
                                @endif

                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <x-ui.checkbox
                                        wire:model.live="agreeTerms"
                                        :label="$signingConfig['checkbox_text'] ?? 'کلیه مفاد و پیوست‌های این قرارداد را مطالعه کرده و می‌پذیرم.'"
                                        color="emerald"
                                    />

                                    <div class="self-end flex items-center gap-2 shrink-0">
                                        @if($currentStepIndex > 0)
                                            <x-ui.action-button type="button" wire:click="goToStep({{ $currentStepIndex - 1 }})" variant="neutral" size="md" label="مرحله قبل">
                                                <svg class="rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                                            </x-ui.action-button>
                                        @endif
                                        @if(! $currentStep['required'])
                                            <x-ui.action-button type="button" wire:click="skipOptionalStep" variant="neutral" size="md" label="رد کردن (اختیاری)">
                                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7"/></svg>
                                            </x-ui.action-button>
                                        @endif
                                        <button
                                            type="button"
                                            wire:click="completeCheckboxStep"
                                            wire:loading.attr="disabled"
                                            @if($currentStep['required']) x-bind:disabled="!$wire.agreeTerms" @endif
                                            class="h-9 inline-flex items-center justify-center gap-1.5 px-3.5 rounded-full bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold shadow-2xs  duration-150 transition-all cursor-pointer select-none whitespace-nowrap"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span>{{ $isLastStep ? 'تأیید و امضای نهایی' : 'مرحله بعد' }}</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                        {{-- STEP 2: HAND SIGNATURE CANVAS --}}
                        @elseif($currentStep['key'] === 'hand_signature')
                            <div
                                wire:key="cf-sig-pad-{{ $viewingContract->id }}-{{ $currentStepIndex }}"
                                x-data="{
                                    drawing: false,
                                    hasInk: false,
                                    ctx: null,
                                    init() {
                                        this.$nextTick(() => this.setupCanvas());
                                    },
                                    setupCanvas() {
                                        const c = this.$refs.sigCanvas;
                                        if (!c) return;
                                        const ratio = Math.max(window.devicePixelRatio || 1, 1);
                                        const rect = c.getBoundingClientRect();
                                        const w = Math.max(rect.width || 520, 280);
                                        const h = 150;
                                        c.width = w * ratio;
                                        c.height = h * ratio;
                                        const ctx = c.getContext('2d');
                                        ctx.scale(ratio, ratio);
                                        ctx.lineWidth = 2.4;
                                        ctx.lineCap = 'round';
                                        ctx.lineJoin = 'round';
                                        ctx.strokeStyle = '#1e1b4b';
                                        this.ctx = ctx;
                                    },
                                    getPos(e) {
                                        const rect = this.$refs.sigCanvas.getBoundingClientRect();
                                        return { x: e.clientX - rect.left, y: e.clientY - rect.top };
                                    },
                                    startDraw(e) {
                                        if (!this.ctx) this.setupCanvas();
                                        this.drawing = true;
                                        this.hasInk = true;
                                        const p = this.getPos(e);
                                        this.ctx.beginPath();
                                        this.ctx.moveTo(p.x, p.y);
                                    },
                                    moveDraw(e) {
                                        if (!this.drawing || !this.ctx) return;
                                        const p = this.getPos(e);
                                        this.ctx.lineTo(p.x, p.y);
                                        this.ctx.stroke();
                                    },
                                    endDraw() {
                                        this.drawing = false;
                                    },
                                    clearPad() {
                                        const c = this.$refs.sigCanvas;
                                        if (!c || !this.ctx) return;
                                        this.ctx.clearRect(0, 0, c.width, c.height);
                                        this.hasInk = false;
                                    },
                                    submitPad() {
                                        if (!this.hasInk) {
                                            $wire.submitHandSignature('');
                                            return;
                                        }
                                        const dataUrl = this.$refs.sigCanvas.toDataURL('image/png');
                                        $wire.submitHandSignature(dataUrl);
                                    }
                                }"
                                class="space-y-3"
                            >
                                <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-gray-700 dark:text-gray-200">
                                        لطفاً امضای خود را داخل کادر زیر رسم کنید (موس، قلم یا لمس):
                                    </span>
                                    <button type="button" x-show="hasInk" x-cloak @click="clearPad()" class="self-end md:self-center text-xs font-bold text-rose-600 hover:text-rose-700 cursor-pointer whitespace-nowrap shrink-0">
                                        پاک کردن بوم
                                    </button>
                                </div>

                                <div class="rounded-2xl border-2 border-dashed border-indigo-200 dark:border-indigo-800/60 bg-white overflow-hidden touch-none">
                                    <canvas
                                        x-ref="sigCanvas"
                                        style="width: 100%; height: 150px; display: block; touch-action: none;"
                                        class="cursor-crosshair"
                                        @pointerdown.prevent="startDraw($event)"
                                        @pointermove.prevent="moveDraw($event)"
                                        @pointerup="endDraw()"
                                        @pointerleave="endDraw()"
                                    ></canvas>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    @if($currentStepIndex > 0)
                                        <x-ui.action-button type="button" wire:click="goToStep({{ $currentStepIndex - 1 }})" variant="neutral" size="md" label="مرحله قبل">
                                            <svg class="rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                                        </x-ui.action-button>
                                    @endif
                                    {{-- one button: skip (optional step, nothing drawn) or submit the drawing --}}
                                    <button
                                        type="button"
                                        @click="hasInk ? submitPad() : $wire.{{ $currentStep['required'] ? 'submitHandSignature(\'\')' : 'skipOptionalStep()' }}"
                                        wire:loading.attr="disabled"
                                        @if($currentStep['required']) x-bind:disabled="!hasInk" @endif
                                        class="h-9 inline-flex items-center justify-center gap-1.5 px-3.5 rounded-full text-xs bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-black shadow-2xs duration-150 transition-all cursor-pointer select-none whitespace-nowrap"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        <span x-show="hasInk">{{ $isLastStep ? 'ثبت امضا و نهایی‌سازی قرارداد' : 'ثبت امضا و مرحله بعد' }}</span>
                                        <span x-show="!hasInk">{{ $currentStep['required'] ? ($isLastStep ? 'ثبت امضا و نهایی‌سازی قرارداد' : 'ثبت امضا و مرحله بعد') : ($isLastStep ? 'رد کردن این مرحله و ثبت نهایی' : 'رد کردن این مرحله') }}</span>
                                    </button>
                                </div>
                            </div>

                        {{-- STEP 3: SMS OTP --}}
                        @elseif($currentStep['key'] === 'otp')
                            <div
                                wire:key="cf-otp-step-{{ $viewingContract->id }}-{{ $currentStepIndex }}"
                                x-data="{
                                    cooldown: @js((int) $otpCooldown),
                                    timer: null,
                                    startTimer(sec) {
                                        this.cooldown = Number(sec || 0);
                                        if (this.timer) clearInterval(this.timer);
                                        if (this.cooldown <= 0) return;
                                        this.timer = setInterval(() => {
                                            if (this.cooldown > 0) this.cooldown--;
                                            else { clearInterval(this.timer); this.timer = null; }
                                        }, 1000);
                                    },
                                    init() {
                                        if (this.cooldown > 0) this.startTimer(this.cooldown);
                                    }
                                }"
                                @contract-otp-sent.window="startTimer($event.detail.cooldown)"
                                class="space-y-4"
                            >
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/70 dark:border-amber-800/50">
                                    <div class="text-xs text-gray-700 dark:text-gray-200">
                                        کد تأیید پیامکی به شماره موبایل ثبت‌شده در پروفایل شما
                                        @if($otpMaskedPhone)
                                            <strong dir="ltr" class="font-mono text-indigo-700 dark:text-indigo-300 mx-1">{{ $otpMaskedPhone }}</strong>
                                        @endif
                                        ارسال می‌شود.
                                    </div>
                                    <button
                                        type="button"
                                        wire:click="sendOtpStep"
                                        :disabled="cooldown > 0"
                                        class="h-10 inline-flex items-center justify-center gap-1.5 px-5 rounded-xl bg-amber-600 hover:bg-amber-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-black shadow-xs transition-all shrink-0 cursor-pointer"
                                    >
                                        <span x-show="cooldown <= 0">{{ $otpSent ? 'ارسال مجدد کد' : 'ارسال کد پیامکی' }}</span>
                                        <span x-cloak x-show="cooldown > 0" x-text="'ارسال مجدد (' + cooldown + ' ثانیه)'"></span>
                                    </button>
                                </div>

                                @if($otpSent)
                                    <div class="space-y-3">
                                        <x-ui.otp-input
                                            wire:model="otpCode"
                                            :length="(int) ($signingConfig['otp_length'] ?? 5)"
                                            label="کد تأیید پیامک‌شده را وارد کنید"
                                        />
                                    </div>
                                @endif

                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    @if($currentStepIndex > 0)
                                        <x-ui.action-button type="button" wire:click="goToStep({{ $currentStepIndex - 1 }})" variant="neutral" size="md" label="مرحله قبل">
                                            <svg class="rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                                        </x-ui.action-button>
                                    @endif
                                    @if(! $currentStep['required'])
                                        <x-ui.action-button type="button" wire:click="skipOptionalStep" variant="neutral" size="md" label="رد کردن (اختیاری)">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7"/></svg>
                                        </x-ui.action-button>
                                    @endif
                                    @if($otpSent)
                                        <button
                                            type="button"
                                            wire:click="verifyOtpStep"
                                            wire:loading.attr="disabled"
                                            class="h-10 inline-flex items-center justify-center gap-1.5 px-5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-black shadow-xs transition-all cursor-pointer"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span>{{ $isLastStep ? 'تأیید کد و امضای نهایی' : 'تأیید کد و مرحله بعد' }}</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endif
                    @else
                        <div class="text-xs font-bold text-emerald-600 dark:text-emerald-400">
                            این قرارداد قبلاً تأیید و امضا شده است.
                        </div>
                    @endif
                </div>
        </x-ui.modal>
    @endif
</div>
