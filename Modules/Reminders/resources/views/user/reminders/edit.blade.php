@extends('layouts.user')
@section('title', 'ویرایش یادآوری')

@php
    use Modules\Reminders\Entities\Reminder;

    $currentStatus = in_array($reminder->status, [Reminder::STATUS_OPEN, Reminder::STATUS_DONE, Reminder::STATUS_CANCELED], true)
        ? $reminder->status
        : Reminder::STATUS_OPEN;

    $inputClass = "w-full rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 transition-all shadow-sm dark:border-gray-700 dark:bg-gray-900/50 dark:text-white dark:placeholder-gray-500 dark:focus:border-indigo-500 dark:focus:ring-indigo-500/20";
    $labelClass = "block text-sm font-bold text-gray-700 dark:text-gray-200 mb-2 ms-1";
@endphp

@section('content')
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-black text-gray-900 dark:text-white">ویرایش یادآوری</h1>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $reminder->relatedTitle() }}</p>
            </div>
            <a href="{{ route('user.reminders.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gray-100 dark:bg-gray-800 text-xs font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors">
                بازگشت به لیست یادآوری‌ها
            </a>
        </div>

        @if($errors->any())
            <div class="rounded-2xl bg-rose-50 p-4 border border-rose-100 dark:bg-rose-500/10 dark:border-rose-500/20 text-rose-800 dark:text-rose-300 text-xs font-bold space-y-1">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('user.reminders.update', $reminder) }}"
              class="bg-white dark:bg-gray-800/60 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-sm p-5 sm:p-6 space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label class="{{ $labelClass }}">زمان یادآوری *</label>
                <input type="datetime-local" name="remind_at"
                       value="{{ old('remind_at', $reminder->remind_at ? $reminder->remind_at->format('Y-m-d\TH:i') : '') }}"
                       class="{{ $inputClass }}" required>
            </div>

            <div>
                <label class="{{ $labelClass }}">کانال ارسال</label>
                <select name="channel" class="{{ $inputClass }}">
                    @foreach($channels as $key => $label)
                        <option value="{{ $key }}" @selected(old('channel', $reminder->channel) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="{{ $labelClass }}">وضعیت *</label>
                <select name="status" class="{{ $inputClass }}" required>
                    <option value="{{ Reminder::STATUS_OPEN }}" @selected(old('status', $currentStatus) === Reminder::STATUS_OPEN)>باز (در انتظار)</option>
                    <option value="{{ Reminder::STATUS_DONE }}" @selected(old('status', $currentStatus) === Reminder::STATUS_DONE)>انجام‌شده</option>
                    <option value="{{ Reminder::STATUS_CANCELED }}" @selected(old('status', $currentStatus) === Reminder::STATUS_CANCELED)>لغو شده</option>
                </select>
            </div>

            <div>
                <label class="{{ $labelClass }}">پیام یادآوری</label>
                <textarea name="message" rows="3" maxlength="255"
                          class="{{ $inputClass }}"
                          placeholder="متن یادآوری (اختیاری)">{{ old('message', $reminder->message) }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-gray-100 dark:border-gray-700/50">
                <a href="{{ route('user.reminders.index') }}"
                   class="px-4 py-2.5 rounded-xl text-xs font-bold border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                    انصراف
                </a>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold bg-indigo-600 text-white hover:bg-indigo-700 shadow-md shadow-indigo-500/20 transition-all active:scale-95">
                    ذخیره تغییرات
                </button>
            </div>
        </form>

    </div>
@endsection
