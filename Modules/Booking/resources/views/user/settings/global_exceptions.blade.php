@extends('layouts.user')
@section('title', 'تعطیلات عمومی رزرو')

@php
    use Morilog\Jalali\Jalalian;
@endphp

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <h1 class="text-xl font-black text-gray-900 dark:text-white flex items-center gap-2">
                <span class="flex items-center justify-center w-9 h-9 rounded-xl bg-rose-100 text-rose-600 dark:bg-rose-500/20 dark:text-rose-300">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </span>
                تعطیلات و استثناهای عمومی رزرو
            </h1>
            <a href="{{ route('user.booking.settings.edit') }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gray-100 dark:bg-gray-800 text-xs font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors">
                رفتن به تنظیمات رزرو
            </a>
        </div>

        @if(session('success'))
            <div class="rounded-2xl bg-emerald-50 p-4 border border-emerald-100 dark:bg-emerald-500/10 dark:border-emerald-500/20 text-emerald-800 dark:text-emerald-400 text-sm font-bold">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white dark:bg-gray-800/60 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-sm overflow-hidden">
            @if($exceptions->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-gray-500 dark:text-gray-400">هیچ تعطیل یا استثنای عمومی ثبت نشده است.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs">
                        <thead class="bg-gray-50 dark:bg-gray-900/40 text-gray-500 dark:text-gray-400">
                            <tr>
                                <th class="px-5 py-2.5 text-right font-bold">تاریخ</th>
                                <th class="px-5 py-2.5 text-right font-bold">وضعیت</th>
                                <th class="px-5 py-2.5 text-right font-bold">ظرفیت هر اسلات</th>
                                <th class="px-5 py-2.5 text-right font-bold">ظرفیت روزانه</th>
                                <th class="px-5 py-2.5 text-right font-bold">عملیات</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                            @foreach($exceptions as $exception)
                                <tr class="text-gray-700 dark:text-gray-300">
                                    <td class="px-5 py-2.5 font-bold text-gray-900 dark:text-white">
                                        {{ $exception->local_date ? Jalalian::fromCarbon($exception->local_date)->format('Y/m/d') : '-' }}
                                    </td>
                                    <td class="px-5 py-2.5">
                                        @if($exception->is_closed)
                                            <span class="px-2 py-1 rounded-lg bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300 font-bold">تعطیل</span>
                                        @else
                                            <span class="px-2 py-1 rounded-lg bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300 font-bold">ساعات / ظرفیت خاص</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-2.5">{{ $exception->override_capacity_per_slot ?? '-' }}</td>
                                    <td class="px-5 py-2.5">{{ $exception->override_capacity_per_day ?? '-' }}</td>
                                    <td class="px-5 py-2.5">
                                        <form method="POST"
                                              action="{{ route('user.booking.settings.holidays.destroy', $exception) }}"
                                              onsubmit="return confirm('این تعطیلات حذف شود؟')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300 text-xs font-bold hover:bg-rose-100 dark:hover:bg-rose-900/50 transition-colors">
                                                حذف
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="px-5 py-3 border-t border-gray-100 dark:border-gray-700/50">
                    {{ $exceptions->links() }}
                </div>
            @endif
        </div>

    </div>
@endsection
