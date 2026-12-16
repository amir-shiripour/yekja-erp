<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Support;

use Modules\Workflows\Support\WorkflowDefaultsProvider;

/**
 * Default workflows owned by the ResellerHub module (reseller invoices,
 * payments, orders, renewals and sub-account SMS notifications).
 */
class ResellerWorkflowDefaults implements WorkflowDefaultsProvider
{
    public static function definitions(): array
    {
        $statusAction = static fn (string $entityType, string $status, int $sort): array => [
            'action_type' => 'CHANGE_RESELLER_STATUS',
            'sort_order' => $sort,
            'config' => ['entity_type' => $entityType, 'status' => $status],
        ];

        $smsAction = static fn (string $message, int $sort = 10): array => [
            'action_type' => 'SEND_SMS',
            'sort_order' => $sort,
            'config' => [
                'target' => 'RESELLER_SUBACCOUNT',
                'message' => $message,
            ],
        ];

        $stage = static fn (string $name, array $actions): array => [
            'name' => $name,
            'description' => null,
            'sort_order' => 1,
            'is_initial' => false,
            'is_final' => false,
            'actions' => $actions,
        ];

        $eventTrigger = static fn (array $eventKeys, array $extra = []): array => [
            'type' => 'EVENT',
            'config' => array_merge(['event_key' => $eventKeys], $extra),
        ];

        $invoiceReminder = static fn (array $config): array => [
            'type' => 'RESELLER_INVOICE_REMINDER',
            'config' => $config,
        ];

        $renewalReminder = static fn (array $config): array => [
            'type' => 'RESELLER_ORDER_RENEWAL_REMINDER',
            'config' => $config,
        ];

        return [
            [
                'key' => 'reseller_system_cancel_invoice_order',
                'name' => 'لغو سفارش و فاکتور با لغو فاکتور نمایندگی',
                'description' => null,
                'triggers' => [$eventTrigger(['reseller_invoice_cancelled'])],
                'stages' => [$stage('عملیات لغو', [
                    $statusAction('invoice', 'cancelled', 10),
                    $statusAction('order', 'cancelled', 20),
                ])],
            ],
            [
                'key' => 'reseller_system_overdue_invoice_daily',
                'name' => 'معوقه شدن فاکتور و غیرفعال شدن سفارش نمایندگی',
                'description' => null,
                'triggers' => [$invoiceReminder([
                    'offset_days' => 1,
                    'run_at_time' => '08:00',
                    'reseller_invoice_statuses' => ['unpaid'],
                ])],
                'stages' => [$stage('معوقه شدن', [
                    $statusAction('invoice', 'overdue', 10),
                    $statusAction('order', 'inactive', 20),
                ])],
            ],
            [
                'key' => 'reseller_system_invoice_paid',
                'name' => 'تکمیل پرداخت فاکتور و فعال‌سازی سفارش نمایندگی',
                'description' => null,
                'triggers' => [$eventTrigger(['reseller_invoice_paid'], ['reseller_invoice_statuses' => ['paid']])],
                'stages' => [$stage('تکمیل پرداخت', [
                    $statusAction('order', 'active', 10),
                ])],
            ],
            [
                'key' => 'reseller_system_invoice_unpaid',
                'name' => 'لغو پرداخت فاکتور و تعلیق سفارش نمایندگی',
                'description' => null,
                'triggers' => [$eventTrigger(['reseller_invoice_unpaid'], ['reseller_invoice_statuses' => ['unpaid', 'overdue']])],
                'stages' => [$stage('تعلیق سفارش', [
                    $statusAction('order', 'pending', 10),
                ])],
            ],
            [
                'key' => 'reseller_system_invoice_created',
                'name' => 'ثبت فاکتور و انتظار سفارش نمایندگی',
                'description' => null,
                'triggers' => [$eventTrigger(['reseller_invoice_created'], ['reseller_invoice_statuses' => ['unpaid']])],
                'stages' => [$stage('در انتظار پرداخت', [
                    $statusAction('order', 'pending', 10),
                ])],
            ],
            [
                'key' => 'reseller_system_overdue_7days_cancel_order',
                'name' => 'لغو سفارش نمایندگی به دلیل عدم پرداخت طولانی (۷ روز)',
                'description' => null,
                'triggers' => [$invoiceReminder([
                    'offset_days' => 7,
                    'run_at_time' => '08:00',
                    'reseller_invoice_statuses' => ['overdue'],
                ])],
                'stages' => [$stage('لغو خودکار', [
                    $statusAction('order', 'cancelled', 10),
                ])],
            ],
            [
                'key' => 'reseller_system_invoice_unpaid_revert_overdue',
                'name' => 'بازگشت وضعیت فاکتور نمایندگی به معوقه در صورت لغو پرداخت',
                'description' => null,
                'triggers' => [$eventTrigger(['reseller_invoice_unpaid'], ['reseller_invoice_statuses' => ['overdue']])],
                'stages' => [$stage('بازگشت وضعیت معوقه', [
                    $statusAction('invoice', 'overdue', 10),
                ])],
            ],
            [
                'key' => 'reseller_system_invoice_unpaid_revert_pending',
                'name' => 'بازگشت وضعیت فاکتور نمایندگی به در انتظار پرداخت در صورت لغو پرداخت',
                'description' => null,
                'triggers' => [$eventTrigger(['reseller_invoice_unpaid'], ['reseller_invoice_statuses' => ['unpaid']])],
                'stages' => [$stage('بازگشت وضعیت در انتظار', [
                    $statusAction('invoice', 'unpaid', 10),
                ])],
            ],
            [
                'key' => 'reseller_system_order_renewal_auto_invoice',
                'name' => 'ساخت خودکار فاکتور با فرارسیدن تاریخ تمدید سفارش نمایندگی',
                'description' => null,
                'triggers' => [$renewalReminder([
                    'offset_days' => 0,
                    'run_at_time' => '08:00',
                    'reseller_order_statuses' => ['active'],
                ])],
                'stages' => [$stage('ساخت فاکتور تمدید نمایندگی', [
                    [
                        'action_type' => 'CREATE_RESELLER_INVOICE',
                        'sort_order' => 10,
                        'config' => ['due_date_offset' => 7],
                    ],
                ])],
            ],
            [
                'key' => 'reseller_system_renewal_reminder_7days',
                'name' => 'یادآوری تمدید اشتراک ۷ روز قبل از انقضا (پیامک به زیرمجموعه)',
                'description' => null,
                'triggers' => [$renewalReminder([
                    'offset_days' => -7,
                    'run_at_time' => '09:00',
                    'reseller_order_statuses' => ['active'],
                ])],
                'stages' => [$stage('ارسال پیامک یادآوری ۷ روز', [
                    $smsAction('مدیر محترم {reseller_subaccount_name}، اشتراک سامانه شما تا ۷ روز آینده ({reseller_order_renewal_date}) به پایان می‌رسد. جهت تمدید بدون قطعی سرویس، به پنل مدیریت خود مراجعه فرمایید.'),
                ])],
            ],
            [
                'key' => 'reseller_system_renewal_reminder_3days',
                'name' => 'هشدار فوری موعد تمدید اشتراک ۳ روز قبل از انقضا (پیامک به زیرمجموعه)',
                'description' => null,
                'triggers' => [$renewalReminder([
                    'offset_days' => -3,
                    'run_at_time' => '10:00',
                    'reseller_order_statuses' => ['active'],
                ])],
                'stages' => [$stage('ارسال پیامک هشدار فوری ۳ روز', [
                    $smsAction('مدیر محترم {reseller_subaccount_name}، تنها ۳ روز تا پایان مهلت اشتراک سامانه شما باقی مانده است ({reseller_order_renewal_date}). لطفا جهت جلوگیری از تعلیق نسبت به تمدید اقدام فرمایید.'),
                ])],
            ],
            [
                'key' => 'reseller_system_invoice_created_sms',
                'name' => 'اطلاع‌رسانی صدور فاکتور و لینک پرداخت به مدیر زیرمجموعه (پیامک)',
                'description' => null,
                'triggers' => [$eventTrigger(['reseller_invoice_created'], ['reseller_invoice_statuses' => ['unpaid']])],
                'stages' => [$stage('ارسال پیامک صدور فاکتور', [
                    $smsAction('مدیر محترم {reseller_subaccount_name}، فاکتور اشتراک شماره {reseller_invoice_number} به مبلغ {reseller_invoice_total} صادر شد. لینک پرداخت آنلاین: {reseller_invoice_payment_link}'),
                ])],
            ],
            [
                'key' => 'reseller_system_suspension_sms_overdue',
                'name' => 'اطلاع‌رسانی غیرفعال‌سازی امکانات سامانه به دلیل عدم پرداخت فاکتور (پیامک به زیرمجموعه)',
                'description' => null,
                'triggers' => [$invoiceReminder([
                    'offset_days' => 1,
                    'run_at_time' => '10:00',
                    'reseller_invoice_statuses' => ['unpaid', 'overdue'],
                ])],
                'stages' => [$stage('ارسال پیامک غیرفعال‌سازی امکانات', [
                    $smsAction('مدیر محترم {reseller_subaccount_name}، دسترسی به امکانات سامانه شما به دلیل سررسید فاکتور شماره {reseller_invoice_number} موقتاً غیرفعال شد. جهت بازگشایی و دسترسی کامل به پنل، از لینک زیر نسبت به تسویه اقدام فرمایید: {reseller_invoice_payment_link}'),
                ])],
            ],
            [
                'key' => 'reseller_system_payment_received_sms',
                'name' => 'تاییدیه دریافت وجه و فعال‌سازی سرویس (پیامک به مدیر زیرمجموعه)',
                'description' => null,
                'triggers' => [$eventTrigger(['reseller_invoice_paid'], ['reseller_invoice_statuses' => ['paid']])],
                'stages' => [$stage('ارسال پیامک تایید پرداخت', [
                    $smsAction('مدیر محترم {reseller_subaccount_name}، پرداخت فاکتور اشتراک شماره {reseller_invoice_number} به مبلغ {reseller_invoice_paid_amount} با موفقیت دریافت و سرویس شما فعال گردید.'),
                ])],
            ],
            [
                'key' => 'reseller_system_overdue_dunning_reminder_3days',
                'name' => 'یادآوری مجدد فاکتور معوقه ۳ روز پس از سررسید (پیامک به زیرمجموعه)',
                'description' => null,
                'triggers' => [$invoiceReminder([
                    'offset_days' => 3,
                    'run_at_time' => '10:00',
                    'reseller_invoice_statuses' => ['overdue', 'unpaid'],
                ])],
                'stages' => [$stage('ارسال پیامک یادآوری معوقه ۳ روزه', [
                    $smsAction('مدیر محترم {reseller_subaccount_name}، فاکتور شماره {reseller_invoice_number} به مبلغ {reseller_invoice_total} به مدت ۳ روز معوق مانده است. جهت تداوم خدمات و جلوگیری از قطع سرویس نسبت به پرداخت اقدام فرمایید: {reseller_invoice_payment_link}'),
                ])],
            ],
            [
                'key' => 'reseller_system_order_provisioned_welcome',
                'name' => 'خوش‌آمدگویی و فعال‌سازی سرویس پس از تحویل سفارش (پیامک به زیرمجموعه)',
                'description' => null,
                'triggers' => [$eventTrigger(['reseller_order_provisioned'])],
                'stages' => [$stage('ارسال پیامک خوش‌آمدگویی و تحویل', [
                    $smsAction('مدیر محترم {reseller_subaccount_name}، سفارش سامانه شما به شماره {reseller_order_number} با موفقیت تحویل و آماده استفاده گردید. از اعتماد و همراهی شما سپاسگزاریم.'),
                ])],
            ],
            [
                'key' => 'reseller_system_quota_warning_alert',
                'name' => 'هشدار تکمیل سهمیه منابع سامانه - آستانه ۹۰٪ (پیامک به زیرمجموعه)',
                'description' => null,
                'triggers' => [$eventTrigger(['reseller_quota_threshold_exceeded'])],
                'stages' => [$stage('ارسال پیامک هشدار سهمیه', [
                    $smsAction('مدیر محترم {tenant_name}، مصرف سهمیه {reseller_quota_title} شما به {reseller_quota_percent}٪ رسیده است ({reseller_quota_used} از {reseller_quota_limit}). جهت جلوگیری از توقف خدمات نسبت به ارتقای بسته اقدام فرمایید.'),
                ])],
            ],
            [
                'key' => 'reseller_system_payment_failed_followup',
                'name' => 'اطلاع‌رسانی پرداخت ناموفق آنلاین و راهنمای تلاش مجدد (پیامک به زیرمجموعه)',
                'description' => null,
                'triggers' => [$eventTrigger(['reseller_payment_failed'])],
                'stages' => [$stage('ارسال پیامک پیگیری تراکنش ناموفق', [
                    $smsAction('مدیر محترم {reseller_subaccount_name}، تراکنش پرداخت فاکتور شماره {reseller_invoice_number} ناموفق بود. در صورت کسر وجه تا ۷۲ ساعت به حسابتان بازمی‌گردد. جهت پرداخت مجدد: {reseller_invoice_payment_link}'),
                ])],
            ],
        ];
    }
}
