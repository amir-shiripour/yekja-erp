<?php

namespace App\Http\Controllers\Admin;

use App\Auth\SignupService;
use App\Http\Controllers\Controller;
use App\Models\CustomUserField;
use App\Models\RegistrationRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class RegistrationRequestController extends Controller
{
    public function index()
    {
        $requests = RegistrationRequest::with('role', 'reviewer')->latest()->paginate(10);

        // واکشی تمام فیلدهای سفارشی و کلیدگذاری آنها بر اساس field_name برای پیدا کردن لیبل فارسی
        $customFields = CustomUserField::all()->keyBy('field_name');

        return view('admin.registration_requests.index', compact('requests', 'customFields'));
    }

    public function approve(RegistrationRequest $registrationRequest, SignupService $signup)
    {
        $role = $registrationRequest->role;

        if (!$role || !app(\App\Tenancy\TenantRoleBoundary::class)->isPublicRegistrationRole((string) $role->name)) {
            return redirect()->route('admin.registration-requests.index')
                ->with('error', 'نقش کاربری این درخواست معتبر نیست.');
        }

        $customFields = is_array($registrationRequest->custom_fields)
            ? $registrationRequest->custom_fields
            : [];

        try {
            // Mobile OTP sign-up stores a placeholder e-mail and a random
            // password; the approved account must be able to set its own.
            $generatedPassword = str_ends_with((string) $registrationRequest->email, '@users.local');

            $user = $signup->createAccount([
                'name' => $registrationRequest->name,
                'email' => $registrationRequest->email,
                'mobile' => $registrationRequest->mobile,
                'password' => $registrationRequest->password,
            ], $role, $customFields);

            if ($generatedPassword && ! $user->password_generated) {
                $user->forceFill(['password_generated' => true])->save();
            }
        } catch (Throwable $e) {
            Log::error('[registration-requests] Account creation failed: ' . $e->getMessage(), [
                'request_id' => $registrationRequest->id,
            ]);

            return redirect()->route('admin.registration-requests.index')
                ->with('error', 'ایجاد حساب کاربر با خطا مواجه شد.');
        }

        $registrationRequest->update([
            'status' => 'approved',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return redirect()->route('admin.registration-requests.index')
            ->with('success', 'درخواست ثبت‌نام با موفقیت تایید شد و کاربر ایجاد گردید.');
    }

    public function reject(Request $request, RegistrationRequest $registrationRequest)
    {
        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        $registrationRequest->update([
            'status' => 'rejected',
            'rejection_reason' => $request->rejection_reason,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return redirect()->route('admin.registration-requests.index')
            ->with('success', 'درخواست ثبت‌نام با موفقیت رد شد.');
    }
}
