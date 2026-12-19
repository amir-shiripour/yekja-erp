<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;

class PermissionCatalog
{

    public static function groups(): array
    {
        return [
            'users' => [
                'title' => 'کاربران',
                'matchers' => ['users.', 'menu.see.users'],
            ],
            'roles' => [
                'title' => 'نقش‌ها و دسترسی‌ها',
                'matchers' => ['roles.', 'menu.see.roles', 'roles.assign-permissions'],
            ],
            'custom_fields' => [
                'title' => 'فیلدهای سفارشی',
                'matchers' => ['custom-fields.', 'menu.see.custom-fields'],
            ],
            'menus' => [
                'title' => 'منوها',
                'matchers' => ['menu.'],
            ],
            'clients' => [
                'title' => 'مشتریان',
                'matchers' => ['clients.'],
            ],
            'client_calls' => [
                'title' => 'تماس‌های مشتریان',
                'matchers' => ['client-calls.'],
            ],
            'followups' => [
                'title' => 'پیگیری‌ها (FollowUps)',
                'matchers' => ['followups.'],
            ],
            'reminders' => [
                'title' => 'یادآوری‌ها (Reminders)',
                'matchers' => ['reminders.'],
            ],
            'sms' => [
                'title' => 'پیامک (SMS)',
                'matchers' => ['sms.'],
            ],
            'tasks' => [
                'title' => 'وظایف (Tasks)',
                'matchers' => ['tasks.'],
            ],
            'workflows' => [
                'title' => 'گردش کار (Workflows)',
                'matchers' => ['workflows.'],
            ],
            'modules' => [
                'title' => 'مدیریت ماژول‌ها',
                'matchers' => ['modules.'],
            ],

            // Booking module (based on Modules/Booking/Installer.php)
            'booking' => [
                'title' => 'نوبت‌دهی (Booking)',
                'matchers' => ['booking.view', 'booking.manage'],
            ],
            'booking_settings' => [
                'title' => 'نوبت‌دهی: تنظیمات',
                'matchers' => ['booking.settings.'],
            ],
            'booking_categories' => [
                'title' => 'نوبت‌دهی: دسته‌بندی‌ها',
                'matchers' => ['booking.categories.'],
            ],
            'booking_forms' => [
                'title' => 'نوبت‌دهی: فرم‌ها',
                'matchers' => ['booking.forms.'],
            ],
            'booking_services' => [
                'title' => 'نوبت‌دهی: سرویس‌ها',
                'matchers' => ['booking.services.'],
            ],
            'booking_availability' => [
                'title' => 'نوبت‌دهی: ظرفیت/دسترس‌پذیری',
                'matchers' => ['booking.availability.'],
            ],
            'booking_appointments' => [
                'title' => 'نوبت‌دهی: نوبت‌ها',
                'matchers' => ['booking.appointments.'],
            ],
            'booking_reports' => [
                'title' => 'نوبت‌دهی: گزارش‌ها',
                'matchers' => ['booking.reports.'],
            ],
            'booking_statements' => [
                'title' => 'نوبت‌دهی: صورت وضعیت',
                'matchers' => ['booking.statement.'],
            ],
            'booking_payments' => [
                'title' => 'نوبت‌دهی: پرداخت‌ها',
                'matchers' => ['booking.payments.'],
            ],

            // Properties module
            'properties' => [
                'title' => 'املاک',
                'matchers' => ['properties.view', 'properties.create', 'properties.edit', 'properties.delete', 'properties.manage'],
            ],
            'properties_settings' => [
                'title' => 'املاک: تنظیمات',
                'matchers' => ['properties.settings.'],
            ],
            'properties_categories' => [
                'title' => 'املاک: دسته‌بندی‌ها',
                'matchers' => ['properties.categories.'],
            ],
            'properties_attributes' => [
                'title' => 'املاک: ویژگی‌ها و امکانات',
                'matchers' => ['properties.attributes.'],
            ],
            'properties_owners' => [
                'title' => 'املاک: مالکین',
                'matchers' => ['properties.owners.'],
            ],
            'properties_buildings' => [
                'title' => 'املاک: ساختمان‌ها',
                'matchers' => ['properties.buildings.'],
            ],

            // Market module
            'market' => [
                'title' => 'فروشگاه (Market)',
                'matchers' => ['market.manage', 'market.dashboard.', 'market.settings.'],
            ],
            'market_products' => [
                'title' => 'فروشگاه: محصولات و برندها',
                'matchers' => ['market.products.', 'market.master-products.', 'market.brands.', 'market.attributes.'],
            ],
            'market_orders' => [
                'title' => 'فروشگاه: سفارشات و فیلدها',
                'matchers' => ['market.orders.', 'market.order-statuses.', 'market.checkout-forms.'],
            ],
            'market_categories' => [
                'title' => 'فروشگاه: دسته‌بندی‌ها',
                'matchers' => ['market.categories.'],
            ],
            'market_vendors' => [
                'title' => 'فروشگاه: فروشندگان',
                'matchers' => ['market.vendors.'],
            ],
            'market_warehouses' => [
                'title' => 'فروشگاه: انبارها',
                'matchers' => ['market.warehouses.'],
            ],
            'market_shipping' => [
                'title' => 'فروشگاه: حمل و نقل',
                'matchers' => ['market.shipping.'],
            ],
            'market_reviews' => [
                'title' => 'فروشگاه: دیدگاه‌ها',
                'matchers' => ['market.reviews.'],
            ],
            'market_questions' => [
                'title' => 'فروشگاه: پرسش‌ها',
                'matchers' => ['market.questions.'],
            ],

            'registration' => [
                'title' => 'درخواست‌های ثبت‌نام',
                'matchers' => ['registration-requests.', 'menu.see.registration-requests'],
            ],
            'settings' => [
                'title' => 'تنظیمات سیستم',
                'matchers' => ['settings.payment.'],
            ],
            'notifications' => [
                'title' => 'اطلاعیه‌ها و نوتیفیکیشن‌ها',
                'matchers' => ['notifications.'],
            ],
            // ContractForge (طراحی قرارداد). The settings group MUST come first:
            // detectGroup() returns the first matching prefix, so 'contractforge.settings.'
            // has to win over the broader 'contractforge.' matcher.
            'contractforge_settings' => [
                'title' => 'طراحی قرارداد: تنظیمات و گردش‌کارها',
                'matchers' => ['contractforge.settings.'],
            ],
            'contractforge' => [
                'title' => 'طراحی قرارداد (ContractForge)',
                'matchers' => ['contractforge.'],
            ],
            'booking_cure' => [
                'title' => 'نوبت‌دهی: طرح درمان (Cure)',
                'matchers' => ['booking.cure.'],
            ],

            // Accounting module
            'accounting' => [
                'title' => 'حسابداری',
                'matchers' => ['accounting.view', 'accounting.manage', 'accounting.dashboard.view'],
            ],
            'accounting_categories' => [
                'title' => 'حسابداری: سرفصل‌ها',
                'matchers' => ['accounting.categories.'],
            ],
            'accounting_fund_accounts' => [
                'title' => 'حسابداری: خزانه‌داری و بانک‌ها',
                'matchers' => ['accounting.fund_accounts.', 'accounting.banks.'],
            ],
            'accounting_documents' => [
                'title' => 'حسابداری: اسناد و تراکنش‌ها',
                'matchers' => ['accounting.documents.', 'accounting.transactions.'],
            ],
            'accounting_cheques' => [
                'title' => 'حسابداری: سیستم چک‌ها',
                'matchers' => ['accounting.cheques.'],
            ],
            'accounting_invoices' => [
                'title' => 'حسابداری: فاکتورها و پیش‌فاکتورها',
                'matchers' => ['accounting.invoices.', 'accounting.proformas.'],
            ],
            'accounting_expenses' => [
                'title' => 'حسابداری: هزینه‌ها',
                'matchers' => ['accounting.expenses.'],
            ],
            'accounting_settings' => [
                'title' => 'حسابداری: گزارش‌ها و تنظیمات',
                'matchers' => ['accounting.reports.', 'accounting.settings.'],
            ],

            // Services module
            'services' => [
                'title' => 'سرویس و خدمات',
                'matchers' => ['services.view', 'services.manage', 'services.create', 'services.edit', 'services.delete', 'services.duplicate', 'services.settings.'],
            ],
            // Projects module
            'projects' => [
                'title' => 'پروژه‌ها (Projects)',
                'matchers' => ['projects.view', 'projects.create', 'projects.edit', 'projects.delete', 'projects.cancel', 'projects.manage', 'projects.categories.', 'projects.status-builder.', 'projects.settings.'],
            ],
            'projects_templates' => [
                'title' => 'پروژه‌ها: الگوها و قالب‌ها',
                'matchers' => ['projects.templates.'],
            ],
            'projects_categories' => [
                'title' => 'پروژه‌ها: دسته‌بندی‌ها',
                'matchers' => ['projects.categories.'],
            ],
            'projects_status_builder' => [
                'title' => 'پروژه‌ها: وضعیت‌ساز',
                'matchers' => ['projects.status-builder.'],
            ],
            'projects_settings' => [
                'title' => 'پروژه‌ها: تنظیمات و نقش‌ها',
                'matchers' => ['projects.settings.'],
            ],
            'projects' => [
                'title' => 'پروژه‌ها (عملیات اصلی)',
                'matchers' => ['projects.'],
            ],
            'services_orders' => [
                'title' => 'سرویس و خدمات: سفارشات',
                'matchers' => ['services.orders.'],
            ],
            'services_invoices' => [
                'title' => 'سرویس و خدمات: فاکتورها',
                'matchers' => ['services.invoices.'],
            ],

            // Sales module
            'sales' => [
                'title' => 'فروش (Sales)',
                'matchers' => ['sales.view', 'sales.manage', 'sales.cockpit.view', 'sales.reports.view'],
            ],
            'sales_calls' => [
                'title' => 'فروش: تماس‌ها',
                'matchers' => ['sales.calls.'],
            ],
            'sales_campaigns' => [
                'title' => 'فروش: کمپین‌ها',
                'matchers' => ['sales.campaigns.'],
            ],
            'sales_followups' => [
                'title' => 'فروش: پیگیری‌ها',
                'matchers' => ['sales.followups.'],
            ],

            // Wallet module
            'wallet' => [
                'title' => 'کیف پول (Wallet)',
                'matchers' => ['wallet.'],
            ],

            // DirectAdmin module
            'directadmin' => [
                'title' => 'دایرکت ادمین (DirectAdmin)',
                'matchers' => ['directadmin.'],
            ],

            // Domain Manager module
            'domainmanager' => [
                'title' => 'مدیریت دامنه (Domain Manager)',
                'matchers' => ['domainmanager.'],
            ],

            // SmsReseller module
            'smsreseller' => [
                'title' => 'ریسیلر پیامک (SMS Reseller)',
                'matchers' => ['smsreseller.'],
            ],

            // Status Builder
            'status_builder' => [
                'title' => 'وضعیت‌ساز (Status Builder)',
                'matchers' => ['status-builder.'],
            ],

            // ResellerHub module
            'resellerhub_admin' => [
                'title' => 'نمایندگی فروش: مدیریت کلان (Admin)',
                'matchers' => ['resellerhub.admin.'],
            ],
            'resellerhub_tenants' => [
                'title' => 'نمایندگی فروش: سامانه‌ها و مشترکین (Tenants)',
                'matchers' => ['resellerhub.tenants.'],
            ],
            'resellerhub_subaccounts' => [
                'title' => 'نمایندگی فروش: زیرحساب‌ها',
                'matchers' => ['resellerhub.sub-accounts.'],
            ],
            'resellerhub_packages' => [
                'title' => 'نمایندگی فروش: پکیج‌ها و تعرفه‌ها',
                'matchers' => ['resellerhub.packages.', 'resellerhub.pricings.'],
            ],
            'resellerhub_invoices' => [
                'title' => 'نمایندگی فروش: فاکتورها و مالی',
                'matchers' => ['resellerhub.invoices.'],
            ],
            'resellerhub_orders' => [
                'title' => 'نمایندگی فروش: سفارش‌ها',
                'matchers' => ['resellerhub.orders.'],
            ],
            'resellerhub' => [
                'title' => 'نمایندگی فروش: پیشخوان و تنظیمات',
                'matchers' => ['resellerhub.', 'menu.see.resellerhub'],
            ],

            // ContentForge module
            'contentforge' => [
                'title' => 'مدیریت محتوا و پوسته‌ها (ContentForge)',
                'matchers' => ['content.'],
            ],

            'other' => [
                'title' => 'سایر',
                'matchers' => [''], // fallback
            ],
        ];
    }


    public static function translate(string $name): string
    {
        static $map = [
            // Users
            'users.view' => 'مشاهده کاربران',
            'users.create' => 'ایجاد کاربر',
            'users.update' => 'ویرایش کاربر',
            'users.delete' => 'حذف کاربر',
            'users.assign-roles' => 'تخصیص نقش به کاربر',

            // Roles
            'roles.view' => 'مشاهده نقش‌ها',
            'roles.create' => 'ایجاد نقش',
            'roles.update' => 'ویرایش نقش',
            'roles.delete' => 'حذف نقش',
            'roles.assign-permissions' => 'تخصیص مجوز به نقش',

            // Menus
            'menu.see.users' => 'نمایش منوی کاربران',
            'menu.see.roles' => 'نمایش منوی نقش‌ها',

            // Custom Fields
            'menu.see.custom-fields' => 'نمایش منوی فیلدهای سفارشی',
            'custom-fields.view' => 'مشاهده فیلدها',
            'custom-fields.create' => 'ایجاد فیلد',
            'custom-fields.update' => 'ویرایش فیلد',
            'custom-fields.delete' => 'حذف فیلد',
            'custom-fields.sub-accounts.view' => 'مشاهده و مدیریت فیلدهای احراز هویت زیرمجموعه‌ها (KYC)',

            // Clients
            'clients.manage' => 'مدیریت مشتریان',
            'clients.view' => 'مشاهده مشتریان',
            'clients.view.all' => 'مشاهده همه مشتریان',
            'clients.view.assigned' => 'مشاهده مشتریان مرتبط',
            'clients.view.own' => 'مشاهده مشتریان ایجاد شده توسط خود',
            'clients.create' => 'ایجاد مشتری',
            'clients.edit' => 'ویرایش مشتری',
            'clients.delete' => 'حذف مشتری',

            // Client Calls
            'client-calls.manage' => 'مدیریت تماس‌های مشتریان',
            'client-calls.view' => 'مشاهده تماس‌های مشتریان',
            'client-calls.view.all' => 'مشاهده همه تماس‌های مشتریان',
            'client-calls.view.assigned' => 'مشاهده تماس‌های مشتریان مرتبط',
            'client-calls.view.own' => 'مشاهده تماس‌های ثبت‌شده توسط خود',
            'client-calls.create' => 'ثبت تماس جدید',
            'client-calls.edit' => 'ویرایش تماس‌ها',
            'client-calls.delete' => 'حذف تماس‌ها',

            // FollowUps
            'followups.manage' => 'مدیریت پیگیری‌ها',
            'followups.view' => 'مشاهده پیگیری‌ها',
            'followups.view.all' => 'مشاهده همه پیگیری‌ها',
            'followups.view.assigned' => 'مشاهده پیگیری‌های مرتبط',
            'followups.view.own' => 'مشاهده پیگیری‌های ثبت‌شده توسط خود',
            'followups.create' => 'ثبت پیگیری جدید',
            'followups.edit' => 'ویرایش پیگیری‌ها',
            'followups.delete' => 'حذف پیگیری‌ها',

            // Reminders
            'reminders.manage' => 'مدیریت یادآوری‌ها',
            'reminders.view' => 'مشاهده یادآوری‌ها',
            'reminders.view.all' => 'مشاهده همه یادآوری‌ها',
            'reminders.view.assigned' => 'مشاهده یادآوری‌های مرتبط',
            'reminders.view.own' => 'مشاهده یادآوری‌های ثبت‌شده توسط خود',
            'reminders.create' => 'ثبت یادآوری جدید',
            'reminders.edit' => 'ویرایش یادآوری‌ها',
            'reminders.delete' => 'حذف یادآوری‌ها',
            'reminders.settings.view' => 'مشاهده تنظیمات یادآوری‌ها',
            'reminders.settings.manage' => 'مدیریت تنظیمات یادآوری‌ها',

            // SMS
            'sms.manage' => 'مدیریت پیامک‌ها',
            'sms.view' => 'مشاهده ماژول پیامک',
            'sms.send' => 'ارسال پیامک',
            'sms.messages.view' => 'مشاهده پیامک‌ها',
            'sms.messages.view.all' => 'مشاهده همه پیامک‌ها',
            'sms.messages.view.own' => 'مشاهده پیامک‌های خود',
            'sms.messages.create' => 'ارسال پیامک جدید',
            'sms.messages.send' => 'ارسال پیامک',
            'sms.messages.delete' => 'حذف پیامک‌ها',
            'sms.templates.manage' => 'مدیریت قالب‌های پیامک',
            'sms.settings.view' => 'مشاهده تنظیمات پیامک',
            'sms.settings.manage' => 'مدیریت تنظیمات پیامک',
            'sms.reports.view' => 'مشاهده گزارش‌های پیامک',

            // Tasks
            'tasks.manage' => 'مدیریت وظایف',
            'tasks.view' => 'مشاهده وظایف',
            'tasks.view.all' => 'مشاهده همه وظایف',
            'tasks.view.assigned' => 'مشاهده وظایف محول شده',
            'tasks.view.own' => 'مشاهده وظایف خود',
            'tasks.create' => 'ایجاد وظیفه',
            'tasks.edit' => 'ویرایش وظیفه',
            'tasks.delete' => 'حذف وظیفه',

            // Workflows
            'workflows.manage' => 'مدیریت و تنظیمات کلان گردش کار',
            'workflows.view' => 'مشاهده گردش کارها',
            'workflows.create' => 'ایجاد گردش کار جدید',
            'workflows.edit' => 'ویرایش گردش کار',
            'workflows.delete' => 'حذف گردش کار',
            'workflows.run' => 'اجرای گردش کار',

            // Dedicated automation list pages (one per module)
            'workflows.accounting.view' => 'مشاهده گردش کارهای حسابداری',
            'workflows.booking.view' => 'مشاهده گردش کارهای نوبتدهی و درمان',
            'workflows.contentforge.view' => 'مشاهده گردش کارهای مدیریت محتوا',
            'workflows.contractforge.view' => 'مشاهده گردش کارهای قراردادساز',
            'workflows.directadmin.view' => 'مشاهده گردش کارهای دایرکتادمین',
            'workflows.domainmanager.view' => 'مشاهده گردش کارهای مدیریت دامنه',
            'workflows.market.view' => 'مشاهده گردش کارهای فروشگاه',
            'workflows.notifications.view' => 'مشاهده گردش کارهای اعلانها',
            'workflows.projects.view' => 'مشاهده گردش کارهای پروژهها',
            'workflows.reminders.view' => 'مشاهده گردش کارهای یادآوریها',
            'workflows.resellerhub.view' => 'مشاهده گردش کارهای نمایندگی فروش',
            'workflows.sales.view' => 'مشاهده گردش کارهای فروش و سرنخها',
            'workflows.services.view' => 'مشاهده گردش کارهای خدمات، فاکتور و سفارش',
            'workflows.sms.view' => 'مشاهده گردش کارهای پیامک',
            'workflows.smsreseller.view' => 'مشاهده گردش کارهای ریسیلر پیامک',

            // Modules
            'modules.manage' => 'مدیریت ماژول‌ها (نصب/حذف)',

            // Booking (Modules/Booking/Installer.php)
            'booking.view' => 'مشاهده ماژول نوبت‌دهی',
            'booking.manage' => 'مدیریت کامل نوبت‌دهی',

            'booking.settings.manage' => 'مدیریت تنظیمات نوبت‌دهی',

            'booking.categories.view' => 'مشاهده دسته‌بندی‌های نوبت‌دهی',
            'booking.categories.create' => 'ایجاد دسته‌بندی نوبت‌دهی',
            'booking.categories.edit' => 'ویرایش دسته‌بندی نوبت‌دهی',
            'booking.categories.delete' => 'حذف دسته‌بندی نوبت‌دهی',
            'booking.categories.manage' => 'مدیریت دسته‌بندی‌های نوبت‌دهی',

            'booking.forms.view' => 'مشاهده فرم‌های نوبت‌دهی',
            'booking.forms.create' => 'ایجاد فرم نوبت‌دهی',
            'booking.forms.edit' => 'ویرایش فرم نوبت‌دهی',
            'booking.forms.delete' => 'حذف فرم نوبت‌دهی',
            'booking.forms.manage' => 'مدیریت فرم‌های نوبت‌دهی',

            'booking.services.view' => 'مشاهده سرویس‌های نوبت‌دهی',
            'booking.services.create' => 'ایجاد سرویس نوبت‌دهی',
            'booking.services.edit' => 'ویرایش سرویس نوبت‌دهی',
            'booking.services.delete' => 'حذف سرویس نوبت‌دهی',
            'booking.services.manage' => 'مدیریت سرویس‌های نوبت‌دهی',

            'booking.availability.manage' => 'مدیریت ظرفیت/دسترس‌پذیری نوبت‌دهی',

            'booking.appointments.view' => 'مشاهده نوبت‌ها',
            'booking.appointments.view.all' => 'مشاهده همه نوبت‌ها',
            'booking.appointments.view.own' => 'مشاهده نوبت‌های ثبت‌شده توسط خود',
            'booking.appointments.create' => 'ایجاد/ثبت نوبت جدید',
            'booking.appointments.edit' => 'ویرایش نوبت',
            'booking.appointments.cancel' => 'لغو نوبت',
            'booking.appointments.manage' => 'مدیریت نوبت‌ها',
            'booking.payments.manage' => 'مدیریت پرداخت‌های نوبت‌دهی',

            'booking.reports.view' => 'مشاهده گزارش‌های نوبت‌دهی',

            'booking.statement.view' => 'مشاهده صورت وضعیت‌ها',
            'booking.statement.view.all' => 'مشاهده همه صورت وضعیت‌ها',
            'booking.statement.view.own' => 'مشاهده صورت وضعیت‌های خود',
            'booking.statement.create' => 'ایجاد صورت وضعیت',
            'booking.statement.edit' => 'ویرایش صورت وضعیت',
            'booking.statement.delete' => 'حذف صورت وضعیت',
            'booking.statement.manage' => 'مدیریت کامل صورت وضعیت‌ها',

            // Properties
            'properties.view' => 'مشاهده املاک',
            'properties.view.all' => 'مشاهده همه املاک',
            'properties.view.own' => 'مشاهده املاک خود',
            'properties.create' => 'ایجاد ملک',
            'properties.edit' => 'ویرایش ملک',
            'properties.edit.all' => 'ویرایش همه املاک',
            'properties.edit.own' => 'ویرایش املاک خود',
            'properties.delete' => 'حذف ملک',
            'properties.delete.all' => 'حذف همه املاک',
            'properties.delete.own' => 'حذف املاک خود',
            'properties.manage' => 'مدیریت کامل املاک',

            'properties.settings.manage' => 'مدیریت تنظیمات املاک',

            'properties.categories.view' => 'مشاهده دسته‌بندی‌های املاک',
            'properties.categories.create' => 'ایجاد دسته‌بندی املاک',
            'properties.categories.edit' => 'ویرایش دسته‌بندی املاک',
            'properties.categories.delete' => 'حذف دسته‌بندی املاک',
            'properties.categories.manage' => 'مدیریت دسته‌بندی‌های املاک',

            'properties.attributes.view' => 'مشاهده ویژگی‌ها و امکانات',
            'properties.attributes.create' => 'ایجاد ویژگی/امکانات',
            'properties.attributes.edit' => 'ویرایش ویژگی/امکانات',
            'properties.attributes.delete' => 'حذف ویژگی/امکانات',
            'properties.attributes.manage' => 'مدیریت ویژگی‌ها و امکانات',

            'properties.owners.view' => 'مشاهده مالکین',
            'properties.owners.create' => 'ایجاد مالک',
            'properties.owners.edit' => 'ویرایش مالک',
            'properties.owners.delete' => 'حذف مالک',
            'properties.owners.manage' => 'مدیریت مالکین',

            'properties.buildings.view' => 'مشاهده ساختمان‌ها',
            'properties.buildings.create' => 'ایجاد ساختمان',
            'properties.buildings.edit' => 'ویرایش ساختمان',
            'properties.buildings.delete' => 'حذف ساختمان',
            'properties.buildings.manage' => 'مدیریت ساختمان‌ها',

            // Market
            'market.manage' => 'مدیریت کلان فروشگاه (Super Admin)',
            'market.dashboard.view' => 'مشاهده داشبورد فروشگاه',
            'market.master-products.manage' => 'مدیریت کاتالوگ محصولات مرجع (Catalog)',
            'market.products.view' => 'مشاهده محصولات فروشنده',
            'market.products.create' => 'ایجاد محصول فروشنده',
            'market.products.edit' => 'ویرایش محصول فروشنده',
            'market.products.delete' => 'حذف محصول فروشنده',
            'market.orders.view' => 'مشاهده سفارشات',
            'market.orders.manage' => 'مدیریت سفارشات',
            'market.categories.manage' => 'مدیریت کاتالوگ و دسته‌بندی‌ها',
            'market.vendors.view' => 'مشاهده فروشندگان',
            'market.vendors.manage' => 'مدیریت فروشندگان',
            'market.warehouses.view' => 'مشاهده انبارها',
            'market.warehouses.manage' => 'مدیریت انبارها',
            'market.shipping.manage' => 'مدیریت حمل و نقل و ارسال',
            'market.questions.manage' => 'مدیریت پرسش‌ها و پاسخ‌ها',
            'market.reviews.manage' => 'مدیریت دیدگاه‌ها',
            'market.brands.manage' => 'مدیریت برندها',
            'market.attributes.manage' => 'مدیریت ویژگی‌های تنوع‌ساز',
            'market.settings.manage' => 'مدیریت تنظیمات فروشگاه',
            'market.checkout-forms.manage' => 'مدیریت فرم‌های تسویه حساب',
            'market.order-statuses.manage' => 'مدیریت وضعیت‌های سفارش',

            // Registration Requests
            'registration-requests.view' => 'مشاهده درخواست‌های ثبت‌نام',
            'registration-requests.approve' => 'تایید درخواست ثبت‌نام',
            'registration-requests.reject' => 'رد درخواست ثبت‌نام',
            'menu.see.registration-requests' => 'نمایش منوی درخواست‌های ثبت‌نام',

            // Settings
            'settings.payment.manage' => 'مدیریت تنظیمات پرداخت',

            // Notifications
            'notifications.view' => 'مشاهده نوتیفیکیشن‌ها',
            'notifications.manage' => 'مدیریت نوتیفیکیشن‌ها',

            // ContractForge (طراحی قرارداد)
            'contractforge.view' => 'مشاهده قراردادها، قالب‌ها، قوانین و پیوست‌ها',
            'contractforge.manage' => 'ایجاد و ویرایش قراردادها، قالب‌ها، قوانین و پیوست‌ها (شامل صدور، لغو و حذف)',
            'contractforge.settings.manage' => 'مدیریت تنظیمات طراحی قرارداد (شماره‌گذاری، امضای الکترونیک و گردش‌کارها)',

            // Booking Cure (Treatment Plans)
            'booking.cure.view' => 'مشاهده طرح‌های درمان',
            'booking.cure.view.all' => 'مشاهده همه طرح‌های درمان',
            'booking.cure.view.own' => 'مشاهده طرح‌های درمان خود',
            'booking.cure.view.assigned' => 'مشاهده طرح‌های درمان منتسب شده',
            'booking.cure.create' => 'ایجاد طرح درمان',
            'booking.cure.edit' => 'ویرایش طرح درمان',
            'booking.cure.edit.own' => 'ویرایش طرح درمان خود',
            'booking.cure.edit.assigned' => 'ویرایش طرح درمان منتسب شده',
            'booking.cure.edit.confirmed' => 'ویرایش طرح درمان تایید شده',
            'booking.cure.delete' => 'حذف طرح درمان',
            'booking.cure.delete.own' => 'حذف طرح درمان خود',
            'booking.cure.delete.assigned' => 'حذف طرح درمان منتسب شده',
            'booking.cure.confirm' => 'تایید طرح درمان',
            'booking.cure.manage' => 'مدیریت طرح‌های درمان',

            // Accounting
            'accounting.view' => 'مشاهده ماژول حسابداری',
            'accounting.manage' => 'مدیریت حسابداری',
            'accounting.dashboard.view' => 'مشاهده داشبورد حسابداری',

            'accounting.banks.view' => 'مشاهده بانک‌ها',
            'accounting.banks.create' => 'ایجاد بانک',
            'accounting.banks.edit' => 'ویرایش بانک',
            'accounting.banks.delete' => 'حذف بانک',

            'accounting.categories.view' => 'مشاهده سرفصل‌های حسابداری',
            'accounting.categories.create' => 'ایجاد سرفصل حسابداری',
            'accounting.categories.edit' => 'ویرایش سرفصل حسابداری',
            'accounting.categories.delete' => 'حذف سرفصل حسابداری',
            'accounting.categories.manage' => 'مدیریت سرفصل‌های حسابداری',

            'accounting.fund_accounts.view' => 'مشاهده حساب‌های خزانه‌داری',
            'accounting.fund_accounts.create' => 'ایجاد حساب خزانه‌داری',
            'accounting.fund_accounts.edit' => 'ویرایش حساب خزانه‌داری',
            'accounting.fund_accounts.delete' => 'حذف حساب خزانه‌داری',
            'accounting.fund_accounts.manage' => 'مدیریت حساب‌های خزانه‌داری',

            'accounting.documents.view' => 'مشاهده اسناد حسابداری',
            'accounting.documents.create' => 'ثبت سند حسابداری جدید',
            'accounting.documents.edit' => 'ویرایش سند حسابداری',
            'accounting.documents.delete' => 'حذف سند حسابداری',
            'accounting.documents.manage' => 'مدیریت اسناد حسابداری',

            'accounting.transactions.view' => 'مشاهده تراکنش‌های مالی',

            'accounting.cheques.view' => 'مشاهده چک‌ها',
            'accounting.cheques.create' => 'ثبت چک جدید',
            'accounting.cheques.edit' => 'ویرایش چک',
            'accounting.cheques.delete' => 'حذف چک',
            'accounting.cheques.action' => 'عملیات و تعیین تکلیف چک‌ها',
            'accounting.cheques.manage' => 'مدیریت کامل چک‌ها',

            'accounting.invoices.view' => 'مشاهده فاکتورهای حسابداری',
            'accounting.invoices.create' => 'صدور فاکتور حسابداری',
            'accounting.invoices.edit' => 'ویرایش فاکتور حسابداری',
            'accounting.invoices.delete' => 'حذف فاکتور حسابداری',
            'accounting.invoices.manage' => 'مدیریت فاکتورهای حسابداری',

            'accounting.proformas.view' => 'مشاهده پیش‌فاکتورهای حسابداری',
            'accounting.proformas.create' => 'صدور پیش‌فاکتور حسابداری',
            'accounting.proformas.edit' => 'ویرایش پیش‌فاکتور حسابداری',
            'accounting.proformas.delete' => 'حذف پیش‌فاکتور حسابداری',
            'accounting.proformas.manage' => 'مدیریت پیش‌فاکتورهای حسابداری',

            'accounting.expenses.view' => 'مشاهده هزینه‌ها',
            'accounting.expenses.create' => 'ثبت هزینه جدید',
            'accounting.expenses.edit' => 'ویرایش هزینه',
            'accounting.expenses.delete' => 'حذف هزینه',
            'accounting.expenses.manage' => 'مدیریت هزینه‌ها',

            'accounting.reports.view' => 'مشاهده گزارش‌های حسابداری',
            'accounting.settings.view' => 'مشاهده تنظیمات حسابداری',
            'accounting.settings.manage' => 'مدیریت تنظیمات حسابداری',

            // Services
            'services.view' => 'مشاهده ماژول سرویس و خدمات',
            'services.manage' => 'مدیریت سرویس و خدمات',
            'services.create' => 'ایجاد خدمت جدید',
            'services.edit' => 'ویرایش خدمت',
            'services.delete' => 'حذف خدمت',
            'services.duplicate' => 'تکثیر/کپی خدمت',

            // Projects
            'projects.view' => 'مشاهده پروژه‌ها',
            'projects.create' => 'ایجاد پروژه جدید',
            'projects.edit' => 'ویرایش مشخصات پایه پروژه',
            'projects.delete' => 'حذف کامل پروژه',
            'projects.cancel' => 'لغو پروژه',
            'projects.manage' => 'مدیریت کامل پروژه‌ها (دسترسی ارشد)',

            // Projects: Templates
            'projects.templates.view' => 'مشاهده منو و لیست الگوهای پروژه',
            'projects.templates.create' => 'ایجاد الگوی جدید برای پروژه',
            'projects.templates.edit' => 'ویرایش ساختار و مشخصات الگوها',
            'projects.templates.delete' => 'حذف الگوهای آماده',
            'projects.templates.manage' => 'مدیریت کامل الگوها (درون‌ریزی و خروجی)',

            // Projects: Categories, Status Builder & Settings
            'projects.categories.manage' => 'مدیریت دسته‌بندی‌های پروژه‌ها',
            'projects.status-builder.manage' => 'مدیریت وضعیت‌های کار و پروژه',
            'projects.settings.manage' => 'مدیریت تنظیمات عمومی و نقش‌های پروژه‌ها',

            'services.orders.view' => 'مشاهده سفارشات خدمات',
            'services.orders.view.all' => 'مشاهده همه سفارشات خدمات',
            'services.orders.manage' => 'مدیریت سفارشات خدمات',

            'services.invoices.view' => 'مشاهده فاکتورهای خدمات',
            'services.invoices.view.all' => 'مشاهده همه فاکتورهای خدمات',
            'services.invoices.create' => 'صدور فاکتور خدمت',
            'services.invoices.edit' => 'ویرایش فاکتور خدمت',
            'services.invoices.delete' => 'حذف پیش‌فاکتورهای خدمات',
            'services.invoices.manage' => 'مدیریت فاکتورهای خدمات',
            'services.invoices.pay' => 'ثبت پرداخت فاکتور خدمت',
            'services.invoices.cancel' => 'لغو فاکتور خدمت',
            'services.invoices.cancel-payment' => 'لغو پرداخت فاکتور خدمت',
            'services.invoices.convert' => 'تبدیل پیش‌فاکتور به فاکتور خدمت',

            'services.settings.manage' => 'مدیریت تنظیمات خدمات',

            // Sales
            'sales.view' => 'مشاهده ماژول فروش',
            'sales.manage' => 'مدیریت فروش',
            'sales.cockpit.view' => 'مشاهده داشبورد (کاکپیت) فروش',
            'sales.reports.view' => 'مشاهده گزارش‌های فروش',

            'sales.calls.view' => 'مشاهده تماس‌های فروش',
            'sales.calls.view.all' => 'مشاهده همه تماس‌های فروش',
            'sales.calls.view.own' => 'مشاهده تماس‌های فروش خود',
            'sales.calls.create' => 'ثبت تماس فروش جدید',
            'sales.calls.edit' => 'ویرایش تماس فروش',
            'sales.calls.delete' => 'حذف تماس فروش',
            'sales.calls.manage' => 'مدیریت تماس‌های فروش',

            'sales.campaigns.view' => 'مشاهده کمپین‌های فروش',
            'sales.campaigns.create' => 'ایجاد کمپین فروش',
            'sales.campaigns.edit' => 'ویرایش کمپین فروش',
            'sales.campaigns.delete' => 'حذف کمپین فروش',
            'sales.campaigns.export' => 'خروجی گرفتن از کمپین فروش',
            'sales.campaigns.manage' => 'مدیریت کمپین‌های فروش',

            'sales.followups.view' => 'مشاهده پیگیری‌های فروش',
            'sales.followups.view.all' => 'مشاهده همه پیگیری‌های فروش',
            'sales.followups.view.own' => 'مشاهده پیگیری‌های فروش خود',
            'sales.followups.create' => 'ثبت پیگیری فروش جدید',
            'sales.followups.edit' => 'ویرایش پیگیری فروش',
            'sales.followups.delete' => 'حذف پیگیری فروش',
            'sales.followups.manage' => 'مدیریت پیگیری‌های فروش',

            // Wallet
            'wallet.view' => 'مشاهده کیف پول',
            'wallet.manage' => 'مدیریت کیف پول',
            'wallet.deposit' => 'شارژ / واریز به کیف پول',
            'wallet.withdraw' => 'برداشت از کیف پول',
            'wallet.transactions.view' => 'مشاهده تراکنش‌های کیف پول',

            // DirectAdmin
            'directadmin.view' => 'مشاهده دایرکت ادمین',
            'directadmin.settings.manage' => 'مدیریت تنظیمات دایرکت ادمین',
            'directadmin.accounts.view' => 'مشاهده اکانت‌های دایرکت ادمین',
            'directadmin.accounts.create' => 'ایجاد اکانت دایرکت ادمین',
            'directadmin.accounts.delete' => 'حذف اکانت دایرکت ادمین',
            'directadmin.accounts.suspend' => 'مسدودسازی/رفع مسدودی اکانت دایرکت ادمین',
            'directadmin.accounts.password' => 'تغییر رمز عبور اکانت دایرکت ادمین',
            'directadmin.accounts.sync' => 'همگام‌سازی اکانت‌های دایرکت ادمین',
            'directadmin.wordpress.manage' => 'مدیریت وردپرس دایرکت ادمین',
            'directadmin.login-history.view' => 'مشاهده تاریخچه ورود دایرکت ادمین',

            // Domain Manager
            'domainmanager.view' => 'مشاهده مدیریت دامنه',
            'domainmanager.domains.view' => 'مشاهده دامنه‌ها',
            'domainmanager.domains.manage' => 'مدیریت دامنه‌ها',
            'domainmanager.domains.register' => 'ثبت دامنه جدید',
            'domainmanager.connections.manage' => 'مدیریت اتصال‌های دامنه',

            // SmsReseller
            'smsreseller.view' => 'مشاهده داشبورد ریسیلر پیامک',
            'smsreseller.manage' => 'مدیریت کل ماژول ریسیلر پیامک',
            'smsreseller.profitability.view' => 'مشاهده و تحلیل سود مشتریان',
            'smsreseller.margins.view' => 'مشاهده و محاسبه حاشیه سود خطوط (مارجین)',
            'smsreseller.margins.manage' => 'ویرایش و تنظیم قیمت‌های فروش خطوط (مارجین)',
            'smsreseller.user-credits.view' => 'مشاهده تراکنش‌های کاربران',
            'smsreseller.user-payments.view' => 'مشاهده واریزی‌های کاربران',
            'smsreseller.panel-payments.view' => 'مشاهده شارژهای پنل اصلی',
            'smsreseller.reconciliation.view' => 'مشاهده بخش مغایرت‌گیری و تطبیق',
            'smsreseller.reconciliation.manage' => 'ثبت سند تطبیق تجمیعی',
            'smsreseller.accounting.record' => 'ثبت اسناد حسابداری (واریزی و هزینه)',
            'smsreseller.sync' => 'همگام‌سازی اطلاعات با سامانه پیامک',
            'smsreseller.settings.manage' => 'مدیریت تنظیمات و سرفصل‌های ریسیلر پیامک',

            // Status Builder
            'status-builder.manage' => 'مدیریت وضعیت‌ ساز (Status Builder)',

            // ResellerHub
            'menu.see.resellerhub' => 'نمایش منوی نمایندگی فروش در سایدبار',
            'resellerhub.view' => 'مشاهده پیشخوان و پنل نمایندگی فروش',
            'resellerhub.manage' => 'مدیریت کامل ماژول نمایندگی فروش',
            'resellerhub.provision' => 'راه‌اندازی و تحویل فوری سامانه',
            'resellerhub.branding' => 'تنظیمات برندینگ، نام تجاری و وایت‌لیبل',
            'resellerhub.settings.manage' => 'مدیریت تنظیمات، قوانین و قالب چاپ فاکتور',

            // ResellerHub: Tenants
            'resellerhub.tenants.view' => 'مشاهده سامانه‌ها و جزئیات مشتریان',
            'resellerhub.tenants.create' => 'ایجاد و راه‌اندازی سامانه جدید CRM',
            'resellerhub.tenants.edit' => 'ویرایش مشخصات سامانه مشتری',
            'resellerhub.tenants.domain' => 'مدیریت و اتصال دامنه اختصاصی سامانه',
            'resellerhub.tenants.toggle-status' => 'تعلیق یا فعال‌سازی سامانه مشتری',
            'resellerhub.tenants.renew' => 'تمدید اشتراک و دوره لایسنس سامانه',
            'resellerhub.tenants.login-as' => 'ورود مستقیم به سامانه مشتری (SSO)',
            'resellerhub.tenants.export' => 'استخراج دیتابیس و بکاپ سامانه (SQL / JSON)',
            'resellerhub.tenants.export_sql' => 'دریافت خروجی دیتابیس (SQL) سامانه مشتری',
            'resellerhub.tenants.delete' => 'حذف کامل و همیشگی سامانه CRM',

            // ResellerHub: Sub-Accounts
            'resellerhub.sub-accounts.view' => 'مشاهده فهرست زیرمجموعه های نمایندگی',
            'resellerhub.sub-accounts.create' => 'ایجاد و ثبت زیرمجموعه',
            'resellerhub.sub-accounts.edit' => 'ویرایش مشخصات زیرمجموعه',
            'resellerhub.sub-accounts.toggle-status' => 'تغییر وضعیت و فعال‌سازی زیرمجموعه',
            'resellerhub.sub-accounts.delete' => 'حذف کامل و همیشگی زیرمجموعه',

            // ResellerHub: Packages & Pricing
            'resellerhub.packages.view' => 'مشاهده فهرست پکیج‌های اختصاصی',
            'resellerhub.packages.create' => 'ایجاد پکیج اختصاصی جدید',
            'resellerhub.packages.edit' => 'ویرایش مشخصات پکیج اختصاصی',
            'resellerhub.packages.delete' => 'حذف پکیج اختصاصی',
            'resellerhub.pricings.view' => 'مشاهده جدول قیمت‌گذاری ماژول‌ها و امکانات',
            'resellerhub.pricings.manage' => 'تنظیم و ویرایش تعرفه ماژول‌ها و ظرفیت‌ها',

            // ResellerHub: Invoices & Payments
            'resellerhub.invoices.view' => 'مشاهده صورتحساب‌ها و پیش‌فاکتورها',
            'resellerhub.invoices.create' => 'صدور فاکتور یا پیش‌فاکتور جدید',
            'resellerhub.invoices.delete' => 'حذف صورتحساب',
            'resellerhub.invoices.print' => 'چاپ فاکتور رسمی و استاندارد',
            'resellerhub.invoices.payments' => 'ثبت و مدیریت پرداخت‌های فاکتور',

            // ResellerHub: Orders
            'resellerhub.orders.view' => 'مشاهده سفارش‌های نمایندگی',
            'resellerhub.orders.manage' => 'مدیریت و فعال‌سازی سفارش‌ها',
            'resellerhub.orders.upgrade' => 'ارتقای سفارش و پکیج مشتری',

            // ResellerHub: Admin Platform
            'resellerhub.admin.view' => 'مشاهده فهرست نمایندگان در پنل مدیریت',
            'resellerhub.admin.manage' => 'مدیریت سهمیه، ماژول‌ها و وضعیت نمایندگان',

            // ContentForge
            'content.manage' => 'مدیریت کلان محتوا (Super Admin)',
            'content.dashboard.view' => 'مشاهده داشبورد محتوا',
            'content.posts.view' => 'مشاهده برگه‌ها و نوشته‌ها',
            'content.posts.create' => 'ایجاد برگه و نوشته',
            'content.posts.edit' => 'ویرایش برگه و نوشته',
            'content.posts.edit.own' => 'ویرایش نوشته‌های خود',
            'content.posts.delete' => 'حذف برگه و نوشته',
            'content.posts.publish' => 'انتشار برگه و نوشته',
            'content.categories.manage' => 'مدیریت دسته‌بندی‌های محتوا',
            'content.tags.manage' => 'مدیریت برچسب‌های محتوا',
            'content.comments.manage' => 'مدیریت نظرات محتوا',
            'content.comments.approve' => 'تایید نظرات محتوا',
            'content.media.upload' => 'آپلود رسانه در محتوا',
            'content.entities.manage' => 'مدیریت موجودیت‌های محتوا',
            'content.settings.manage' => 'مدیریت تنظیمات محتوا',
            'content.themes.manage' => 'مدیریت استودیو پوسته‌ها و بازنویسی فرانت CRM',
            'content.redirects.manage' => 'مدیریت ریدایرکت‌ها',
            'content.shortlinks.manage' => 'مدیریت لینک‌های کوتاه',
            'content.seo.manage' => 'مدیریت سئو (SEO) صفحات',
        ];

        if (!isset($map[$name])) {
            $tmp = str_replace(['.', '-', '_'], ' ', $name);
            return trim($tmp);
        }

        return $map[$name];
    }

    public static function detectGroup(string $name): string
    {
        foreach (self::groups() as $key => $g) {
            foreach ($g['matchers'] as $prefix) {
                if ($prefix === '' || str_starts_with($name, $prefix)) {
                    return $key;
                }
            }
        }
        return 'other';
    }

    public static function groupAndTranslate(Collection $permissions): array
    {
        $out = [];
        foreach (self::groups() as $k => $g) {
            $out[$k] = ['title' => $g['title'], 'items' => []];
        }
        $user = auth()->user();
        $isSuperAdmin = $user && $user->hasRole('super-admin');

        foreach ($permissions as $perm) {
            /** @var Permission $perm */
            $name = $perm->name;
            if ($name === 'modules.manage' && !$isSuperAdmin) {
                continue;
            }

            $label = self::translate($name);
            $group = self::detectGroup($name);

            $out[$group]['items'][] = ['name' => $name, 'label' => $label];
        }

        foreach ($out as $k => $g) {
            if (empty($g['items'])) {
                unset($out[$k]);
            }
        }

        foreach ($out as &$g) {
            usort($g['items'], fn($a, $b) => strcmp($a['label'], $b['label']));
        }

        return $out;
    }
}
