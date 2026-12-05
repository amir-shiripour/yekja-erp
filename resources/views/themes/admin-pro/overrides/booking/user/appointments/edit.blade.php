@php use Modules\Booking\Entities\Appointment; @endphp
@extends('layouts.user')

@php
    /** @var Appointment $appointment */
    $scheduleTz = config('booking.timezones.schedule', 'Asia/Tehran');
    $displayTz = config('booking.timezones.display_default', $scheduleTz);
    $startSchedule = $appointment->start_at_utc?->copy()->timezone($scheduleTz);
    $endSchedule = $appointment->end_at_utc?->copy()->timezone($scheduleTz);
    $dateValue = old('date_local', $startSchedule ? \Morilog\Jalali\Jalalian::fromDateTime($startSchedule)->format('Y/m/d') : '');
    $startTimeValue = old('start_time_local', $startSchedule?->format('H:i'));
    $endTimeValue = old('end_time_local', $endSchedule?->format('H:i'));
    $entryTime = old('entry_time_local', $appointment->entry_at_utc?->copy()->timezone($displayTz)->format('H:i'));
    $exitTime = old('exit_time_local', $appointment->exit_at_utc?->copy()->timezone($displayTz)->format('H:i'));

    $statusOptions = [
        Appointment::STATUS_DRAFT => 'پیش‌نویس',
        Appointment::STATUS_PENDING => 'در انتظار تایید',
        Appointment::STATUS_PENDING_PAYMENT => 'در انتظار پرداخت',
        Appointment::STATUS_CONFIRMED => 'تایید شده',
        Appointment::STATUS_IN_PROGRESS => 'در حال انجام',
        Appointment::STATUS_CANCELED_BY_ADMIN => 'لغو شده (ادمین)',
        Appointment::STATUS_CANCELED_BY_CLIENT => 'لغو شده (مشتری)',
        Appointment::STATUS_NO_SHOW => 'عدم حضور',
        Appointment::STATUS_DONE => 'انجام شده',
        Appointment::STATUS_RESCHEDULED => 'جابجا شده',
    ];

    $client = $appointment->client;
    $clientDetails = [];
    if ($client) {
        if ($client->phone) $clientDetails[] = $client->phone;
        if ($client->national_code) $clientDetails[] = 'کد ملی: ' . $client->national_code;
        if ($client->case_number) $clientDetails[] = 'پرونده: ' . $client->case_number;
    }
    $clientDetailsStr = implode(' | ', $clientDetails);

    $serviceLabel = config('booking.labels.service', 'سرویس');
    $providerLabel = config('booking.labels.provider', 'ارائه‌دهنده');
    $clientLabel = config('clients.labels.singular', 'مشتری');

    $inputClass = 'w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3.5 text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all';
    $labelClass = 'block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5';
@endphp

@section('content')
    <style>
        .tooth-path {
            cursor: pointer;
            transition: fill .14s ease, stroke .14s ease, filter .14s ease;
            stroke-width: 1.5px;
            vector-effect: non-scaling-stroke;
        }

        .tooth-selected {
            fill: #3b82f6 !important;
            stroke: #2563eb !important;
            stroke-width: 2.5px !important;
            filter: drop-shadow(0 2px 6px rgba(37, 99, 235, 0.45));
        }

        .dark .tooth-selected {
            fill: #1d4ed8 !important;
            stroke: #3b82f6 !important;
        }

        .tooth-selected g text {
            color: #1d4ed8 !important;
        }

        .tooth-unselected {
            fill: #ffffff !important;
            stroke: #cbd5e1;
        }

        .dark .tooth-unselected {
            fill: #334155 !important;
            stroke: #475569;
        }

        .tooth-unselected:hover {
            fill: #f8fafc !important;
            stroke: #3b82f6;
        }

        .dark .tooth-unselected:hover {
            fill: #1e293b !important;
            stroke: #60a5fa;
        }
    </style>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-28 sm:pb-24"
         x-data="editAppointment()">
        <header
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs space-y-4">

            <div class="flex flex-row items-center justify-between gap-2.5 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate">
                            ویرایش نوبت <span class="tabular-nums">#{{ $appointment->id }}</span>
                        </h1>
                        <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400 mt-1 truncate">
                            ویرایش جزئیات نوبت، زمان‌بندی و فرم اطلاعات با اعتبارسنجی ظرفیت
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                    <a href="{{ route('user.booking.appointments.show', $appointment) }}"
                       title="مشاهده نوبت"
                       aria-label="مشاهده نوبت"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 border border-indigo-200/80 dark:border-indigo-800/60 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap shrink-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <span class="hidden sm:inline">مشاهده نوبت</span>
                    </a>

                    <a href="{{ route('user.booking.appointments.index') }}"
                       title="بازگشت به لیست"
                       aria-label="بازگشت به لیست"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap shrink-0">
                        <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" viewBox="0 0 24 24"
                             stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span class="hidden sm:inline">بازگشت</span>
                    </a>
                </div>
            </div>
        </header>

        @if(session('success'))
            <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز"
                        :dismissible="true">{{ session('success') }}</x-ui.alert>
        @endif

        @if ($errors->any())
            <x-ui.alert variant="danger" title="خطا در ویرایش نوبت" :dismissible="true">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        @includeIf('partials.jalali-date-picker')

        <form method="POST" action="{{ route('user.booking.appointments.update', $appointment) }}"
              class="space-y-5"
              data-flow="{{ $settings->operator_appointment_flow ?? 'PROVIDER_FIRST' }}"
              data-selected-provider="{{ old('provider_user_id', $appointment->provider_user_id) }}"
              data-selected-service="{{ old('service_id', $appointment->service_id) }}"
              @submit="handleSubmit">
            @csrf

            <input type="hidden" name="service_id" x-model="serviceId">
            <input type="hidden" name="provider_user_id" x-model="providerId">
            <input type="hidden" name="client_id" x-model="clientId">
            <input type="hidden" name="status" x-model="status">
            <input type="hidden" name="appointment_form_response_json" id="appointment_form_response_json"
                   value="{{ json_encode($appointment->appointment_form_response_json ?? new \stdClass) }}">

            <x-ui.accordion-card
                title="اطلاعات پایه نوبت"
                subtitle="{{ $clientLabel }}، {{ $serviceLabel }}، {{ $providerLabel }} و وضعیت"
                :open="true"
                color="indigo">
                <div class="space-y-4">
                    <div class="relative" @click.outside="closeResults()">
                        <label class="{{ $labelClass }}">{{ $clientLabel }}</label>

                        <div x-show="!clientId" class="relative">
                            <input type="text"
                                   class="{{ $inputClass }} pr-9"
                                   placeholder="جستجو نام، شماره تماس، کد ملی، شماره پرونده..."
                                   x-model="clientSearch"
                                   @input.debounce.300ms="fetchClients()"
                                   @focus="showResults = true"
                                   autocomplete="off">
                            <svg
                                class="w-4 h-4 text-gray-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none"
                                fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>

                        <div x-show="clientId" x-cloak
                             class="p-3 rounded-xl bg-gray-50/80 dark:bg-gray-900/40 border border-gray-200/80 dark:border-gray-700/60 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div
                                    class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center font-black text-xs shrink-0">
                                    <span x-text="selectedClientName ? selectedClientName.charAt(0) : ''"></span>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-sm font-black text-gray-900 dark:text-white truncate"
                                         x-text="selectedClientName"></div>
                                    <div class="text-[11px] text-gray-500 dark:text-gray-400 truncate tabular-nums"
                                         x-text="selectedClientDetail"></div>
                                </div>
                            </div>
                            <button type="button"
                                    @click="clearClient()"
                                    class="px-3 py-1.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold hover:bg-gray-100 dark:hover:bg-gray-700 transition cursor-pointer shrink-0">
                                تغییر
                            </button>
                        </div>

                        <div x-show="showResults && !clientId" x-cloak x-transition
                             class="absolute right-0 top-full z-40 mt-1 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-lg max-h-60 overflow-y-auto py-1">
                            <template x-if="loading">
                                <div class="py-3 text-center text-xs text-gray-500 dark:text-gray-400">در حال جستجو...
                                </div>
                            </template>
                            <template x-for="client in clients" :key="client.id">
                                <div @click="selectClient(client)"
                                     class="cursor-pointer select-none py-2.5 px-3.5 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 text-gray-900 dark:text-gray-100 transition-colors border-b border-gray-100 dark:border-gray-700/50 last:border-0">
                                    <div class="font-bold text-xs sm:text-sm" x-text="client.full_name"></div>
                                    <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 tabular-nums">
                                        <span x-show="client.phone" x-text="client.phone"></span>
                                        <span x-show="client.national_code"
                                              x-text="' | کد ملی: ' + client.national_code"></span>
                                        <span x-show="client.case_number"
                                              x-text="' | پرونده: ' + client.case_number"></span>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!loading && clients.length === 0">
                                <div class="py-3 text-center text-xs text-gray-500 dark:text-gray-400"
                                     x-text="clientSearch ? 'کلاینتی یافت نشد' : 'برای جستجو تایپ کنید...'"></div>
                            </template>
                        </div>
                        @error('client_id')
                        <div class="text-xs text-rose-600 mt-1">{{ $message }}</div>@enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="{{ $labelClass }}">{{ $serviceLabel }}</label>
                            <x-ui.select
                                :searchable="true"
                                :clearable="false"
                                placeholder="انتخاب {{ $serviceLabel }}..."
                                dynamic-options="services.map(s => ({ value: String(s.id), label: s.name }))"
                                dynamic-value="String(serviceId)"
                                @change="onServiceChanged($event.detail)"
                            />
                            @error('service_id')
                            <div class="text-xs text-rose-600 mt-1">{{ $message }}</div>@enderror
                        </div>

                        <div>
                            <label class="{{ $labelClass }}">{{ $providerLabel }}</label>
                            <x-ui.select
                                :searchable="true"
                                :clearable="false"
                                placeholder="انتخاب {{ $providerLabel }}..."
                                dynamic-options="providers.map(p => ({ value: String(p.id), label: p.name }))"
                                dynamic-value="String(providerId)"
                                @change="onProviderChanged($event.detail)"
                            />
                            @error('provider_user_id')
                            <div class="text-xs text-rose-600 mt-1">{{ $message }}</div>@enderror
                        </div>

                        <div>
                            <label class="{{ $labelClass }}">وضعیت نوبت</label>
                            <x-ui.select
                                x-model="status"
                                :options="$statusOptions"
                                :searchable="false"
                                :clearable="false"
                                placeholder="انتخاب وضعیت..."
                            />
                            @error('status')
                            <div class="text-xs text-rose-600 mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div>
                        <label class="{{ $labelClass }}">یادداشت</label>
                        <textarea name="notes" rows="2"
                                  class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3.5 py-2.5 text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all"
                                  placeholder="یادداشت یا توضیحات نوبت...">{{ old('notes', $appointment->notes) }}</textarea>
                    </div>

                    <div
                        x-show="status === 'CANCELED_BY_ADMIN' || status === 'CANCELED_BY_CLIENT' || {{ !empty($appointment->cancel_reason) ? 'true' : 'false' }}"
                        x-cloak
                        x-transition
                        class="p-3.5 rounded-xl bg-rose-50/70 dark:bg-rose-900/20 border border-rose-200 dark:border-rose-800/60 space-y-1.5">
                        <label
                            class="block text-xs font-bold text-rose-800 dark:text-rose-300 flex items-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                 stroke="currentColor" class="w-4 h-4 text-rose-600 dark:text-rose-400">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                            </svg>
                            دلیل لغو نوبت
                        </label>
                        <input type="text" name="cancel_reason"
                               value="{{ old('cancel_reason', $appointment->cancel_reason) }}"
                               placeholder="علت لغو نوبت را وارد کنید..."
                               class="{{ $inputClass }} border-rose-200 dark:border-rose-800/80 focus:border-rose-500 focus:ring-rose-500/20">
                        @error('cancel_reason')
                        <div class="text-xs text-rose-600 mt-1">{{ $message }}</div>@enderror
                    </div>
                </div>
            </x-ui.accordion-card>

            <x-ui.accordion-card
                title="تاریخ و ساعات نوبت"
                subtitle="تاریخ شمسی، ساعت شروع و پایان{{ $settings->allow_appointment_entry_exit_times ? ' و ساعت ورود و خروج' : '' }}"
                :open="true"
                color="indigo">
                <div class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="{{ $labelClass }}">تاریخ (شمسی)</label>
                            <input type="text" name="date_local" value="{{ $dateValue }}" data-jdp-only-date
                                   class="{{ $inputClass }} tabular-nums">
                            @error('date_local')
                            <div class="text-xs text-rose-600 mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="{{ $labelClass }}">ساعت شروع</label>
                            <input type="text" name="start_time_local" value="{{ $startTimeValue }}" data-jdp-only-time
                                   class="{{ $inputClass }} tabular-nums">
                            @error('start_time_local')
                            <div class="text-xs text-rose-600 mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="{{ $labelClass }}">ساعت پایان</label>
                            <input type="text" name="end_time_local" value="{{ $endTimeValue }}" data-jdp-only-time
                                   class="{{ $inputClass }} tabular-nums">
                            @error('end_time_local')
                            <div class="text-xs text-rose-600 mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    @if($settings->allow_appointment_entry_exit_times)
                        <div
                            class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-gray-100 dark:border-gray-700/60">
                            <div>
                                <label class="{{ $labelClass }}">زمان ورود</label>
                                <input type="text" name="entry_time_local" value="{{ $entryTime }}" data-jdp-only-time
                                       class="{{ $inputClass }} tabular-nums">
                                @error('entry_time_local')
                                <div class="text-xs text-rose-600 mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div>
                                <label class="{{ $labelClass }}">زمان خروج</label>
                                <input type="text" name="exit_time_local" value="{{ $exitTime }}" data-jdp-only-time
                                       class="{{ $inputClass }} tabular-nums">
                                @error('exit_time_local')
                                <div class="text-xs text-rose-600 mt-1">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    @endif
                </div>
            </x-ui.accordion-card>

            <x-ui.accordion-card
                title="فرم اطلاعات نوبت"
                subtitle="اطلاعات اختصاصی سرویس و نقشه دندانی"
                :open="true"
                color="indigo">
                <div class="space-y-4">
                    <div id="appointment-form-container" class="space-y-4"></div>

                    <div id="legacy-form-container"
                         class="hidden border-t border-dashed border-gray-200 dark:border-gray-700 pt-4">
                        <h3 class="text-xs font-bold text-gray-500 dark:text-gray-400 mb-3 flex items-center gap-2">
                            <span class="w-1.5 h-3.5 bg-amber-500 rounded-full"></span>
                            اطلاعات قدیمی (غیرقابل ویرایش)
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3" id="legacy-form-fields"></div>
                    </div>

                    <div id="dental-chart-editor-container"
                         class="hidden bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700 shadow-xs overflow-hidden mx-auto"
                         x-data="{
                              selectedTeeth: [],
                              preset: 'none',
                              upperJawIds: [1,2,3,4,5,6,7,8,9,10,11,12,13,14],
                              lowerJawIds: [15,16,17,18,19,20,21,22,23,24,25,26,27,28],
                              clientToothPlans: {},
                              get clientId() {
                                  if (this.$parent) return this.$parent.clientId;
                                  const parentEl = document.getElementById('appointment-form-container')?.closest('[x-data]');
                                  if (parentEl && window.Alpine) {
                                      try {
                                          return Alpine.$data(parentEl).clientId;
                                      } catch (e) {}
                                  }
                                  return '';
                              },
                              init() {
                                  const el = document.getElementById('appointment-form-response-json') || document.getElementById('appointment_form_response_json');
                                  const raw = el ? el.value : '{}';
                                  try {
                                      const parsed = JSON.parse(raw || '{}');
                                      let teeth = parsed.tooth_numbers;
                                      if (!teeth) {
                                          for (const key in parsed) {
                                              if (Array.isArray(parsed[key])) {
                                                  teeth = parsed[key];
                                                  break;
                                              } else if (typeof parsed[key] === 'string' && parsed[key].includes(',')) {
                                                  teeth = parsed[key].split(',').map(Number);
                                                  break;
                                              }
                                          }
                                      }
                                      if (Array.isArray(teeth)) {
                                          this.selectedTeeth = teeth.map(Number);
                                      } else if (typeof teeth === 'string' && teeth.trim() !== '') {
                                          this.selectedTeeth = teeth.split(',').map(Number);
                                      }
                                  } catch(e) {}

                                  this.$watch(() => this.clientId, () => this.fetchClientPlans());
                                  this.$nextTick(() => {
                                      if (this.clientId) {
                                          this.fetchClientPlans();
                                      }
                                  });
                              },
                              async fetchClientPlans() {
                                  if (!this.clientId) {
                                      this.clientToothPlans = {};
                                      return;
                                  }
                                  try {
                                      const res = await fetch(`/user/booking/cure/client-plans/${this.clientId}`, {
                                          headers: { 'Accept': 'application/json' }
                                      });
                                      const json = await res.json();
                                      if (json.success) {
                                          this.clientToothPlans = json.tooth_treatments || {};
                                      } else {
                                          this.clientToothPlans = {};
                                      }
                                  } catch(e) {
                                      console.error('Failed to fetch client plans:', e);
                                      this.clientToothPlans = {};
                                  }
                              },
                              selectJaw(type) {
                                  if (this.preset === type) { this.resetTeeth(); return; }
                                  this.preset = type;
                                  this.selectedTeeth = type === 'upper' ? [...this.upperJawIds] : [...this.lowerJawIds];
                              },
                              selectAllTeeth() {
                                  if (this.preset === 'all') { this.resetTeeth(); return; }
                                  this.preset = 'all';
                                  this.selectedTeeth = [...this.upperJawIds, ...this.lowerJawIds];
                              },
                              resetTeeth() {
                                  this.selectedTeeth = [];
                                  this.preset = 'none';
                              },
                              getToothLabel(id) {
                                  const mapping = {
                                      1:  { num: 7, pos: 'UR' }, 2:  { num: 6, pos: 'UR' }, 3:  { num: 5, pos: 'UR' }, 4:  { num: 4, pos: 'UR' },
                                      5:  { num: 3, pos: 'UR' }, 6:  { num: 2, pos: 'UR' }, 7:  { num: 1, pos: 'UR' },
                                      8:  { num: 1, pos: 'UL' }, 9:  { num: 2, pos: 'UL' }, 10: { num: 3, pos: 'UL' }, 11: { num: 4, pos: 'UL' },
                                      12: { num: 5, pos: 'UL' }, 13: { num: 6, pos: 'UL' }, 14: { num: 7, pos: 'UL' },
                                      15: { num: 7, pos: 'LR' }, 16: { num: 6, pos: 'LR' }, 17: { num: 5, pos: 'LR' }, 18: { num: 4, pos: 'LR' },
                                      19: { num: 3, pos: 'LR' }, 20: { num: 2, pos: 'LR' }, 21: { num: 1, pos: 'LR' },
                                      22: { num: 1, pos: 'LL' }, 23: { num: 2, pos: 'LL' }, 24: { num: 3, pos: 'LL' }, 25: { num: 4, pos: 'LL' },
                                      26: { num: 5, pos: 'LL' }, 27: { num: 6, pos: 'LL' }, 28: { num: 7, pos: 'LL' }
                                  };
                                  return mapping[id] ?? { num: id, pos: 'UR' };
                              },
                              getQuadrantClasses(id) {
                                  const tooth = this.getToothLabel(id);
                                  switch(tooth.pos) {
                                      case 'UR': return '!border-l-4 !border-b-4 !border-cyan-600 dark:!border-cyan-600';
                                      case 'UL': return '!border-r-4 !border-b-4 !border-cyan-600 dark:!border-cyan-600';
                                      case 'LR': return '!border-l-4 !border-t-4 !border-cyan-600 dark:!border-cyan-600';
                                      case 'LL': return '!border-r-4 !border-t-4 !border-cyan-600 dark:!border-cyan-600';
                                      default:   return '';
                                  }
                              },
                              getQuadrantTeeth(teethArray, pos) {
                                  return (teethArray || []).map(Number).filter(t => this.getToothLabel(t).pos === pos).sort((a,b) => a - b);
                              },
                              get groupedTeeth() {
                                  const sorted = [...this.selectedTeeth].sort((a, b) => {
                                      const posOrder = { 'UR': 1, 'UL': 2, 'LR': 3, 'LL': 4 };
                                      return posOrder[this.getToothLabel(a).pos] - posOrder[this.getToothLabel(b).pos];
                                  });
                                  const groups = { 'UR': [], 'UL': [], 'LR': [], 'LL': [] };
                                  sorted.forEach(t => groups[this.getToothLabel(t).pos].push(t));
                                  return Object.entries(groups).filter(([key, val]) => val.length > 0);
                              },
                              toggle(id) {
                                  const idx = this.selectedTeeth.indexOf(id);
                                  if (idx > -1) {
                                      this.selectedTeeth.splice(idx, 1);
                                  } else {
                                      this.selectedTeeth.push(id);
                                  }
                                  this.preset = 'none';
                              },
                              is(id) {
                                  let cls = this.selectedTeeth.includes(id) ? 'tooth-path tooth-selected' : 'tooth-path tooth-unselected';
                                  if (this.clientToothPlans && this.clientToothPlans[id]) {
                                      cls += ' !stroke-emerald-500 !stroke-[2.5px]';
                                  }
                                  return cls;
                              }
                          }">
                        <div
                            class="flex items-center justify-between px-4 py-3 border-b border-gray-100 dark:border-gray-700 flex-wrap gap-2 bg-gray-50/50 dark:bg-gray-900/10">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-4 rounded-full bg-rose-500 shrink-0"></span>
                                <h2 class="font-bold text-gray-800 dark:text-gray-100 text-xs sm:text-sm">نقشه
                                    دندانی</h2>
                            </div>
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <button type="button" @click="selectJaw('upper')"
                                        :class="preset==='upper' ? 'bg-indigo-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300'"
                                        class="px-2.5 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer">
                                    فک بالا
                                </button>
                                <button type="button" @click="selectJaw('lower')"
                                        :class="preset==='lower' ? 'bg-indigo-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300'"
                                        class="px-2.5 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer">
                                    فک پایین
                                </button>
                                <button type="button" @click="selectAllTeeth()"
                                        :class="preset==='all' ? 'bg-violet-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300'"
                                        class="px-2.5 py-1 rounded-lg text-xs font-bold transition-all cursor-pointer">
                                    همه
                                </button>
                                <button type="button" @click="resetTeeth()"
                                        class="px-2.5 py-1 rounded-lg text-xs font-bold bg-rose-50 text-rose-600 hover:bg-rose-100 dark:bg-rose-900/20 dark:text-rose-400 transition-all cursor-pointer">
                                    پاک‌سازی
                                </button>
                            </div>
                        </div>
                        <div class="px-4 pt-4 pb-1 relative">
                            <div
                                class="absolute top-6 left-6 z-10 bg-white/90 dark:bg-gray-800/90 backdrop-blur px-2.5 py-1.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-2xs text-center">
                                <span class="text-[10px] text-gray-400 font-bold block">انتخاب</span>
                                <span class="text-lg font-black text-indigo-600 dark:text-indigo-400 tabular-nums"
                                      x-text="selectedTeeth.length"></span>
                            </div>
                            <x-booking::dental-chart/>
                        </div>
                        <div
                            class="px-4 py-3 flex items-center gap-3 min-h-12 border-t border-gray-100 dark:border-gray-700/50 bg-gray-50/60 dark:bg-gray-900/20">
                            <template x-if="selectedTeeth.length > 0">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs text-gray-400 dark:text-gray-500 font-bold shrink-0">دندان‌های انتخابی:</span>
                                    <div class="inline-grid grid-cols-2 select-none">
                                        <div
                                            class="border-l-2 border-b-2 border-slate-300 dark:border-slate-700 pb-1 pl-2 flex items-center justify-end gap-1 min-w-[36px] min-h-[36px]">
                                            <template x-for="t in getQuadrantTeeth(selectedTeeth, 'UR')" :key="t">
                                                <div role="button" @click="toggle(t)"
                                                     class="inline-flex items-center justify-center w-8 h-8 m-0.5 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 text-sm font-black transition-all border-0 border-solid rounded-none cursor-pointer"
                                                     :class="[getQuadrantClasses(t)]"
                                                     x-text="getToothLabel(t).num"></div>
                                            </template>
                                        </div>
                                        <div
                                            class="border-b-2 border-slate-300 dark:border-slate-700 pb-1 pr-2 flex items-center justify-start gap-1 min-w-[36px] min-h-[36px]">
                                            <template x-for="t in getQuadrantTeeth(selectedTeeth, 'UL')" :key="t">
                                                <div role="button" @click="toggle(t)"
                                                     class="inline-flex items-center justify-center w-8 h-8 m-0.5 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 text-sm font-black transition-all border-0 border-solid rounded-none cursor-pointer"
                                                     :class="[getQuadrantClasses(t)]"
                                                     x-text="getToothLabel(t).num"></div>
                                            </template>
                                        </div>
                                        <div
                                            class="border-l-2 border-slate-300 dark:border-slate-700 pt-1 pl-2 flex items-center justify-end gap-1 min-w-[36px] min-h-[36px]">
                                            <template x-for="t in getQuadrantTeeth(selectedTeeth, 'LR')" :key="t">
                                                <div role="button" @click="toggle(t)"
                                                     class="inline-flex items-center justify-center w-8 h-8 m-0.5 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 text-sm font-black transition-all border-0 border-solid rounded-none cursor-pointer"
                                                     :class="[getQuadrantClasses(t)]"
                                                     x-text="getToothLabel(t).num"></div>
                                            </template>
                                        </div>
                                        <div
                                            class="pt-1 pr-2 flex items-center justify-start gap-1 min-w-[36px] min-h-[36px]">
                                            <template x-for="t in getQuadrantTeeth(selectedTeeth, 'LL')" :key="t">
                                                <div role="button" @click="toggle(t)"
                                                     class="inline-flex items-center justify-center w-8 h-8 m-0.5 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 text-sm font-black transition-all border-0 border-solid rounded-none cursor-pointer"
                                                     :class="[getQuadrantClasses(t)]"
                                                     x-text="getToothLabel(t).num"></div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </template>
                            <template x-if="selectedTeeth.length === 0">
                                <span
                                    class="text-xs text-gray-400 dark:text-gray-500">روی دندان کلیک کنید تا انتخاب شود</span>
                            </template>
                        </div>

                        <template x-if="Object.keys(clientToothPlans || {}).length > 0">
                            <div
                                class="px-4 py-3 border-t border-gray-100 dark:border-gray-700 bg-indigo-50/30 dark:bg-indigo-950/10 space-y-2.5">
                                <div class="text-xs font-bold text-indigo-800 dark:text-indigo-300">طرح درمان‌های فعال
                                    کلاینت (کلیک برای انتخاب سریع):
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <template x-for="(treatments, toothId) in clientToothPlans" :key="toothId">
                                        <button type="button"
                                                @click="toggle(Number(toothId))"
                                                :class="(selectedTeeth || []).includes(Number(toothId)) ? 'bg-indigo-600 text-white' : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50'"
                                                class="inline-flex flex-col items-start p-2 rounded-xl text-right transition-all min-w-[130px] shadow-2xs cursor-pointer">
                                            <div class="flex items-center justify-between w-full">
                                                <span class="text-xs font-black"
                                                      x-text="`دندان ${getToothLabel(Number(toothId)).num} (${getToothLabel(Number(toothId)).pos})`"></span>
                                                <span class="w-2 h-2 rounded-full"
                                                      :class="treatments[0].status === 'confirmed' ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                                            </div>
                                            <div class="mt-0.5 text-[10px] opacity-90 line-clamp-1"
                                                 x-text="treatments.map(t => t.service_name).join('، ')"></div>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>
                        <input type="hidden" data-field-name="tooth_numbers" :value="selectedTeeth.join(',')">
                    </div>

                    <div id="appointment-form-empty" class="text-xs text-gray-500 dark:text-gray-400 hidden">
                        برای این سرویس فرم اختصاصی تعریف نشده است.
                    </div>
                </div>
            </x-ui.accordion-card>

            {{-- نوار ثبت چسبان پایین --}}
            <x-ui.submit-bar
                submit-label="ذخیره تغییرات"
                :cancel-url="route('user.booking.appointments.show', $appointment)"
                cancel-label="مشاهده نوبت"
            />
        </form>

        {{-- کارت سوابق پرداخت --}}
        @if($servicePaymentMode !== \Modules\Booking\Entities\BookingService::PAYMENT_MODE_NONE || $payments->isNotEmpty())
            <x-ui.accordion-card
                title="سوابق پرداخت نوبت"
                subtitle="{{ $servicePaymentMode === \Modules\Booking\Entities\BookingService::PAYMENT_MODE_REQUIRED ? 'سیاست: پرداخت الزامی' : ($servicePaymentMode === \Modules\Booking\Entities\BookingService::PAYMENT_MODE_OPTIONAL ? 'سیاست: پرداخت اختیاری' : 'لیست تراکنش‌ها') }}"
                :open="$payments->isNotEmpty()"
                color="indigo">
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        @if($servicePaymentMode === \Modules\Booking\Entities\BookingService::PAYMENT_MODE_REQUIRED)
                            <x-ui.badge variant="amber" size="xs">پرداخت الزامی</x-ui.badge>
                        @elseif($servicePaymentMode === \Modules\Booking\Entities\BookingService::PAYMENT_MODE_OPTIONAL)
                            <x-ui.badge variant="blue" size="xs">پرداخت اختیاری</x-ui.badge>
                        @endif

                        <a href="{{ route('user.booking.appointments.show', $appointment) }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200 text-xs font-bold hover:bg-gray-200 dark:hover:bg-gray-600 transition">
                            <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor"
                                 viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                            مدیریت پرداخت‌ها در صفحه مشاهده
                        </a>
                    </div>

                    @if($payments->isNotEmpty())
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm text-right text-gray-500 dark:text-gray-400">
                                <thead
                                    class="text-xs text-gray-600 bg-gray-50 dark:bg-gray-700/50 dark:text-gray-300 border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-semibold">مبلغ</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">نوع</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">وضعیت</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">کد پیگیری</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">تاریخ</th>
                                </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                                @foreach($payments as $payment)
                                    @php
                                        $pStatusMeta = $paymentStatusMap[$payment->status] ?? ['label' => $payment->status, 'class' => 'bg-gray-100 text-gray-700'];
                                        $pModeLabel = $payment->type === 'manual' ? 'ثبت دستی' : ($payment->type === 'booking' ? 'درگاه آنلاین' : $payment->type);
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-3 font-bold text-gray-900 dark:text-gray-100 tabular-nums">
                                            {{ number_format($payment->amount) }} {{ $payment->currency_unit === 'toman' ? 'تومان' : 'ریال' }}
                                        </td>
                                        <td class="px-4 py-3 text-xs text-gray-700 dark:text-gray-300">{{ $pModeLabel }}</td>
                                        <td class="px-4 py-3">
                                            <span
                                                class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $pStatusMeta['class'] }}">
                                                {{ $pStatusMeta['label'] }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-xs text-gray-500 dark:text-gray-400">{{ $payment->gateway_ref ?: '—' }}</td>
                                        <td class="px-4 py-3 text-xs font-medium tabular-nums" dir="ltr">
                                            {{ $payment->paid_at ? \Morilog\Jalali\Jalalian::fromDateTime($payment->paid_at)->format('Y/m/d H:i') : '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            هنوز پرداختی برای این نوبت ثبت نشده است. ثبت و مدیریت پرداخت‌ها از صفحه
                            <a href="{{ route('user.booking.appointments.show', $appointment) }}"
                               class="text-indigo-600 dark:text-indigo-400 font-bold underline">مشاهده نوبت</a>
                            انجام می‌شود.
                        </p>
                    @endif
                </div>
            </x-ui.accordion-card>
        @endif
    </div>

    <script>
        function editAppointment() {
            return {
                flow: '{{ $settings->operator_appointment_flow ?? 'PROVIDER_FIRST' }}',
                clientSearch: '',
                clientId: '{{ old('client_id', $appointment->client_id) }}',
                clients: [],
                loading: false,
                showResults: false,
                selectedClientName: '{{ optional($appointment->client)->full_name }}',
                selectedClientDetail: '{{ $clientDetailsStr }}',

                serviceId: '{{ old('service_id', $appointment->service_id) }}',
                services: @json($services->map(fn($s) => ['id' => (string) $s->id, 'name' => $s->name])->values()),

                providerId: '{{ old('provider_user_id', $appointment->provider_user_id) }}',
                providers: @json($providers->map(fn($p) => ['id' => (string) $p->id, 'name' => $p->name])->values()),

                status: '{{ old('status', $appointment->status) }}',

                async fetchClients() {
                    if (!this.clientSearch) {
                        this.clients = [];
                        return;
                    }
                    this.loading = true;
                    try {
                        const res = await fetch(`{{ route('user.booking.appointments.wizard.clients') }}?q=${encodeURIComponent(this.clientSearch)}`, {
                            headers: {'Accept': 'application/json'}
                        });
                        const json = await res.json();
                        this.clients = json.data || [];
                        this.showResults = true;
                    } catch (e) {
                        console.error(e);
                    } finally {
                        this.loading = false;
                    }
                },

                selectClient(client) {
                    this.clientId = client.id;
                    this.selectedClientName = client.full_name;
                    this.selectedClientDetail = [
                        client.phone,
                        client.national_code ? 'کد ملی: ' + client.national_code : '',
                        client.case_number ? 'پرونده: ' + client.case_number : ''
                    ].filter(Boolean).join(' | ');
                    this.clientSearch = '';
                    this.showResults = false;
                },

                clearClient() {
                    this.clientId = '';
                    this.selectedClientName = '';
                    this.selectedClientDetail = '';
                    this.clientSearch = '';
                },

                closeResults() {
                    this.showResults = false;
                },

                onServiceChanged(val) {
                    const nextId = String(val ?? '');
                    if (nextId === String(this.serviceId)) return;
                    this.serviceId = nextId;
                    if (typeof window.bookingEditHandlers?.onServiceChange === 'function') {
                        window.bookingEditHandlers.onServiceChange(nextId);
                    }
                },

                onProviderChanged(val) {
                    const nextId = String(val ?? '');
                    if (nextId === String(this.providerId)) return;
                    this.providerId = nextId;
                    if (typeof window.bookingEditHandlers?.onProviderChange === 'function') {
                        window.bookingEditHandlers.onProviderChange(nextId);
                    }
                },

                handleSubmit() {
                    const formJsonInput = document.getElementById('appointment_form_response_json');
                    if (formJsonInput && typeof window.collectFormValues === 'function') {
                        formJsonInput.value = JSON.stringify(window.collectFormValues());
                    }
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            if (window.jalaliDatepicker) {
                window.jalaliDatepicker.startWatch({
                    selector: '[data-jdp]',
                    hasSecond: false
                });
                window.jalaliDatepicker.startWatch({
                    selector: '[data-jdp-only-date]',
                    hasSecond: false
                });
                window.jalaliDatepicker.startWatch({
                    selector: '[data-jdp-only-time]',
                    hasSecond: false
                });
            }

            const form = document.querySelector('form[data-flow]');
            if (!form) return;

            const flow = form.dataset.flow || 'PROVIDER_FIRST';
            const formContainer = document.getElementById('appointment-form-container');
            const formEmpty = document.getElementById('appointment-form-empty');

            const initialFormValues = @json($appointment->appointment_form_response_json ?? []);
            const serviceFormMap = @json($services->mapWithKeys(fn ($s) => [$s->id => $s->appointment_form_id])->all());

            const getEditAlpine = () => {
                const el = document.querySelector('[x-data="editAppointment()"]');
                return (el && window.Alpine) ? Alpine.$data(el) : null;
            };

            const fetchProviders = async (serviceId) => {
                const params = new URLSearchParams({service_id: serviceId || ''});
                const res = await fetch(`{{ route('user.booking.appointments.wizard.providers') }}?` + params.toString(), {
                    headers: {'Accept': 'application/json'}
                });
                const json = await res.json();
                const providers = (json.data || []).map(p => ({id: String(p.id), name: p.name}));
                const data = getEditAlpine();
                if (!data) return;
                data.providers = providers;
                const matched = providers.find(p => String(p.id) === String(data.providerId));
                if (!matched) {
                    data.providerId = providers.length > 0 ? String(providers[0].id) : '';
                }
            };

            const fetchServices = async (providerId) => {
                const params = new URLSearchParams({provider_id: providerId || ''});
                const res = await fetch(`{{ route('user.booking.appointments.wizard.services') }}?` + params.toString(), {
                    headers: {'Accept': 'application/json'}
                });
                const json = await res.json();
                const services = (json.data || []).map(s => ({id: String(s.id), name: s.name}));
                const data = getEditAlpine();
                if (!data) return;
                data.services = services;
                const matched = services.find(s => String(s.id) === String(data.serviceId));
                if (!matched) {
                    data.serviceId = services.length > 0 ? String(services[0].id) : '';
                }
                if (data.serviceId) {
                    loadAppointmentForm(data.serviceId);
                }
            };

            const renderFormField = (field, value) => {
                const wrapper = document.createElement('div');
                wrapper.className = 'space-y-1.5';
                const label = document.createElement('label');
                label.className = 'block text-xs font-bold text-gray-700 dark:text-gray-300';
                label.textContent = field.label || field.name;
                wrapper.appendChild(label);

                const fieldClass = 'w-full h-10 border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 rounded-xl px-3 text-sm dark:text-gray-100 placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all';
                const type = field.type || 'text';

                if (type === 'textarea') {
                    const textarea = document.createElement('textarea');
                    textarea.className = 'w-full border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 rounded-xl px-3 py-2 text-sm dark:text-gray-100 placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all';
                    textarea.rows = 3;
                    textarea.placeholder = field.placeholder || '';
                    textarea.value = value ?? '';
                    if (field.required) textarea.required = true;
                    textarea.dataset.fieldName = field.name;
                    wrapper.appendChild(textarea);
                    return wrapper;
                }

                if (type === 'select') {
                    const select = document.createElement('select');
                    select.className = fieldClass;
                    if (field.required) select.required = true;
                    select.dataset.fieldName = field.name;
                    const emptyOpt = document.createElement('option');
                    emptyOpt.value = '';
                    emptyOpt.textContent = 'انتخاب کنید';
                    select.appendChild(emptyOpt);
                    (field.options || []).forEach((opt) => {
                        const option = document.createElement('option');
                        option.value = opt;
                        option.textContent = opt;
                        if (value === opt) option.selected = true;
                        select.appendChild(option);
                    });
                    wrapper.appendChild(select);
                    return wrapper;
                }

                if (type === 'radio') {
                    const container = document.createElement('div');
                    container.className = 'flex flex-wrap gap-3';
                    (field.options || []).forEach((opt) => {
                        const labelWrap = document.createElement('label');
                        labelWrap.className = 'inline-flex items-center gap-2 text-xs text-gray-700 dark:text-gray-200 cursor-pointer';
                        const input = document.createElement('input');
                        input.type = 'radio';
                        input.name = `form_${field.name}`;
                        input.value = opt;
                        if (field.required) input.required = true;
                        if (value === opt) input.checked = true;
                        input.dataset.fieldName = field.name;
                        labelWrap.appendChild(input);
                        const span = document.createElement('span');
                        span.textContent = opt;
                        labelWrap.appendChild(span);
                        container.appendChild(labelWrap);
                    });
                    wrapper.appendChild(container);
                    return wrapper;
                }

                if (type === 'checkbox') {
                    const container = document.createElement('div');
                    container.className = 'flex flex-wrap gap-3';
                    const currentValues = Array.isArray(value) ? value : [];
                    (field.options || []).forEach((opt) => {
                        const labelWrap = document.createElement('label');
                        labelWrap.className = 'inline-flex items-center gap-2 text-xs text-gray-700 dark:text-gray-200 cursor-pointer';
                        const input = document.createElement('input');
                        input.type = 'checkbox';
                        input.value = opt;
                        input.dataset.fieldName = field.name;
                        if (currentValues.includes(opt)) input.checked = true;
                        labelWrap.appendChild(input);
                        const span = document.createElement('span');
                        span.textContent = opt;
                        labelWrap.appendChild(span);
                        container.appendChild(labelWrap);
                    });
                    wrapper.appendChild(container);
                    return wrapper;
                }

                if (type === 'select-user-by-role') {
                    const select = document.createElement('select');
                    select.className = field.multiple ? (fieldClass + ' h-auto py-2') : fieldClass;
                    if (field.required) select.required = true;
                    if (field.multiple) select.multiple = true;
                    select.dataset.fieldName = field.name;

                    if (!field.multiple) {
                        const emptyOpt = document.createElement('option');
                        emptyOpt.value = '';
                        emptyOpt.textContent = 'انتخاب کنید';
                        select.appendChild(emptyOpt);
                    }

                    const selectedVals = Array.isArray(value) ? value.map(String) : (value !== null && value !== undefined ? [String(value)] : []);
                    (field.user_options || []).forEach((user) => {
                        const option = document.createElement('option');
                        option.value = user.id;
                        option.textContent = user.name;
                        if (selectedVals.includes(String(user.id))) option.selected = true;
                        select.appendChild(option);
                    });
                    wrapper.appendChild(select);
                    return wrapper;
                }

                const input = document.createElement('input');
                input.type = type;
                input.className = fieldClass;
                input.placeholder = field.placeholder || '';
                input.value = value ?? '';
                if (field.required) input.required = true;
                input.dataset.fieldName = field.name;
                wrapper.appendChild(input);
                return wrapper;
            };

            window.collectFormValues = () => {
                const values = (initialFormValues && !Array.isArray(initialFormValues)) ? Object.assign({}, initialFormValues) : {};
                const elements = [
                    ...formContainer.querySelectorAll('[data-field-name]'),
                    ...document.querySelectorAll('#dental-chart-editor-container [data-field-name]')
                ];
                elements.forEach((el) => {
                    const name = el.dataset.fieldName;
                    if (!name) return;
                    if (el.tagName.toLowerCase() === 'select' && el.multiple) {
                        values[name] = Array.from(el.selectedOptions).map(opt => opt.value);
                        return;
                    }
                    if (el.type === 'checkbox') {
                        if (!Array.isArray(values[name])) values[name] = [];
                        if (el.checked) values[name].push(el.value);
                        return;
                    }
                    if (el.type === 'radio') {
                        if (el.checked) values[name] = el.value;
                        return;
                    }
                    if (name === 'tooth_numbers') {
                        values[name] = el.value ? el.value.split(',').map(Number) : [];
                        return;
                    }
                    values[name] = el.value;
                });
                return values;
            };

            const renderLegacyFields = (schema) => {
                const legacyFormContainer = document.getElementById('legacy-form-container');
                const legacyFormFields = document.getElementById('legacy-form-fields');
                if (!legacyFormContainer || !legacyFormFields) return;

                legacyFormFields.innerHTML = '';
                if (!initialFormValues || typeof initialFormValues !== 'object' || Array.isArray(initialFormValues)) {
                    legacyFormContainer.classList.add('hidden');
                    return;
                }

                const schemaFieldNames = schema && Array.isArray(schema.fields) ? schema.fields.map(f => f.name) : [];
                let hasLegacy = false;

                for (const key in initialFormValues) {
                    if (!schemaFieldNames.includes(key)) {
                        hasLegacy = true;
                        let label = key;
                        if (key === 'UR') label = 'شماره دندان (UR)';
                        else if (key === 'UL') label = 'شماره دندان (UL)';
                        else if (key === 'DR' || key === 'LR') label = 'شماره دندان (LR)';
                        else if (key === 'DL' || key === 'LL') label = 'شماره دندان (LL)';

                        const wrapper = document.createElement('div');
                        wrapper.className = 'flex flex-col gap-1';

                        const labelEl = document.createElement('label');
                        labelEl.className = 'text-xs text-gray-500 dark:text-gray-400 font-bold';
                        labelEl.textContent = label;

                        const valEl = document.createElement('div');
                        valEl.className = 'w-full bg-gray-50 dark:bg-gray-900/60 text-gray-800 dark:text-gray-200 border border-gray-200 dark:border-gray-700/80 rounded-xl px-3 py-2 text-xs font-semibold select-none';

                        const val = initialFormValues[key];
                        valEl.textContent = Array.isArray(val) ? val.join('، ') : (val !== null && val !== undefined ? val : '—');

                        wrapper.appendChild(labelEl);
                        wrapper.appendChild(valEl);
                        legacyFormFields.appendChild(wrapper);
                    }
                }

                legacyFormContainer.classList.toggle('hidden', !hasLegacy);
            };

            const loadAppointmentForm = async (serviceId) => {
                const formId = serviceFormMap?.[serviceId] || null;
                const dentalChartContainer = document.getElementById('dental-chart-editor-container');
                if (!formId) {
                    formContainer.innerHTML = '';
                    dentalChartContainer?.classList.add('hidden');
                    formEmpty?.classList.remove('hidden');
                    renderLegacyFields(null);
                    return;
                }
                const params = new URLSearchParams({form_id: formId});
                const res = await fetch(`{{ route('user.booking.appointments.wizard.form') }}?` + params.toString(), {
                    headers: {'Accept': 'application/json'}
                });
                const json = await res.json();
                const schema = json.data?.schema_json || null;
                renderLegacyFields(schema);
                formContainer.innerHTML = '';

                const hasToothNumber = schema && Array.isArray(schema.fields) && schema.fields.some(f => f.type === 'tooth_number');
                if (hasToothNumber) {
                    dentalChartContainer?.classList.remove('hidden');
                    if (window.Alpine) {
                        const alpineEl = Alpine.$data(dentalChartContainer);
                        if (alpineEl && typeof alpineEl.init === 'function') {
                            alpineEl.init();
                        }
                    }
                } else {
                    dentalChartContainer?.classList.add('hidden');
                }

                if (!schema || !Array.isArray(schema.fields) || schema.fields.length === 0) {
                    formEmpty?.classList.remove('hidden');
                    return;
                }

                const fieldsToRender = schema.fields.filter(f => f.type !== 'tooth_number');
                if (fieldsToRender.length === 0 && hasToothNumber) {
                    formEmpty?.classList.add('hidden');
                    return;
                }
                if (fieldsToRender.length === 0) {
                    formEmpty?.classList.remove('hidden');
                    return;
                }

                formEmpty?.classList.add('hidden');
                fieldsToRender.forEach((field) => {
                    const value = initialFormValues[field.name];
                    formContainer.appendChild(renderFormField(field, value));
                });
            };

            window.bookingEditHandlers = {
                onServiceChange(newServiceId) {
                    if (flow === 'SERVICE_FIRST') {
                        fetchProviders(newServiceId);
                    }
                    loadAppointmentForm(newServiceId);
                },
                onProviderChange(newProviderId) {
                    if (flow === 'PROVIDER_FIRST') {
                        fetchServices(newProviderId);
                    }
                }
            };

            const initialServiceId = form.dataset.selectedService || '';
            if (initialServiceId) {
                loadAppointmentForm(initialServiceId);
            }
        });
    </script>
@endsection
