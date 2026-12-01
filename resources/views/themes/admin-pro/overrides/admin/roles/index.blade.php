@extends('layouts.user')

@php
    $title = 'مدیریت نقش‌ها و دسترسی‌ها';
    $createRoute = isset($createRoute) ? route($createRoute) : (Route::has('admin.roles.create') ? route('admin.roles.create') : '#');
@endphp

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8">
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all space-y-3 sm:space-y-4">
            <x-ui.breadcrumb :items="[['label' => 'مدیریت نقش‌ها و دسترسی‌ها']]" />

            <div class="flex items-center justify-between gap-2.5 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5 sm:w-5.5 sm:h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate">
                            مدیریت نقش‌ها و دسترسی‌ها
                        </h1>
                        <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400 mt-1">
                            تعریف نقش‌های سازمانی، تنظیم مجوزها و مدیریت ویجت‌های پیشخوان.
                        </p>
                    </div>
                </div>

                @if(!empty($isTenantContext) || auth()->user()->can('roles.create'))
                    <a href="{{ $createRoute }}"
                       title="افزودن نقش جدید"
                       aria-label="افزودن نقش جدید"
                       class="inline-flex items-center justify-center gap-2 w-9 h-9 sm:w-auto sm:h-auto sm:px-4 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs sm:text-sm shadow-xs transition-all shrink-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span class="hidden sm:inline">افزودن نقش جدید</span>
                    </a>
                @endif
            </div>
        </header>
        @if(session('success'))
            <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز" :dismissible="true">
                {{ session('success') }}
            </x-ui.alert>
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" title="بروز خطا" :dismissible="true">
                {{ session('error') }}
            </x-ui.alert>
        @endif
        <div
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/80 shadow-xs overflow-hidden">
            @if(count($roles) === 0)
                <div class="p-8">
                    <x-ui.empty-state
                        title="هیچ نقشی در سیستم ثبت نشده است"
                        description="برای دسته‌بندی کاربران و اعطای دسترسی‌های لازم، ابتدا یک نقش ایجاد نمایید."
                        action-label="ایجاد اولین نقش"
                        :action-url="$createRoute"
                    />
                </div>
            @else
                <div
                    class="hidden md:block overflow-x-auto [scrollbar-width:thin] [&::-webkit-scrollbar]:h-1.5 [&::-webkit-scrollbar-thumb]:bg-gray-200 dark:[&::-webkit-scrollbar-thumb]:bg-gray-700 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-track]:bg-transparent">
                    <table class="w-full text-right text-sm">
                        <thead
                            class="bg-gray-50/80 dark:bg-gray-900/50 border-b border-gray-200/80 dark:border-gray-700/80 text-xs font-bold text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="px-5 py-3.5">عنوان و نوع نقش</th>
                            <th class="px-5 py-3.5 text-center">شناسه لاتین (Slug)</th>
                            <th class="px-5 py-3.5 text-center">کاربران متصل</th>
                            <th class="px-5 py-3.5 text-left pl-6 w-32">عملیات</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                        @foreach($roles as $role)
                            @php
                                $isCustom = !empty($role->tenant_id);
                                $canEditRole = !empty($isTenantContext) ? $isCustom : auth()->user()->can('roles.update');
                                $canDeleteRole = !empty($isTenantContext) ? $isCustom : auth()->user()->can('roles.delete');
                                $editLink = isset($editRoute) ? route($editRoute, $role) : route('admin.roles.edit', $role);
                                $destroyLink = isset($destroyRoute) ? route($destroyRoute, $role) : route('admin.roles.destroy', $role);
                                $count = $roleUserCounts[$role->name] ?? 0;
                                $isSuperAdmin = in_array($role->name, ['super-admin', 'Super Admin']);
                            @endphp

                            <tr class="group hover:bg-gray-50/70 dark:hover:bg-gray-700/30 transition-colors">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-900/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 border border-indigo-100 dark:border-indigo-800">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                 stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                                            </svg>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-gray-900 dark:text-white">
                                                {{ $role->display_name ?? $role->name }}
                                            </span>
                                            @if(!empty($isTenantContext))
                                                @if($isCustom)
                                                    <x-ui.badge variant="emerald" size="sm" dot>سازمان</x-ui.badge>
                                                @else
                                                    <x-ui.badge variant="neutral" size="sm">عمومی</x-ui.badge>
                                                @endif
                                            @elseif($isSuperAdmin)
                                                <x-ui.badge variant="amber" size="sm" dot>ارشد</x-ui.badge>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <div
                                        class="inline-flex items-center gap-1.5 bg-gray-50 dark:bg-gray-900/60 px-2.5 py-1 rounded-lg border border-gray-200/60 dark:border-gray-700/60">
                                        <span class="text-xs text-gray-600 dark:text-gray-300 dir-ltr font-bold">
                                            {{ $role->name }}
                                        </span>
                                        <x-ui.copy-button :text="$role->name" size="sm" title="کپی شناسه"/>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <x-ui.badge :variant="$count > 0 ? 'sky' : 'neutral'" size="sm">
                                        {{ number_format($count) }} کاربر
                                    </x-ui.badge>
                                </td>
                                <td class="px-5 py-4 text-left pl-6">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if($canEditRole)
                                            <x-ui.action-button :href="$editLink" variant="indigo" title="ویرایش نقش">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </x-ui.action-button>
                                        @elseif(!empty($isTenantContext))
                                            <span class="text-xs text-gray-400">قفل</span>
                                        @endif

                                        @if($canDeleteRole && !$isSuperAdmin)
                                            <form method="POST" action="{{ $destroyLink }}" class="inline-block">
                                                @csrf
                                                @method('DELETE')
                                                <x-ui.delete-button
                                                    type="submit"
                                                    label=""
                                                    confirm-label="حذف؟"
                                                    size="sm"
                                                    title="حذف نقش"
                                                />
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach($roles as $role)
                        @php
                            $isCustom = !empty($role->tenant_id);
                            $canEditRole = !empty($isTenantContext) ? $isCustom : auth()->user()->can('roles.update');
                            $canDeleteRole = !empty($isTenantContext) ? $isCustom : auth()->user()->can('roles.delete');
                            $editLink = isset($editRoute) ? route($editRoute, $role) : route('admin.roles.edit', $role);
                            $destroyLink = isset($destroyRoute) ? route($destroyRoute, $role) : route('admin.roles.destroy', $role);
                            $count = $roleUserCounts[$role->name] ?? 0;
                            $isSuperAdmin = in_array($role->name, ['super-admin', 'Super Admin']);
                        @endphp
                        <div class="p-4 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-sm text-gray-900 dark:text-white">
                                        {{ $role->display_name ?? $role->name }}
                                    </span>
                                    @if($isCustom)
                                        <x-ui.badge variant="emerald" size="sm">سازمان</x-ui.badge>
                                    @elseif($isSuperAdmin)
                                        <x-ui.badge variant="amber" size="sm">ارشد</x-ui.badge>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1">
                                    @if($canEditRole)
                                        <x-ui.action-button :href="$editLink" variant="indigo" title="ویرایش نقش">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </x-ui.action-button>
                                    @endif
                                    @if($canDeleteRole && !$isSuperAdmin)
                                        <form method="POST" action="{{ $destroyLink }}" class="inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.delete-button type="submit" label="" confirm-label="حذف؟" size="sm"/>
                                        </form>
                                    @endif
                                </div>
                            </div>

                            <div
                                class="flex items-center justify-between text-xs bg-gray-50/70 dark:bg-gray-900/50 p-2.5 rounded-xl border border-gray-100 dark:border-gray-800">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-gray-400">شناسه:</span>
                                    <span
                                        class="dir-ltr text-gray-700 dark:text-gray-300 font-bold">{{ $role->name }}</span>
                                    <x-ui.copy-button :text="$role->name" size="sm"/>
                                </div>
                                <div>
                                    <x-ui.badge variant="sky" size="sm">{{ number_format($count) }} کاربر</x-ui.badge>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if($roles instanceof \Illuminate\Contracts\Pagination\Paginator || $roles instanceof \Illuminate\Pagination\AbstractPaginator)
                <x-ui.pagination :paginator="$roles" item-label="نقش ثبت‌شده" />
            @endif
        </div>
    </div>
@endsection
