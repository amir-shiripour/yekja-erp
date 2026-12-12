<?php

namespace Modules\ContractForge\App\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContractSignatureLog extends Model
{
    protected $table = 'contract_signature_logs';

    public $timestamps = false;

    public const EVENT_MODAL_OPENED = 'modal_opened';
    public const EVENT_CHECKBOX_ACCEPTED = 'checkbox_accepted';
    public const EVENT_HAND_SIGNATURE_SAVED = 'hand_signature_saved';
    public const EVENT_OTP_SENT = 'otp_sent';
    public const EVENT_OTP_RESEND_BLOCKED = 'otp_resend_blocked';
    public const EVENT_OTP_FAILED = 'otp_failed';
    public const EVENT_OTP_VERIFIED = 'otp_verified';
    public const EVENT_CONTRACT_SIGNED = 'contract_signed';
    public const EVENT_SIGN_REJECTED = 'sign_rejected';

    protected $fillable = [
        'tenant_id',
        'contract_id',
        'user_id',
        'event_type',
        'step_key',
        'status',
        'document_hash',
        'signature_path',
        'signature_hash',
        'sms_message_id',
        'ip_address',
        'user_agent',
        'payload',
        'created_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'created_at' => 'datetime',
    ];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function eventLabel(): string
    {
        return match ($this->event_type) {
            self::EVENT_MODAL_OPENED => 'باز کردن پنجره امضا',
            self::EVENT_CHECKBOX_ACCEPTED => 'تأیید مطالعه و پذیرش مفاد',
            self::EVENT_HAND_SIGNATURE_SAVED => 'ثبت امضای دستی دیجیتال',
            self::EVENT_OTP_SENT => 'ارسال کد تأیید پیامکی (OTP)',
            self::EVENT_OTP_RESEND_BLOCKED => 'محدودیت ارسال مجدد OTP',
            self::EVENT_OTP_FAILED => 'ورود کد OTP نامعتبر',
            self::EVENT_OTP_VERIFIED => 'تأیید موفق کد OTP',
            self::EVENT_CONTRACT_SIGNED => 'تکمیل و ثبت نهایی امضای قرارداد',
            self::EVENT_SIGN_REJECTED => 'رد فرآیند امضا (خطای امنیتی/اعتبارسنجی)',
            default => $this->event_type,
        };
    }
}
