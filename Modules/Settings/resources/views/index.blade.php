@php use App\Tenancy\TenantManager;use Spatie\Permission\Models\Role; @endphp
@extends(app(TenantManager::class)->hasTenant() ? 'layouts.user' : 'layouts.admin')
@include('partials.jalali-date-picker')

@section('title', 'تنظیمات سیستم')

@php
    $cardClass = "bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden transition-all duration-200 hover:shadow-md";
    $headerClass = "px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center gap-3 bg-gray-50/50 dark:bg-gray-900/30 rounded-t-2xl";
    $labelClass = "block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2";
    $inputClass = "w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 transition-all dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 dark:focus:bg-gray-800 placeholder-gray-400 dark:placeholder-gray-600";
    $selectClass = $inputClass . " appearance-none cursor-pointer";
    $savedColors = isset($settings['theme_colors']) ? (is_string($settings['theme_colors']) ? json_decode($settings['theme_colors'], true) : $settings['theme_colors']) : [];
    $themeDefaults = [
        'default' => 'indigo', 'market' => 'orange', 'booking' => 'teal', 'properties' => 'blue', 'fieldservice' => 'indigo'
    ];

    $tailwindColors = [
        'indigo' => '#4f46e5', 'blue' => '#2563eb', 'sky' => '#0ea5e9', 'cyan' => '#06b6d4',
        'teal' => '#0d9488', 'emerald' => '#10b981', 'green' => '#16a34a', 'lime' => '#65a30d',
        'orange' => '#ea580c', 'amber' => '#d97706', 'red' => '#dc2626', 'rose' => '#e11d48',
        'purple' => '#9333ea', 'fuchsia' => '#c026d3', 'pink' => '#db2777', 'slate' => '#475569'
    ];

 $pos_devices = isset($settings['pos_devices'])
    ? (is_string($settings['pos_devices'])
        ? json_decode($settings['pos_devices'], true)
        : $settings['pos_devices'])
    : [];

 $bank_transfer_accounts = isset($settings['bank_transfer_accounts'])
    ? (is_string($settings['bank_transfer_accounts'])
        ? json_decode($settings['bank_transfer_accounts'], true)
        : $settings['bank_transfer_accounts'])
    : [];

 // First-step auth channel: safe when the setting row does not exist yet
 // (fresh installs / servers that have not saved this setting).
 $authChannel = $settings['auth_channel'] ?? 'mobile';
 if (!in_array($authChannel, ['mobile', 'email', 'both'], true)) {
     $authChannel = 'mobile';
 }
@endphp

@section('content')

    <script>
        window.settingsPage = function () {
            return {
                activeTab: window.location.hash ? window.location.hash.substring(1) : 'general',
                init() {
                    this.$watch('activeTab', (val) => {
                        if (history.replaceState) {
                            history.replaceState(null, null, '#' + val);
                        } else {
                            window.location.hash = val;
                        }
                    });
                    window.addEventListener('hashchange', () => {
                        if (window.location.hash) {
                            this.activeTab = window.location.hash.substring(1);
                        }
                    });
                }
            };
        };
    </script>

    @php
        $settingsTenantManager = app(TenantManager::class);
        $settingsTenantContext = $settingsTenantManager->hasTenant() ? $settingsTenantManager->getTenant() : null;
    @endphp

    <div x-data="settingsPage()" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">

        @if($settingsTenantContext)
            <div
                class="p-4 rounded-2xl bg-indigo-50/80 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-800/60 text-indigo-800 dark:text-indigo-200 text-xs leading-relaxed">
                <span class="font-black">تنظیمات زیرمجموعهٔ «{{ $settingsTenantContext->name }}»</span> — شما با نقش
                سوپرادمین پلتفرم در حالت نمایندگی این زیرمجموعه هستید.
                تغییرات این صفحه فقط برای همین زیرمجموعه ذخیره می‌شود و روی سایر مستأجرها یا تنظیمات سراسری پلتفرم
                تأثیری ندارد.
            </div>
        @endif

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white flex items-center gap-3">
                    <span
                        class="flex items-center justify-center w-10 h-10 rounded-xl bg-indigo-600 text-white shadow-lg shadow-indigo-500/30">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </span>
                    {{ $settingsTenantContext ? 'تنظیمات زیرمجموعه' : 'تنظیمات کلی سیستم' }}
                </h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-2 mr-14 max-w-2xl leading-relaxed">
                    @if($settingsTenantContext)
                        پیکربندی اطلاعات پایه، لوگو، اطلاعات تماس، پوسته و سایر تنظیمات همین زیرمجموعه.
                    @else
                        پیکربندی اطلاعات پایه سایت، لوگو، اطلاعات تماس و سایر تنظیمات عمومی.
                    @endif
                </p>
            </div>
        </div>

        @if(session('success'))
            <div
                class="rounded-2xl bg-emerald-50 p-4 border border-emerald-100 dark:bg-emerald-900/10 dark:border-emerald-800/30 text-emerald-700 dark:text-emerald-400 text-sm font-medium flex items-center gap-3 animate-in fade-in slide-in-from-top-2 shadow-sm">
                <div
                    class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-800/30 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div
                class="rounded-2xl bg-red-50 p-4 border border-red-100 dark:bg-red-900/10 dark:border-red-800/30 text-red-700 dark:text-red-400 text-sm font-medium flex items-center gap-3 animate-in fade-in slide-in-from-top-2 shadow-sm">
                <div
                    class="w-8 h-8 rounded-full bg-red-100 dark:bg-red-800/30 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                {{ session('error') }}
            </div>
        @endif

        <div
            class="bg-white/80 dark:bg-gray-800/80 backdrop-blur-xl border border-gray-200 dark:border-gray-700 rounded-2xl p-2 shadow-sm flex flex-wrap gap-2">
            <button type="button" @click="activeTab = 'general'"
                    :class="activeTab === 'general' ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-400 font-bold shadow-sm' : 'text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800/50'"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm">
                <div
                    :class="activeTab === 'general' ? 'bg-indigo-100 text-indigo-600 dark:bg-indigo-800/50 dark:text-indigo-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'"
                    class="p-1 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                اطلاعات پایه
            </button>
            <button type="button" @click="activeTab = 'themes'"
                    :class="activeTab === 'themes' ? 'bg-purple-50 text-purple-700 dark:bg-purple-900/40 dark:text-purple-400 font-bold shadow-sm' : 'text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800/50'"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm">
                <div
                    :class="activeTab === 'themes' ? 'bg-purple-100 text-purple-600 dark:bg-purple-800/50 dark:text-purple-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'"
                    class="p-1 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/>
                    </svg>
                </div>
                قالب‌ها و ظاهر سامانه
            </button>
            <button type="button" @click="activeTab = 'identity'"
                    :class="activeTab === 'identity' ? 'bg-amber-50 text-amber-700 dark:bg-amber-900/40 dark:text-amber-400 font-bold shadow-sm' : 'text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800/50'"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm">
                <div
                    :class="activeTab === 'identity' ? 'bg-amber-100 text-amber-600 dark:bg-amber-800/50 dark:text-amber-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'"
                    class="p-1 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h3"/>
                    </svg>
                </div>
                اطلاعات هویتی
            </button>
            <button type="button" @click="activeTab = 'contact'"
                    :class="activeTab === 'contact' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-400 font-bold shadow-sm' : 'text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800/50'"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm">
                <div
                    :class="activeTab === 'contact' ? 'bg-emerald-100 text-emerald-600 dark:bg-emerald-800/50 dark:text-emerald-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'"
                    class="p-1 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                    </svg>
                </div>
                ارتباطات
            </button>
            <button type="button" @click="activeTab = 'registration'"
                    :class="activeTab === 'registration' ? 'bg-sky-50 text-sky-700 dark:bg-sky-900/40 dark:text-sky-400 font-bold shadow-sm' : 'text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800/50'"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm">
                <div
                    :class="activeTab === 'registration' ? 'bg-sky-100 text-sky-600 dark:bg-sky-800/50 dark:text-sky-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'"
                    class="p-1 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                    </svg>
                </div>
                کاربران و ثبت‌نام
            </button>
            <button type="button" @click="activeTab = 'ai'"
                    :class="activeTab === 'ai' ? 'bg-purple-50 text-purple-700 dark:bg-purple-900/40 dark:text-purple-400 font-bold shadow-sm' : 'text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800/50'"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm">
                <div
                    :class="activeTab === 'ai' ? 'bg-purple-100 text-purple-600 dark:bg-purple-800/50 dark:text-purple-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'"
                    class="p-1 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                    </svg>
                </div>
                هوش مصنوعی
            </button>
            <button type="button" @click="activeTab = 'payment'"
                    :class="activeTab === 'payment' ? 'bg-blue-50 text-blue-700 dark:bg-blue-900/40 dark:text-blue-400 font-bold shadow-sm' : 'text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800/50'"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm">
                <div
                    :class="activeTab === 'payment' ? 'bg-blue-100 text-blue-600 dark:bg-blue-800/50 dark:text-blue-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'"
                    class="p-1 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                    </svg>
                </div>
                مالی و پرداخت
            </button>
            <button type="button" @click="activeTab = 'widgets'"
                    :class="activeTab === 'widgets' ? 'bg-rose-50 text-rose-700 dark:bg-rose-900/40 dark:text-rose-400 font-bold shadow-sm' : 'text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800/50'"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm">
                <div
                    :class="activeTab === 'widgets' ? 'bg-rose-100 text-rose-600 dark:bg-rose-800/50 dark:text-rose-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'"
                    class="p-1 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                    </svg>
                </div>
                ویجت‌ها
            </button>
            <button type="button" @click="activeTab = 'menu-manager'"
                    :class="activeTab === 'menu-manager' ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-400 font-bold shadow-sm' : 'text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800/50'"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm">
                <div
                    :class="activeTab === 'menu-manager' ? 'bg-indigo-100 text-indigo-600 dark:bg-indigo-800/50 dark:text-indigo-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'"
                    class="p-1 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M4 6h16M4 12h16M4 18h7"/>
                    </svg>
                </div>
                مدیریت منو کاربری
            </button>
            <button type="button" @click="activeTab = 'api-keys'"
                    :class="activeTab === 'api-keys' ? 'bg-cyan-50 text-cyan-700 dark:bg-cyan-900/40 dark:text-cyan-400 font-bold shadow-sm' : 'text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800/50'"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm">
                <div
                    :class="activeTab === 'api-keys' ? 'bg-cyan-100 text-cyan-600 dark:bg-cyan-800/50 dark:text-cyan-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'"
                    class="p-1 rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                    </svg>
                </div>
                کلیدهای ارتباطی (API)
            </button>
        </div>

        <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data"
              class="pb-24" id="main-settings-form"
              x-show="activeTab !== 'api-keys'">
            @csrf
            <input type="hidden" name="active_tab" x-model="activeTab">

            <div class="w-full relative">

                <div x-show="activeTab === 'general'" x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4"
                     x-transition:enter-end="opacity-100 translate-y-0" class="space-y-8">
                    <div class="{{ $cardClass }}">
                        <div class="{{ $headerClass }}">
                            <div
                                class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-900/20 flex items-center justify-center text-indigo-600 dark:text-indigo-400">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-gray-900 dark:text-white">اطلاعات پایه</h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">نام و نشان تجاری سایت</p>
                            </div>
                        </div>
                        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="app_name" class="{{ $labelClass }}">عنوان سایت</label>
                                <input type="text" class="{{ $inputClass }}" id="app_name" name="app_name"
                                       value="{{ $settings['app_name'] ?? config('app.name') }}">
                            </div>

                            <div>
                                <label for="app_logo" class="{{ $labelClass }}">لوگو</label>
                                <div class="flex items-center gap-4">
                                    <div class="relative flex-1">
                                        <input type="file" class="hidden" id="app_logo" name="app_logo"
                                               accept="image/*"
                                               onchange="document.getElementById('logo-preview').src = window.URL.createObjectURL(this.files[0]); document.getElementById('logo-preview').classList.remove('hidden');">
                                        <label for="app_logo"
                                               class="flex items-center justify-center w-full px-4 py-2.5 border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-xl cursor-pointer hover:border-indigo-500 dark:hover:border-indigo-500 transition-colors bg-gray-50 dark:bg-gray-900/50 text-sm text-gray-500 dark:text-gray-400">
                                            <svg class="w-5 h-5 ml-2" fill="none" viewBox="0 0 24 24"
                                                 stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      stroke-width="2"
                                                      d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            انتخاب فایل...
                                        </label>
                                    </div>
                                    @php
                                        $appLogoVal = $settings['app_logo'] ?? null;
                                        $appLogoUrl = null;
                                        if (!empty($appLogoVal)) {
                                            $appLogoUrl = str_starts_with($appLogoVal, 'http')
                                                ? $appLogoVal
                                                : (str_starts_with($appLogoVal, 'storage/') || str_starts_with($appLogoVal, 'uploads/')
                                                    ? asset($appLogoVal)
                                                    : asset('storage/' . $appLogoVal));
                                        }
                                    @endphp
                                    @if($appLogoUrl)
                                        <div
                                            class="w-12 h-12 rounded-lg border border-gray-200 dark:border-gray-700 p-1 bg-white flex items-center justify-center">
                                            <img id="logo-preview" src="{{ $appLogoUrl }}"
                                                 alt="Logo"
                                                 class="max-w-full max-h-full object-contain">
                                        </div>
                                    @else
                                        <div
                                            class="w-12 h-12 rounded-lg border border-gray-200 dark:border-gray-700 p-1 bg-white flex items-center justify-center">
                                            <img id="logo-preview" src="" alt=""
                                                 class="max-w-full max-h-full object-contain hidden">
                                        </div>
                                    @endif
                                </div>
                                @error('app_logo')
                                <p class="text-xs text-rose-500 mt-1.5">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="md:col-span-2">
                                <label for="footer_text" class="{{ $labelClass }}">متن فوتر</label>
                                <input type="text" class="{{ $inputClass }}" id="footer_text" name="footer_text"
                                       value="{{ $settings['footer_text'] ?? '' }}">
                            </div>
                        </div>
                    </div>
                    <div class="{{ $cardClass }}">
                        <div class="{{ $headerClass }}">
                            <div
                                class="w-8 h-8 rounded-lg bg-rose-50 dark:bg-rose-900/20 flex items-center justify-center text-rose-600 dark:text-rose-400">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-gray-900 dark:text-white">شخصی‌سازی پالت
                                    رنگی</h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">رنگ اصلی قالبی که در بالا
                                    انتخاب
                                    کرده‌اید را تعیین کنید.</p>
                            </div>
                        </div>

                        <div class="p-6 bg-gray-50/30 dark:bg-gray-800/20">
                            @foreach($themeDefaults as $themeKey => $defaultColorName)
                                <div
                                    class="theme-color-panel {{ ($settings['app_theme'] ?? 'default') === $themeKey ? 'block animate-in fade-in duration-300' : 'hidden' }}"
                                    id="panel-color-{{ $themeKey }}">

                                    <div
                                        class="mb-4 flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 font-bold border-b border-gray-200 dark:border-gray-700 pb-3">
                                        انتخاب رنگ برای قالب: <span
                                            class="px-2 py-1 bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 text-indigo-600 dark:text-indigo-400 uppercase tracking-wider text-xs">{{ $themeKey }}</span>
                                    </div>

                                    <div class="flex flex-wrap gap-4">
                                        @foreach($tailwindColors as $colorName => $hex)
                                            @php
                                                $activeColor = $savedColors[$themeKey] ?? $defaultColorName;
                                                $isChecked = $activeColor === $colorName;
                                            @endphp
                                            <label class="cursor-pointer relative group"
                                                   title="{{ ucfirst($colorName) }}">
                                                <input type="radio" name="theme_colors[{{ $themeKey }}]"
                                                       value="{{ $colorName }}"
                                                       class="peer sr-only" {{ $isChecked ? 'checked' : '' }}>

                                                <div
                                                    class="w-10 h-10 rounded-full border-2 peer-checked:scale-110 peer-checked:ring-2 peer-checked:ring-offset-2 dark:peer-checked:ring-offset-gray-900 transition-all shadow-sm flex items-center justify-center"
                                                    style="background-color: {{ $hex }}; border-color: transparent; --tw-ring-color: {{ $hex }};">
                                                    <svg
                                                        class="w-5 h-5 text-white opacity-0 peer-checked:opacity-100 transition-opacity drop-shadow-md"
                                                        fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                              stroke-width="3"
                                                              d="M5 13l4 4L19 7"/>
                                                    </svg>
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach

                            <div
                                class="mt-6 bg-blue-50/50 border border-blue-100 dark:bg-blue-900/10 dark:border-blue-800/30 p-4 rounded-xl">
                                <p class="text-sm text-blue-700 dark:text-blue-400 leading-relaxed font-medium">
                                    <span class="font-bold">راهنما:</span> با انتخاب هر رنگ، تمام سیستم (شامل
                                    دکمه‌ها،
                                    پس‌زمینه‌ها، سایه‌ها، هاورها و متون) به صورت خودکار با طیف‌های استاندارد آن رنگ
                                    هماهنگ
                                    می‌شود. رنگ‌ها برای هر قالب به‌صورت مجزا ذخیره می‌شوند.
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- کارت ۳: تنظیمات سئو و موتورهای جستجو --}}
                    <div class="{{ $cardClass }}">
                        <div class="{{ $headerClass }}">
                            <div
                                class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 flex items-center justify-center text-emerald-600 dark:text-emerald-400">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-gray-900 dark:text-white">تنظیمات سئو و موتورهای
                                    جستجو (SEO & Indexing)</h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">کنترل خزش و نمایه‌سازی صفحات
                                    پنل و بخش عمومی وب‌سایت توسط موتورهای جستجو (Google و ...)</p>
                            </div>
                        </div>

                        <div class="p-6 space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                                {{-- تنظیم ۱: عدم ایندکس صفحات پنل --}}
                                @php
                                    $panelNoindex = !empty($settings['prevent_panel_indexing']) && ($settings['prevent_panel_indexing'] == '1' || $settings['prevent_panel_indexing'] === true);
                                @endphp
                                <div
                                    class="p-5 rounded-2xl border-2 transition-all duration-200 {{ $panelNoindex ? 'border-amber-500/40 bg-amber-50/20 dark:bg-amber-900/10 dark:border-amber-500/30' : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/60' }}">
                                    <div class="flex items-start justify-between gap-4">
                                        <div class="flex-1">
                                            <div class="flex items-center gap-2 mb-1">
                                                <span class="text-sm font-black text-gray-900 dark:text-white">عدم ایندکس صفحات پنل (Noindex Panel)</span>
                                                <span
                                                    class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ $panelNoindex ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400' }}">
                                                        {{ $panelNoindex ? 'فعال (مسدود شده)' : 'غیرفعال (آزاد)' }}
                                                    </span>
                                            </div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                                                با فعال‌سازی این گزینه، متاتگ‌های <code
                                                    class="px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-indigo-600 dark:text-indigo-400 font-sans text-[11px]"
                                                    dir="ltr">noindex, nofollow</code> و هدر امنیتی <code
                                                    class="px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-indigo-600 dark:text-indigo-400 font-sans text-[11px]"
                                                    dir="ltr">X-Robots-Tag</code> در تمامی صفحات پنل مدیریت، پنل کاربری
                                                و فرم‌های ورود اعمال می‌شود تا اطلاعات محرمانه در گوگل ایندکس نشود.
                                            </p>
                                        </div>
                                        <div class="shrink-0 pt-0.5">
                                            <label class="relative inline-flex items-center cursor-pointer">
                                                <input type="hidden" name="prevent_panel_indexing" value="0">
                                                <input type="checkbox" name="prevent_panel_indexing" value="1"
                                                       {{ $panelNoindex ? 'checked' : '' }}
                                                       class="sr-only peer">
                                                <div
                                                    class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-amber-500"></div>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                {{-- تنظیم ۲: عدم ایندکس صفحات عمومی سایت --}}
                                @php
                                    $publicNoindex = !empty($settings['prevent_public_indexing']) && ($settings['prevent_public_indexing'] == '1' || $settings['prevent_public_indexing'] === true);
                                @endphp
                                <div
                                    class="p-5 rounded-2xl border-2 transition-all duration-200 {{ $publicNoindex ? 'border-rose-500/40 bg-rose-50/20 dark:bg-rose-900/10 dark:border-rose-500/30' : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/60' }}">
                                    <div class="flex items-start justify-between gap-4">
                                        <div class="flex-1">
                                            <div class="flex items-center gap-2 mb-1">
                                                <span class="text-sm font-black text-gray-900 dark:text-white">عدم ایندکس صفحات عمومی سایت (Noindex Public)</span>
                                                <span
                                                    class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ $publicNoindex ? 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400' }}">
                                                        {{ $publicNoindex ? 'فعال (مسدود شده)' : 'غیرفعال (آزاد)' }}
                                                    </span>
                                            </div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                                                جلوگیری از خزش و نمایه‌سازی بخش عمومی سایت (لندینگ، فروشگاه، املاک،
                                                خدمات و مقالات) توسط موتورهای جستجو. مناسب برای زمان توسعه یا پیش از
                                                افتتاح و معرفی رسمی وب‌سایت.
                                            </p>
                                        </div>
                                        <div class="shrink-0 pt-0.5">
                                            <label class="relative inline-flex items-center cursor-pointer">
                                                <input type="hidden" name="prevent_public_indexing" value="0">
                                                <input type="checkbox" name="prevent_public_indexing" value="1"
                                                       {{ $publicNoindex ? 'checked' : '' }}
                                                       class="sr-only peer">
                                                <div
                                                    class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-rose-500"></div>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                            </div>

                            <div
                                class="bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60 p-4 rounded-xl flex items-start gap-3">
                                <svg class="w-5 h-5 text-indigo-500 dark:text-indigo-400 shrink-0 mt-0.5" fill="none"
                                     viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                                    <span class="font-bold text-gray-800 dark:text-gray-100">نکته فنی سئو:</span>
                                    دستورات عدم ایندکس با استفاده از استاندارد رسمی روبات‌ها (<code
                                        class="font-sans text-[11px] text-indigo-600 dark:text-indigo-300" dir="ltr">meta
                                        robots: noindex, nofollow, noarchive, nosnippet</code>) و هدر شبکه <code
                                        class="font-sans text-[11px] text-indigo-600 dark:text-indigo-300" dir="ltr">X-Robots-Tag</code>
                                    در لایوت‌ها و لایه سرور اعمال می‌شوند تا اطمینان حاصل شود که موتورهای جستجو صفحات
                                    مشخص‌شده را ایندکس نمی‌کنند.
                                </p>
                            </div>
                        </div>
                    </div>

                </div> {{-- پایان تب عمومی --}}

                {{-- تب قالب‌ها و ظاهر سامانه --}}
                <div x-show="activeTab === 'themes'" style="display: none;"
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4"
                     x-transition:enter-end="opacity-100 translate-y-0" class="space-y-8">

                    {{-- کارت ۱: پوسته پنل مدیریت CRM --}}
                    @if($isContentForgeActive)
                        <div class="{{ $cardClass }}">
                            <div class="{{ $headerClass }} justify-between">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-8 h-8 rounded-lg bg-purple-50 dark:bg-purple-900/20 flex items-center justify-center text-purple-600 dark:text-purple-400">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <h2 class="text-base font-bold text-gray-900 dark:text-white">اعمال پوسته پنل
                                            مدیریت CRM</h2>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">انتخاب و فعال‌سازی
                                            پوسته‌های ساخته‌شده برای پنل کاربری</p>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <button type="submit" formaction="{{ route('settings.theme.rebuild') }}"
                                            class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition-all flex items-center gap-1.5 cursor-pointer"
                                            title="پاکسازی خودکار کش لاراول و اجرای دستور npm run build جهت کامپایل استایل‌های جدید">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                        </svg>
                                        <span>بازسازی استایل‌ها و پاکسازی کش</span>
                                    </button>
                                    @if(\Illuminate\Support\Facades\Route::has('user.content.themes'))
                                        <a href="{{ route('user.content.themes') }}"
                                           class="px-3.5 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-xl text-xs font-bold shadow-xs transition-all shrink-0">
                                            ساخت و ویرایش پوسته‌ها ←
                                        </a>
                                    @endif
                                </div>
                            </div>

                            <div class="p-6 space-y-6">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label for="crm_theme_key" class="{{ $labelClass }}">پوسته فعال پنل CRM</label>
                                        <div class="select-wrapper relative">
                                            <select class="{{ $selectClass }} !pl-10" id="crm_theme_key"
                                                    name="crm_theme_key">
                                                @foreach($availableThemes as $tKey => $theme)
                                                    @continue(in_array(($theme['target'] ?? null), ['portal', 'web'], true))
                                                    <option
                                                        value="{{ $tKey }}" {{ ($crmThemeKey ?? 'default') === $tKey ? 'selected' : '' }}>
                                                        {{ $theme['name'] }} ({{ $tKey }})
                                                        @if(!empty($theme['total_overrides']))
                                                            — [{{ $theme['total_overrides'] }} فایل اورراید]
                                                        @endif
                                                    </option>
                                                @endforeach
                                            </select>
                                            <div
                                                class="pointer-events-none absolute inset-y-0 left-0 flex items-center px-3 text-gray-500 dark:text-gray-400">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"/>
                                                </svg>
                                            </div>
                                        </div>
                                        <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-1">این پوسته ظاهر
                                            داشبورد، سایدبار، فرم‌ها و صفحات داخلی CRM را کنترل می‌کند.</p>
                                    </div>

                                    <div>
                                        <label for="crm_enable_overrides" class="{{ $labelClass }}">وضعیت موتور بازنویسی
                                            (View Overrides)</label>
                                        <div class="select-wrapper relative">
                                            <select class="{{ $selectClass }} !pl-10" id="crm_enable_overrides"
                                                    name="crm_enable_overrides">
                                                <option
                                                    value="true" {{ ($crmEnableOverrides ?? 'true') === 'true' ? 'selected' : '' }}>
                                                    فعال (اعمال فایل‌های سفارشی پوسته منتخب)
                                                </option>
                                                <option
                                                    value="false" {{ ($crmEnableOverrides ?? 'true') === 'false' ? 'selected' : '' }}>
                                                    غیرفعال (بازگشت موقت به ظاهر استاندارد هسته)
                                                </option>
                                            </select>
                                            <div
                                                class="pointer-events-none absolute inset-y-0 left-0 flex items-center px-3 text-gray-500 dark:text-gray-400">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"/>
                                                </svg>
                                            </div>
                                        </div>
                                        <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-1">با غیرفعال کردن این
                                            گزینه، بلافاصله تمام صفحات به پیش‌فرض سیستم برمی‌گردند.</p>
                                    </div>
                                </div>

                                {{-- اطلاعات پوسته فعلی --}}
                                @php $selectedCrmMeta = $availableThemes[$crmThemeKey ?? 'default'] ?? null; @endphp
                                @if($selectedCrmMeta)
                                    <div
                                        class="p-4 rounded-xl bg-gray-50 dark:bg-gray-900/60 border border-gray-200/80 dark:border-gray-700/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-xs">
                                        <div class="space-y-1">
                                            <div
                                                class="font-bold text-gray-800 dark:text-gray-200 flex items-center gap-2">
                                                <span>مشخصات پوسته فعال: {{ $selectedCrmMeta['name'] }}</span>
                                                <span
                                                    class="px-2 py-0.5 rounded bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-300 font-mono text-[10px]">v{{ $selectedCrmMeta['version'] }}</span>
                                            </div>
                                            <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ $selectedCrmMeta['description'] }}
                                                — سازنده: {{ $selectedCrmMeta['author'] }}</p>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <span
                                                class="px-3 py-1.5 rounded-lg bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 font-bold {{ $selectedCrmMeta['total_overrides'] > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-500' }}">
                                                {{ $selectedCrmMeta['total_overrides'] }} فایل اورراید فعال
                                            </span>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    {{-- کارت ۲: پوسته وب‌سایت عمومی (صفحه اول و لندینگ) --}}
                    <div class="{{ $cardClass }}">
                        <div class="{{ $headerClass }}">
                            <div
                                class="w-8 h-8 rounded-lg bg-sky-50 dark:bg-sky-900/20 flex items-center justify-center text-sky-600 dark:text-sky-400">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-gray-900 dark:text-white">اعمال پوسته وب‌سایت
                                    عمومی</h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">تنظیم قالب صفحه اول سایت،
                                    لندینگ پیج و وبلاگ</p>
                            </div>
                        </div>

                        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="app_theme" class="{{ $labelClass }}">قالب اصلی وب‌سایت (Theme)</label>
                                <div class="select-wrapper relative">
                                    <select class="{{ $selectClass }} !pl-10" id="app_theme" name="app_theme"
                                            onchange="document.querySelectorAll('.theme-color-panel').forEach(p => p.classList.add('hidden')); const p = document.getElementById('panel-color-' + this.value); if(p) { p.classList.remove('hidden'); p.classList.add('block', 'animate-in', 'fade-in'); }">
                                        <option
                                            value="default" {{ ($settings['app_theme'] ?? 'default') == 'default' ? 'selected' : '' }}>
                                            پیش‌فرض (شرکتی/خدماتی)
                                        </option>
                                        <option
                                            value="booking" {{ ($settings['app_theme'] ?? '') == 'booking' ? 'selected' : '' }}>
                                            کلینیک درمانی و پزشکی (Booking)
                                        </option>
                                        <option
                                            value="market" {{ ($settings['app_theme'] ?? '') == 'market' ? 'selected' : '' }}>
                                            فروشگاهی (Market)
                                        </option>
                                        <option
                                            value="properties" {{ ($settings['app_theme'] ?? '') == 'properties' ? 'selected' : '' }}>
                                            املاک (Properties)
                                        </option>
                                        <option
                                            value="fieldservice" {{ ($settings['app_theme'] ?? '') == 'fieldservice' ? 'selected' : '' }}>
                                            خدمات میدانی و اعزام تکنسین (نصاب‌باشی)
                                        </option>
                                        @php
                                            $builtInWebThemes = ['default', 'booking', 'market', 'properties', 'fieldservice'];
                                            $customWebThemes = collect($availableThemes ?? [])->filter(
                                                fn ($t, $k) => !in_array($k, $builtInWebThemes, true) && ($t['target'] ?? null) === 'web'
                                            );
                                        @endphp
                                        @foreach($customWebThemes as $wtKey => $wtMeta)
                                            <option
                                                value="{{ $wtKey }}" {{ ($settings['app_theme'] ?? '') === $wtKey ? 'selected' : '' }}>
                                                {{ $wtMeta['name'] }} ({{ $wtKey }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <div
                                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center px-3 text-gray-500 dark:text-gray-400">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M8 9l4-4 4 4m0 6l-4 4-4-4"/>
                                        </svg>
                                    </div>
                                </div>
                                <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-1">مخصوص صفحه اول و لندینگ
                                    عمومی وب‌سایت.</p>
                            </div>

                            <div>
                                <label for="site_display_type" class="{{ $labelClass }}">نحوه نمایش صفحه اول
                                    سایت</label>
                                <div class="select-wrapper relative">
                                    <select class="{{ $selectClass }} !pl-10" id="site_display_type"
                                            name="site_display_type">
                                        <option
                                            value="landing" {{ ($settings['site_display_type'] ?? 'landing') == 'landing' ? 'selected' : '' }}>
                                            لندینگ پیج
                                        </option>
                                        <option
                                            value="theme" {{ ($settings['site_display_type'] ?? '') == 'theme' ? 'selected' : '' }}>
                                            صفحه اصلی تم
                                        </option>
                                        <option
                                            value="admin" {{ ($settings['site_display_type'] ?? '') == 'admin' ? 'selected' : '' }}>
                                            پنل مدیران
                                        </option>
                                    </select>
                                    <div
                                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center px-3 text-gray-500 dark:text-gray-400">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M8 9l4-4 4 4m0 6l-4 4-4-4"/>
                                        </svg>
                                    </div>
                                </div>
                                <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-1">نوع صفحه پیش‌فرض هنگام باز
                                    کردن آدرس اصلی سایت.</p>
                            </div>

                            @php
                                $portalThemes = collect($availableThemes ?? [])->filter(fn ($t) => ($t['target'] ?? null) === 'portal');
                                $selectedPortalTheme = $settings['client_portal_theme_key'] ?? ($portalThemes->has('client-portal') ? 'client-portal' : 'default');
                            @endphp
                            <div class="md:col-span-2">
                                <label for="client_portal_theme_key" class="{{ $labelClass }}">پوسته پورتال مشتریان (سمت
                                    کاربر نهایی)</label>
                                <div class="select-wrapper relative">
                                    <select class="{{ $selectClass }} !pl-10" id="client_portal_theme_key"
                                            name="client_portal_theme_key">
                                        <option
                                            value="default" {{ $selectedPortalTheme === 'default' ? 'selected' : '' }}>
                                            پیش‌فرض سیستم (default)
                                        </option>
                                        @foreach($portalThemes as $ptKey => $ptMeta)
                                            <option
                                                value="{{ $ptKey }}" {{ $selectedPortalTheme === $ptKey ? 'selected' : '' }}>
                                                {{ $ptMeta['name'] }} ({{ $ptKey }})
                                                @if(!empty($ptMeta['total_overrides']))
                                                    — [{{ $ptMeta['total_overrides'] }} فایل اورراید]
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    <div
                                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center px-3 text-gray-500 dark:text-gray-400">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M8 9l4-4 4 4m0 6l-4 4-4-4"/>
                                        </svg>
                                    </div>
                                </div>
                                <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-1">قالب اختصاصی پنل پورتال
                                    مشتریان (/portal) بدون تداخل با پوسته پنل مدیریت CRM.</p>
                            </div>

                            @if($isContentForgeActive && $contentEntities->isNotEmpty())
                                <div>
                                    <label for="content_entity_id" class="{{ $labelClass }}">موجودیت قالب اختصاصی
                                        (چند‌کسب‌وکاری)</label>
                                    <div class="select-wrapper relative">
                                        <select class="{{ $selectClass }} !pl-10" id="content_entity_id"
                                                name="content_entity_id">
                                            <option value="">-- غیرفعال (استفاده از قالب سیستم) --</option>
                                            @foreach($contentEntities as $entity)
                                                <option
                                                    value="{{ $entity->id }}" {{ ($settings['content_entity_id'] ?? '') == $entity->id ? 'selected' : '' }}>
                                                    {{ $entity->name }}
                                                    ({{ $entity->theme_key ? 'تم: ' . $entity->theme_key : 'بدون تم' }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <div
                                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center px-3 text-gray-500 dark:text-gray-400">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M8 9l4-4 4 4m0 6l-4 4-4-4"/>
                                            </svg>
                                        </div>
                                    </div>
                                    <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-1">مخصوص وبلاگ و پورتال
                                        عمومی چندکسب‌وکاری.</p>
                                </div>
                            @endif
                        </div>
                    </div>

                </div> {{-- پایان تب قالب‌ها و ظاهر سامانه --}}

                {{-- تب اطلاعات هویتی --}}
                <div x-show="activeTab === 'identity'" style="display: none;"
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4"
                     x-transition:enter-end="opacity-100 translate-y-0" class="space-y-8">
                    <div class="{{ $cardClass }}">
                        <div class="{{ $headerClass }}">
                            <div
                                class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-900/20 flex items-center justify-center text-amber-600 dark:text-amber-400">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h3"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-gray-900 dark:text-white">اطلاعات هویتی شخص
                                    حقیقی / حقوقی</h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">این اطلاعات برای صدور
                                    فاکتورهای رسمی و قراردادها استفاده می‌شود.</p>
                            </div>
                        </div>
                        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">

                            <div class="md:col-span-2">
                                <label for="identity_name" class="{{ $labelClass }}">نام شخص حقیقی / حقوقی</label>
                                <input type="text" class="{{ $inputClass }}" id="identity_name" name="identity_name"
                                       value="{{ $settings['identity_name'] ?? '' }}"
                                       placeholder="مثال:اژانس خلاقیت وردی / محمد حسین وردی">
                            </div>

                            <div>
                                <label for="identity_national_id" class="{{ $labelClass }}">شناسه ملی / کد
                                    ملی</label>
                                <input type="text" class="{{ $inputClass }} dir-ltr text-left"
                                       id="identity_national_id" name="identity_national_id"
                                       value="{{ $settings['identity_national_id'] ?? '' }}"
                                       placeholder="1010XXXXXXX">
                            </div>

                            <div>
                                <label for="identity_economic_code" class="{{ $labelClass }}">کد اقتصادی</label>
                                <input type="text" class="{{ $inputClass }} dir-ltr text-left"
                                       id="identity_economic_code" name="identity_economic_code"
                                       value="{{ $settings['identity_economic_code'] ?? '' }}"
                                       placeholder="4111XXXXXXXX">
                            </div>

                            <div>
                                <label for="identity_registration_number" class="{{ $labelClass }}">شماره
                                    ثبت</label>
                                <input type="text" class="{{ $inputClass }} dir-ltr text-left"
                                       id="identity_registration_number" name="identity_registration_number"
                                       value="{{ $settings['identity_registration_number'] ?? '' }}"
                                       placeholder="123456">
                            </div>

                            <div>
                                <label for="identity_phone_fax" class="{{ $labelClass }}">تلفن / نمابر (فکس)</label>
                                <input type="text" class="{{ $inputClass }} dir-ltr text-left"
                                       id="identity_phone_fax" name="identity_phone_fax"
                                       value="{{ $settings['identity_phone_fax'] ?? '' }}"
                                       placeholder="021-XXXXXXXX">
                            </div>

                            <div class="md:col-span-2">
                                <label for="identity_full_address" class="{{ $labelClass }}">نشانی کامل</label>
                                <textarea class="{{ $inputClass }}" id="identity_full_address"
                                          name="identity_full_address" rows="3"
                                          placeholder="استان، شهر، خیابان، کوچه، پلاک، واحد">{{ $settings['identity_full_address'] ?? '' }}</textarea>
                                <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-1">نشانی دقیق پستی برای
                                    درج در سربرگ‌ها و فاکتورهای رسمی.</p>
                            </div>

                            <div class="md:col-span-2 mt-2 pt-6 border-t border-gray-100 dark:border-gray-700">
                                <label for="identity_seal_signature" class="{{ $labelClass }}">تصویر مهر و امضای
                                    مجاز</label>
                                <div class="flex items-center gap-4">
                                    <div class="relative flex-1">
                                        <input type="file" class="hidden" id="identity_seal_signature"
                                               name="identity_seal_signature"
                                               accept="image/*"
                                               onchange="document.getElementById('seal-preview').src = window.URL.createObjectURL(this.files[0]); document.getElementById('seal-preview').classList.remove('hidden');">
                                        <label for="identity_seal_signature"
                                               class="flex items-center justify-center w-full px-4 py-2.5 border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-xl cursor-pointer hover:border-amber-500 dark:hover:border-amber-500 transition-colors bg-gray-50 dark:bg-gray-900/50 text-sm text-gray-500 dark:text-gray-400">
                                            <svg class="w-5 h-5 ml-2" fill="none" viewBox="0 0 24 24"
                                                 stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      stroke-width="2"
                                                      d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            انتخاب فایل تصویر...
                                        </label>
                                    </div>
                                    @php
                                        $sealVal = $settings['identity_seal_signature'] ?? null;
                                        $sealUrl = null;
                                        if (!empty($sealVal)) {
                                            $sealUrl = str_starts_with($sealVal, 'http')
                                                ? $sealVal
                                                : (str_starts_with($sealVal, 'storage/') || str_starts_with($sealVal, 'uploads/')
                                                    ? asset($sealVal)
                                                    : asset('storage/' . $sealVal));
                                        }
                                    @endphp
                                    @if($sealUrl)
                                        <div
                                            class="w-16 h-16 rounded-lg border border-gray-200 dark:border-gray-700 p-1.5 bg-white flex items-center justify-center shrink-0">
                                            <img id="seal-preview"
                                                 src="{{ $sealUrl }}"
                                                 alt="مهر و امضا"
                                                 class="max-w-full max-h-full object-contain">
                                        </div>
                                    @else
                                        <div
                                            class="w-16 h-16 rounded-lg border border-gray-200 dark:border-gray-700 p-1.5 bg-white flex items-center justify-center shrink-0">
                                            <img id="seal-preview" src="" alt=""
                                                 class="max-w-full max-h-full object-contain hidden">
                                        </div>
                                    @endif
                                </div>
                                @error('identity_seal_signature')
                                <p class="text-xs text-rose-500 mt-1.5">{{ $message }}</p>
                                @enderror
                                <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-2">تصویر مهر و امضا با
                                    پس‌زمینه شفاف (PNG) پیشنهاد می‌شود. این تصویر در انتهای فاکتورها قابل چاپ خواهد
                                    بود.</p>
                            </div>

                        </div>
                    </div>
                </div>
                {{-- پایان تب اطلاعات هویتی --}}

                {{-- تب ارتباطات --}}
                <div x-show="activeTab === 'contact'" style="display: none;"
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4"
                     x-transition:enter-end="opacity-100 translate-y-0" class="space-y-8">
                    <div class="{{ $cardClass }}">
                        <div class="{{ $headerClass }}">
                            <div
                                class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 flex items-center justify-center text-emerald-600 dark:text-emerald-400">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-gray-900 dark:text-white">اطلاعات تماس</h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">راه‌های ارتباطی نمایش
                                    داده شده در
                                    سایت</p>
                            </div>
                        </div>
                        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="contact_email" class="{{ $labelClass }}">ایمیل تماس</label>
                                <input type="email" class="{{ $inputClass }} dir-ltr text-left" id="contact_email"
                                       name="contact_email" value="{{ $settings['contact_email'] ?? '' }}">
                            </div>

                            <div>
                                <label for="contact_phone" class="{{ $labelClass }}">شماره تماس</label>
                                <input type="text" class="{{ $inputClass }} dir-ltr text-left" id="contact_phone"
                                       name="contact_phone" value="{{ $settings['contact_phone'] ?? '' }}">
                            </div>

                            <div class="md:col-span-2">
                                <label for="address" class="{{ $labelClass }}">آدرس</label>
                                <textarea class="{{ $inputClass }}" id="address" name="address"
                                          rows="3">{{ $settings['address'] ?? '' }}</textarea>
                            </div>
                        </div>
                    </div>

                </div>

                <div x-show="activeTab === 'registration'" style="display: none;"
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4"
                     x-transition:enter-end="opacity-100 translate-y-0" class="space-y-8">

                    <div class="{{ $cardClass }}" x-data="{
                            channel: '{{ $authChannel }}',
                            smsEnabled: {{ ($settings['auth_sms_enabled'] ?? '0') === '1' ? 'true' : 'false' }},
                            passwordEnabled: {{ ($settings['auth_password_enabled'] ?? '1') === '1' ? 'true' : 'false' }},
                            priorityMethod: '{{ $settings['auth_priority_method'] ?? 'password' }}'
                        }">
                        <div class="{{ $headerClass }}">
                            <div
                                class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center text-indigo-600 dark:text-indigo-400">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-gray-900 dark:text-white">تنظیمات ورود و احراز
                                    هویت</h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">روش مرحله اول ورود و ثبت‌نام
                                    (موبایل یا ایمیل)، ورود پیامکی (OTP)، ورود با رمز عبور و اولویت روش‌ها</p>
                            </div>
                        </div>
                        <div class="p-6 space-y-6">
                            <div
                                class="p-4 rounded-xl border border-indigo-100 dark:border-indigo-900/40 bg-indigo-50/40 dark:bg-indigo-900/10">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                                    <div>
                                        <label for="auth_channel" class="{{ $labelClass }}">روش ورود و ثبت‌نام
                                            (مرحله اول)</label>
                                        <div class="select-wrapper relative">
                                            <select name="auth_channel" id="auth_channel" x-model="channel"
                                                    @change="if (channel !== 'mobile') { passwordEnabled = true }"
                                                    class="{{ $selectClass }} !pl-10">
                                                <option
                                                    value="mobile" {{ $authChannel === 'mobile' ? 'selected' : '' }}>
                                                    شماره موبایل (پیش‌فرض)
                                                </option>
                                                <option
                                                    value="email" {{ $authChannel === 'email' ? 'selected' : '' }}>
                                                    ایمیل
                                                </option>
                                                <option
                                                    value="both" {{ $authChannel === 'both' ? 'selected' : '' }}>
                                                    هر دو (موبایل و ایمیل)
                                                </option>
                                            </select>
                                            <div
                                                class="pointer-events-none absolute inset-y-0 left-0 flex items-center px-3 text-gray-500 dark:text-gray-400">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"/>
                                                </svg>
                                            </div>
                                        </div>
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                                        این تنظیم فقط برای همین سامانه اعمال می‌شود و پیش‌فرض همه سامانه‌ها و
                                        مستاجرها «شماره موبایل» است (هر مستأجر تنظیم مستقل خودش را دارد). در حالت
                                        موبایل، مرحله اول فقط شماره موبایل است و ورود با رمز عبور یا کد پیامکی
                                        (بر اساس تنظیمات زیر) انجام می‌شود. در حالت ایمیل، مرحله اول فقط ایمیل است و
                                        ورود و ثبت‌نام تنها با ایمیل و رمز عبور انجام می‌شود؛ کد پیامکی و انتخاب
                                        بین رمز/OTP وجود ندارد. در حالت «هر دو»، هم ایمیل و هم شماره موبایل در
                                        همان مرحله اول پذیرفته می‌شوند.
                                    </p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6" x-show="channel !== 'email'">
                                <div
                                    class="p-4 rounded-xl border border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/40">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <span class="block text-sm font-bold text-gray-800 dark:text-gray-200">فعال‌سازی ورود با پیامک (OTP)</span>
                                            <span class="block text-xs text-gray-500 dark:text-gray-400 mt-1">ارسال کد یکبار مصرف به شماره موبایل کاربر جهت ورود به سیستم</span>
                                        </div>
                                        <label class="relative inline-flex items-center cursor-pointer">
                                            <input type="checkbox" name="auth_sms_enabled" value="1"
                                                   x-model="smsEnabled" class="sr-only peer">
                                            <div
                                                class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-indigo-600"></div>
                                        </label>
                                    </div>
                                </div>

                                <div
                                    class="p-4 rounded-xl border border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/40">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <span class="block text-sm font-bold text-gray-800 dark:text-gray-200">فعال بودن ورود با رمز عبور</span>
                                            <span class="block text-xs text-gray-500 dark:text-gray-400 mt-1"
                                                  x-show="smsEnabled">امکان ورود با رمز عبور برای ایمیل و شماره موبایل؛ اگر پیامک هم فعال باشد، کاربر هنگام ورود با موبایل بین رمز عبور و کد پیامکی انتخاب می‌کند</span>
                                            <span class="block text-xs text-amber-600 dark:text-amber-400 mt-1"
                                                  x-show="!smsEnabled">به دلیل غیرفعال بودن ورود پیامکی، ورود با رمز عبور الزامی و فعال است</span>
                                        </div>
                                        <label class="relative inline-flex items-center"
                                               :class="(smsEnabled && channel === 'mobile') ? 'cursor-pointer' : 'opacity-60 cursor-not-allowed'">                                            <input type="checkbox" name="auth_password_enabled" value="1"
                                                   x-model="passwordEnabled" :disabled="!smsEnabled || channel !== 'mobile'"
                                                   class="sr-only peer">
                                            <div
                                                class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-indigo-600"></div>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <p x-show="channel === 'email'" x-cloak
                               class="text-xs leading-relaxed text-gray-600 dark:text-gray-300">
                                در حالت «ایمیل»، ورود و ثبت‌نام فقط با ایمیل و رمز عبور انجام می‌شود و رمز عبور
                                الزاماً فعال است؛ کد پیامکی (OTP) و انتخاب بین رمز و OTP وجود ندارد.
                            </p>

                            <p x-show="channel === 'both'" x-cloak
                               class="text-xs leading-relaxed text-gray-600 dark:text-gray-300">
                                در حالت «هر دو»، هم ایمیل و هم شماره موبایل در مرحله اول پذیرفته می‌شوند؛ ایمیل با
                                رمز عبور و شماره موبایل با رمز عبور یا کد پیامکی (بر اساس تنظیمات زیر) وارد می‌شود.
                                ورود با ایمیل به رمز عبور نیاز دارد، بنابراین رمز عبور الزاماً فعال است.
                            </p>

                            <div x-show="channel !== 'email' && smsEnabled" x-transition
                                 class="space-y-6 pt-4 border-t border-gray-100 dark:border-gray-700">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div x-show="passwordEnabled">
                                        <label for="auth_priority_method" class="{{ $labelClass }}">اولویت روش
                                            ورود</label>
                                        <div class="select-wrapper relative">
                                            <select name="auth_priority_method" id="auth_priority_method"
                                                    class="{{ $selectClass }} !pl-10">
                                                <option
                                                    value="sms" {{ ($settings['auth_priority_method'] ?? 'password') === 'sms' ? 'selected' : '' }}>
                                                    ورود پیامکی (OTP) - پیش‌فرض
                                                </option>
                                                <option
                                                    value="password" {{ ($settings['auth_priority_method'] ?? 'password') === 'password' ? 'selected' : '' }}>
                                                    رمز عبور - پیش‌فرض
                                                </option>
                                            </select>
                                            <div
                                                class="pointer-events-none absolute inset-y-0 left-0 flex items-center px-3 text-gray-500 dark:text-gray-400">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"/>
                                                </svg>
                                            </div>
                                        </div>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1.5">روش پیشنهادی هنگام ورود با شماره موبایل در حالتی که هر دو روش فعال است؛ دکمه این روش در مرحله انتخاب برجسته می‌شود.</p>
                                    </div>

                                    <div>
                                        <label for="auth_otp_ttl" class="{{ $labelClass }}">اعتبار کد یکبار مصرف
                                            (دقیقه)</label>
                                        <input type="number" min="1" max="30" name="auth_otp_ttl" id="auth_otp_ttl"
                                               value="{{ $settings['auth_otp_ttl'] ?? '5' }}"
                                               class="{{ $inputClass }} dir-ltr text-left">
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1.5">مدت زمانی که کد پیامک
                                            شده معتبر است (پیش‌فرض: ۵ دقیقه).</p>
                                    </div>

                                    <div>
                                        <label for="auth_otp_resend_interval" class="{{ $labelClass }}">فاصله ارسال مجدد
                                            (ثانیه)</label>
                                        <input type="number" min="15" max="300" name="auth_otp_resend_interval"
                                               id="auth_otp_resend_interval"
                                               value="{{ $settings['auth_otp_resend_interval'] ?? '60' }}"
                                               class="{{ $inputClass }} dir-ltr text-left">
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1.5">مدت انتظار تا امکان
                                            درخواست مجدد پیامک (پیش‌فرض: ۶۰ ثانیه).</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label for="auth_sms_pattern" class="{{ $labelClass }}">شناسه پترن پیامک ورود
                                            (اختیاری)</label>
                                        <input type="text" name="auth_sms_pattern" id="auth_sms_pattern"
                                               value="{{ $settings['auth_sms_pattern'] ?? '' }}"
                                               placeholder="مثال: otp_code یا کد عددی پترن در پنل پیامک"
                                               class="{{ $inputClass }} dir-ltr text-left">
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1.5">در صورت استفاده از
                                            وب‌سرویس‌های خدماتی/پترنی، شناسه قالب را وارد کنید.</p>
                                    </div>

                                    <div>
                                        <label for="auth_otp_length" class="{{ $labelClass }}">تعداد ارقام کد
                                            تایید</label>
                                        <div class="select-wrapper relative">
                                            <select name="auth_otp_length" id="auth_otp_length"
                                                    class="{{ $selectClass }} !pl-10">
                                                <option
                                                    value="4" {{ ($settings['auth_otp_length'] ?? '6') == '4' ? 'selected' : '' }}>
                                                    ۴ رقم
                                                </option>
                                                <option
                                                    value="5" {{ ($settings['auth_otp_length'] ?? '6') == '5' ? 'selected' : '' }}>
                                                    ۵ رقم (استاندارد)
                                                </option>
                                                <option
                                                    value="6" {{ ($settings['auth_otp_length'] ?? '6') == '6' ? 'selected' : '' }}>
                                                    ۶ رقم
                                                </option>
                                            </select>
                                            <div
                                                class="pointer-events-none absolute inset-y-0 left-0 flex items-center px-3 text-gray-500 dark:text-gray-400">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"/>
                                                </svg>
                                            </div>
                                        </div>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1.5">تعداد ارقام کد ارسالی
                                            به تلفن همراه کاربر.</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label for="auth_otp_max_attempts" class="{{ $labelClass }}">حداکثر تلاش غلط
                                            برای هر کد</label>
                                        <input type="number" min="1" max="10" name="auth_otp_max_attempts"
                                               id="auth_otp_max_attempts"
                                               value="{{ $settings['auth_otp_max_attempts'] ?? '5' }}"
                                               class="{{ $inputClass }} dir-ltr text-left">
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1.5">بعد از این تعداد تلاش
                                            غلط، کد باطل می‌شود (پیش‌فرض: ۵).</p>
                                    </div>

                                    <div>
                                        <label for="auth_otp_max_per_phone_hour" class="{{ $labelClass }}">سقف ارسال کد
                                            برای هر شماره در ساعت</label>
                                        <input type="number" min="1" max="50" name="auth_otp_max_per_phone_hour"
                                               id="auth_otp_max_per_phone_hour"
                                               value="{{ $settings['auth_otp_max_per_phone_hour'] ?? '5' }}"
                                               class="{{ $inputClass }} dir-ltr text-left">
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1.5">حداکثر تعداد پیامک به
                                            یک شماره در هر ساعت (پیش‌فرض: ۵).</p>
                                    </div>

                                    <div>
                                        <label for="auth_otp_max_per_ip_hour" class="{{ $labelClass }}">سقف ارسال کد
                                            برای هر IP در ساعت</label>
                                        <input type="number" min="1" max="500" name="auth_otp_max_per_ip_hour"
                                               id="auth_otp_max_per_ip_hour"
                                               value="{{ $settings['auth_otp_max_per_ip_hour'] ?? '30' }}"
                                               class="{{ $inputClass }} dir-ltr text-left">
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1.5">حداکثر تعداد پیامک از
                                            یک IP در هر ساعت (پیش‌فرض: ۳۰).</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="{{ $cardClass }}">
                        <div class="{{ $headerClass }}">
                            <div
                                class="w-8 h-8 rounded-lg bg-sky-50 dark:bg-sky-900/20 flex items-center justify-center text-sky-600 dark:text-sky-400">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-gray-900 dark:text-white">تنظیمات ثبت نام</h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">پیکربندی فرم‌های ثبت‌نام
                                    برای نقش‌های
                                    مختلف</p>
                            </div>
                        </div>
                        <div class="p-6 space-y-6">
                            @php
                                $roles = $allRoles;
                                $registrationSettings = $settings['registration'] ?? [];
                                $directWorkspaceEnabled = ($settings['registration_direct_workspace'] ?? '0') === '1';
                            @endphp

                            <div
                                class="p-4 rounded-xl border border-sky-100 dark:border-sky-900/40 bg-sky-50/50 dark:bg-sky-900/10">
                                <h3 class="font-bold text-gray-800 dark:text-gray-200 mb-1">ثبت‌نام مستقیم سرویس
                                    چندمستاجری (OTP)</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">
                                    وقتی فعال باشد، کاربر جدید با شماره موبایل و کد تایید ثبت‌نام می‌کند، سامانه اختصاصی
                                    او ساخته می‌شود و در همان سامانه نقش «ادمین» می‌گیرد. هیچ نقش دیگری لازم نیست.
                                </p>
                                <div class="max-w-xs">
                                    <label for="registration_direct_workspace" class="{{ $labelClass }}">وضعیت</label>
                                    <div class="select-wrapper relative">
                                        <select name="registration_direct_workspace" id="registration_direct_workspace"
                                                class="{{ $selectClass }} !pl-10">
                                            <option value="0" @if(!$directWorkspaceEnabled) selected @endif>غیرفعال
                                            </option>
                                            <option value="1" @if($directWorkspaceEnabled) selected @endif>فعال</option>
                                        </select>
                                        <div
                                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center px-3 text-gray-500 dark:text-gray-400">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M8 9l4-4 4 4m0 6l-4 4-4-4"/>
                                            </svg>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            @if($publicRoles->isEmpty())
                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                    هیچ نقش قابل ثبت‌نام عمومی تعریف نشده است. برای ثبت‌نام مستقیم چندمستاجری به نقشی
                                    نیاز نیست و فقط کلید بالا کافی است.
                                </p>
                            @endif
                            @foreach($publicRoles as $role)
                                <div
                                    class="p-4 rounded-xl border border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/50">
                                    <h3 class="font-bold text-gray-800 dark:text-gray-200 mb-4">{{ $role->name }}</h3>
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                        <div>
                                            <label for="registration_{{ $role->id }}_enabled"
                                                   class="{{ $labelClass }}">وضعیت
                                                ثبت نام</label>
                                            <div class="select-wrapper relative">
                                                <select name="registration[{{ $role->id }}][enabled]"
                                                        id="registration_{{ $role->id }}_enabled"
                                                        class="{{ $selectClass }} !pl-10">
                                                    <option value="0"
                                                            @if(($registrationSettings[$role->id]['enabled'] ?? '0') !== '1') selected @endif>
                                                        غیرفعال
                                                    </option>
                                                    <option value="1"
                                                            @if(($registrationSettings[$role->id]['enabled'] ?? '0') === '1') selected @endif>
                                                        فعال
                                                    </option>
                                                </select>
                                                <div
                                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center px-3 text-gray-500 dark:text-gray-400">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                                         stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                              stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"/>
                                                    </svg>
                                                </div>
                                            </div>
                                        </div>
                                        <div>
                                            <label for="registration_{{ $role->id }}_approval"
                                                   class="{{ $labelClass }}">نوع
                                                تایید</label>
                                            <div class="select-wrapper relative">
                                                <select name="registration[{{ $role->id }}][approval]"
                                                        id="registration_{{ $role->id }}_approval"
                                                        class="{{ $selectClass }} !pl-10">
                                                    <option value="manual"
                                                            @if(($registrationSettings[$role->id]['approval'] ?? 'manual') == 'manual') selected @endif>
                                                        تایید دستی
                                                    </option>
                                                    <option value="automatic"
                                                            @if(($registrationSettings[$role->id]['approval'] ?? 'manual') == 'automatic') selected @endif>
                                                        تایید خودکار
                                                    </option>
                                                </select>
                                                <div
                                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center px-3 text-gray-500 dark:text-gray-400">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                                         stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                              stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4"/>
                                                    </svg>
                                                </div>
                                            </div>
                                        </div>
                                        <div>
                                            <label for="registration_{{ $role->id }}_approvers"
                                                   class="{{ $labelClass }}">نقش‌های
                                                تایید کننده</label>
                                            <select multiple name="registration[{{ $role->id }}][approvers][]"
                                                    id="registration_{{ $role->id }}_approvers"
                                                    class="{{ $inputClass }}">
                                                @foreach($roles as $approverRole)
                                                    <option value="{{ $approverRole->id }}"
                                                            @if(in_array($approverRole->id, $registrationSettings[$role->id]['approvers'] ?? [])) selected @endif>
                                                        {{ $approverRole->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                </div>

                <div x-show="activeTab === 'ai'" style="display: none;"
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4"
                     x-transition:enter-end="opacity-100 translate-y-0" class="space-y-8">
                    <div class="{{ $cardClass }}">
                        <div class="{{ $headerClass }}">
                            <div
                                class="w-8 h-8 rounded-lg bg-purple-50 dark:bg-purple-900/20 flex items-center justify-center text-purple-600 dark:text-purple-400">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                                </svg>
                            </div>
                            <div>
                                <div class="flex items-center justify-between w-full">
                                    <div>
                                        <h2 class="text-base font-bold text-gray-900 dark:text-white">تنظیمات هوش
                                            مصنوعی</h2>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">پیکربندی اتصال به
                                            سرویس‌های
                                            هوش مصنوعی (GapGPT)</p>
                                    </div>
                                    <a href="{{ route('settings.gapgpt-logs.index') }}"
                                       class="text-xs font-medium text-purple-600 hover:text-purple-700 dark:text-purple-400 dark:hover:text-purple-300 flex items-center gap-1">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        مشاهده تاریخچه درخواست‌ها
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="md:col-span-2">
                                <label for="gapgpt_api_key" class="{{ $labelClass }}">کلید دسترسی (API Key)</label>
                                <input type="password" class="{{ $inputClass }} dir-ltr text-left"
                                       id="gapgpt_api_key"
                                       name="gapgpt_api_key" value="{{ $settings['gapgpt_api_key'] ?? '' }}"
                                       placeholder="sk-...">
                                <p class="text-xs text-gray-500 mt-1">کلید API دریافتی از پنل GapGPT را اینجا وارد
                                    کنید.</p>
                            </div>

                            <div class="md:col-span-2">
                                <label for="gapgpt_base_url" class="{{ $labelClass }}">آدرس پایه (Base URL)</label>
                                <input type="text" class="{{ $inputClass }} dir-ltr text-left" id="gapgpt_base_url"
                                       name="gapgpt_base_url"
                                       value="{{ $settings['gapgpt_base_url'] ?? 'https://api.gapgpt.app' }}"
                                       placeholder="https://api.gapgpt.app">
                                <p class="text-xs text-gray-500 mt-1">در صورت نیاز به تغییر آدرس پیش‌فرض API، آن را
                                    اینجا وارد
                                    کنید.</p>
                            </div>

                            <div>
                                <label for="gapgpt_default_model" class="{{ $labelClass }}">مدل پیش‌فرض</label>
                                <input type="text" class="{{ $inputClass }} dir-ltr text-left"
                                       id="gapgpt_default_model"
                                       name="gapgpt_default_model"
                                       value="{{ $settings['gapgpt_default_model'] ?? 'gpt-4o-mini' }}"
                                       placeholder="gpt-4o-mini">
                                <p class="text-xs text-gray-500 mt-1">مدل زبانی پیش‌فرض برای درخواست‌ها (مثلاً
                                    gpt-4o-mini یا
                                    gpt-4).</p>
                            </div>

                            <div>
                                <label for="gapgpt_timeout" class="{{ $labelClass }}">تایم‌اوت (ثانیه)</label>
                                <input type="number" class="{{ $inputClass }} dir-ltr text-left" id="gapgpt_timeout"
                                       name="gapgpt_timeout" value="{{ $settings['gapgpt_timeout'] ?? '30' }}"
                                       placeholder="30">
                                <p class="text-xs text-gray-500 mt-1">حداکثر زمان انتظار برای پاسخ (به ثانیه).</p>
                            </div>

                            <div class="md:col-span-2 flex items-center justify-end pt-2">
                                <button type="button" id="test-ai-connection-btn"
                                        class="px-4 py-2 rounded-xl bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-medium hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors flex items-center gap-2 text-sm shadow-sm">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                    </svg>
                                    تست اتصال
                                </button>
                            </div>

                            <div id="test-result" class="md:col-span-2 hidden"></div>
                        </div>
                    </div>

                </div>

                <div x-show="activeTab === 'payment'" style="display: none;"
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4"
                     x-transition:enter-end="opacity-100 translate-y-0" class="space-y-8">
                    @include('settings::partials.payment_settings')
                </div>

                @include('settings::partials.widget_settings')
                <div x-show="activeTab === 'menu-manager'" style="display: none;"
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4"
                     x-transition:enter-end="opacity-100 translate-y-0" class="space-y-8">
                    @include('settings::partials.menu-manager')
                </div>

            </div>

            <div x-show="activeTab !== 'menu-manager'" class="sticky bottom-4 z-40 flex justify-end mt-8">
                <div
                    class="bg-white/80 dark:bg-gray-800/80 backdrop-blur-md p-2 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-xl">
                    <button type="submit"
                            class="px-8 py-3 rounded-xl bg-indigo-600 text-white font-bold shadow-lg shadow-indigo-500/30 hover:bg-indigo-700 hover:shadow-indigo-500/50 hover:-translate-y-0.5 transition-all transform active:scale-95 flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        ذخیره تنظیمات
                    </button>
                </div>
            </div>
        </form>

        <div x-show="activeTab === 'api-keys'" style="display: none;"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-4"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="pb-24">
            @include('settings::api-keys.index')
        </div>

        <form id="test-payment-form" action="{{ route('settings.payment.request') }}" method="POST" class="hidden">
            @csrf
            <input type="hidden" name="gateway" id="test-gateway-input" value="">
            <input type="hidden" name="amount" value="1000">
            <input type="hidden" name="description" value="تست پرداخت">
        </form>
    </div>

    @include('settings::partials.payment_scripts')
@endsection
