<?php

namespace Modules\Services\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Market\App\Models\Order;
use Modules\Market\App\Services\WarehouseStockService;
use Modules\Market\Entities\MarketSetting;
use Modules\Market\Entities\MasterProduct;
use Modules\Market\Entities\ProductVariant;
use Modules\Market\Entities\WarehouseStock;
use Modules\Services\App\Http\Models\Invoice;
use Modules\Settings\Entities\Setting;
use Nwidart\Modules\Facades\Module;
use Illuminate\Validation\Rule;
use App\Tenancy\TenantManager;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Invoice::class);
    }

    protected function prepareForValidation(): void
    {
        $settings = app(\Modules\Settings\Services\TenantSettingsService::class)->all();
        $invoiceAuto = !empty($settings['services_invoice_auto_numbering']) || !empty($settings['services_invoice_auto']);
        $proformaAuto = !empty($settings['services_proforma_invoice_auto']);

        if ($this->input('invoice_type') === 'invoice' && $invoiceAuto) {
            $invNum = $this->input('invoice_number');
            if (empty($invNum)) {
                $this->merge(['invoice_number' => Invoice::generateNumber()]);
            }
        }

        if ($this->input('invoice_type') === 'proforma' && $proformaAuto) {
            $proNum = $this->input('proforma_invoice_number');
            if (empty($proNum)) {
                $this->merge(['proforma_invoice_number' => Invoice::generateProformaNumber()]);
            }
        }

        $mergeData = [];

        if ($this->has('items') && is_array($this->items)) {
            $items = $this->items;
            foreach ($items as $k => $item) {
                if (is_array($item)) {
                    $items[$k]['unit_price'] = $this->cleanPrice($item['unit_price'] ?? 0);
                    $items[$k]['quantity'] = $this->cleanNumber($item['quantity'] ?? 1);
                    $items[$k]['discount'] = $this->cleanPrice($item['discount'] ?? 0);
                    if (isset($item['tax_percent'])) {
                        $items[$k]['tax_percent'] = $this->cleanNumber($item['tax_percent']);
                    }
                }
            }
            $mergeData['items'] = $items;
        }

        if ($this->has('extra_discount_value')) {
            $mergeData['extra_discount_value'] = $this->cleanNumber($this->extra_discount_value);
        }

        if ($this->has('tax_percent')) {
            $mergeData['tax_percent'] = $this->cleanNumber($this->tax_percent);
        }

        if ($this->has('installment_down_payment')) {
            $mergeData['installment_down_payment'] = $this->cleanPrice($this->installment_down_payment);
        }

        if (!empty($mergeData)) {
            $this->merge($mergeData);
        }
    }

    private function cleanPrice($value): int
    {
        if ($value === null || $value === '') return 0;
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $clean = str_replace($persian, $english, (string)$value);
        $clean = preg_replace('/[^\d]/', '', $clean);
        return $clean === '' ? 0 : (int)$clean;
    }

    private function cleanNumber($value): float
    {
        if ($value === null || $value === '') return 0.0;
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $clean = str_replace($persian, $english, (string)$value);
        $clean = preg_replace('/[^\d.]/', '', $clean);
        return $clean === '' ? 0.0 : (float)$clean;
    }

    public function rules(): array
    {
        $invoiceId = $this->route('invoice')?->id ?? $this->route('invoice');

        $tm = app(TenantManager::class);
        $tenantId = $tm->hasTenant() ? $tm->getTenantId() : null;

        $invoiceUnique = Rule::unique('service_invoices', 'invoice_number')->ignore($invoiceId);
        $proformaUnique = Rule::unique('service_invoices', 'proforma_invoice_number')->ignore($invoiceId);
        $customerExists = Rule::exists('clients', 'id');

        if ($tenantId !== null) {
            $invoiceUnique->where('tenant_id', $tenantId);
            $proformaUnique->where('tenant_id', $tenantId);
            $customerExists->where('tenant_id', $tenantId);
        } else {
            if (\Illuminate\Support\Facades\Schema::hasColumn('service_invoices', 'tenant_id')) {
                $invoiceUnique->whereNull('tenant_id');
                $proformaUnique->whereNull('tenant_id');
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('clients', 'tenant_id')) {
                $customerExists->whereNull('tenant_id');
            }
        }

        $rules = [
            'invoice_type' => 'required|string|in:invoice,proforma',
            'invoice_number' => [
                'nullable',
                'string',
                'max:255',
                $invoiceUnique,
            ],
            'proforma_invoice_number' => [
                'nullable',
                'string',
                'max:255',
                $proformaUnique,
            ],
            'issue_date' => 'required|string',
            'due_date' => 'nullable|string',
            'customer_id' => ['required', 'integer', $customerExists],
            'client_name' => 'required|string|max:255',
            'client_phone' => 'nullable|string|max:20',
            'client_email' => 'nullable|email|max:255',
            'client_selected_fields' => 'nullable|array',
            'client_selected_fields.*' => 'nullable',
            'status_id' => 'nullable|exists:services_statuses,id',
            'notes' => 'nullable|string',
            'tax_percent' => 'nullable|numeric|min:0|max:100',
            'extra_discount_type' => 'nullable|in:amount,percent',
            'extra_discount_value' => 'nullable|numeric|min:0',
            'debt_from_invoice_ids' => 'nullable|string',
            'merged_from_invoice_ids' => 'nullable|string',

            'items' => 'required|array|min:1',
            'items.*.service_id' => 'nullable|exists:services,id',
            'items.*.product_id' => 'nullable',
            'items.*.product_variant_id' => 'nullable',
            'items.*.custom_service_name' => 'nullable|string|max:255',
            'items.*.description' => 'nullable|string',
            'items.*.unit' => 'nullable|string|max:50',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|integer|min:0',
            'items.*.discount' => 'nullable|integer|min:0',
            'items.*.billing_period' => 'nullable|string|in:monthly,quarterly,semi_annual,annual',
            'items.*.tax_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.mode' => 'nullable|string',
            'items.*._isDebt' => 'nullable',
            'items.*.debt_invoice_ids' => 'nullable|string',
            'items.*._packageGroupId' => 'nullable|string|max:255',
            'items.*._packageTitle' => 'nullable|string|max:255',
            'items.*._baseQuantity' => 'nullable',
            'items.*._baseCustomFieldQuantities' => 'nullable|array',
            'items.*._baseCustomFieldValues' => 'nullable|array',
            'items.*._isMerged' => 'nullable',

            'items.*.custom_fields' => 'nullable|array',
            'items.*.custom_fields_old' => 'nullable|array',
            'items.*.custom_fields_old.*' => 'nullable',
            'items.*.custom_fields.*' => 'nullable',
            'items.*.custom_fields_quantities' => 'nullable|array',
            'items.*.custom_fields_quantities.*' => 'nullable',
            'items.*.custom_fields_prices' => 'nullable|array',
            'items.*.custom_fields_prices.*' => 'nullable',
            'items.*.custom_fields_discounts' => 'nullable|array',
            'items.*.custom_fields_discounts.*' => 'nullable',
            'items.*.custom_fields_taxes' => 'nullable|array',
            'items.*.custom_fields_taxes.*' => 'nullable',
            'items.*.custom_fields_use_default_price' => 'nullable|array',
            'items.*.custom_fields_use_default_price.*' => 'nullable',

            'payment_mode' => 'nullable|in:cash,installment',
            'payment_method' => 'nullable|in:online,transfer,pos,installment,cod',
            'gateway' => 'nullable|in:zarinpal,zibal,behpardakht',
            'installment_down_payment' => 'nullable|integer|min:0',
            'installment_steps' => 'nullable|integer|min:0|max:60',
            'installment_interest_rate' => 'nullable|numeric|min:0|max:100',
            'installment_option_id' => 'nullable|string',
            'installment_option_title' => 'nullable|string',
            'installment_due_day' => 'nullable|integer|min:1|max:31',
            'installment_start_date' => 'nullable|string',
            'installment_schedule' => 'nullable|string',
        ];

        if ($this->input('payment_mode') === 'installment') {
            $rules['installment_steps'] = 'required|integer|min:1|max:60';
        }

        return $rules;
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $isMarketEnabled = Module::has('Market')
                && Module::isEnabled('Market')
                && class_exists(Order::class);

            foreach ($this->input('items', []) as $index => $item) {
                if (!empty($item['product_id']) || !empty($item['product_variant_id'])) {
                    if (!$isMarketEnabled) {
                        $validator->errors()->add("items.{$index}.product_id", 'ماژول فروشگاه غیرفعال است و امکان ثبت محصول فروشگاهی وجود ندارد.');
                        continue;
                    }

                    $requestedQty = (float)($item['quantity'] ?? 1);
                    $variantId = $item['product_variant_id'] ?? null;
                    $masterId = $item['product_id'] ?? null;
                    $availableStock = 0;
                    $title = !empty($item['custom_service_name']) ? $item['custom_service_name'] : 'محصول فروشگاه';

                    if ($variantId && class_exists(ProductVariant::class)) {
                        $variant = ProductVariant::with('vendorProducts')->find($variantId);
                        if ($variant) {
                            $isWmsActive = class_exists(MarketSetting::class)
                                && (bool)MarketSetting::getValue('wms.enabled', false);

                            if ($isWmsActive && class_exists(WarehouseStockService::class) && class_exists(WarehouseStock::class)) {
                                $stockField = app(WarehouseStockService::class)->getStockDeductionStrategy() === 'separated' ? 'online_stock' : 'physical_stock';
                                $stocks = WarehouseStock::where('product_variant_id', $variantId)
                                    ->whereHas('warehouse', function ($q) {
                                        $q->where('is_active', true);
                                    })
                                    ->get();
                                $availableStock = (int)$stocks->sum(function ($s) use ($stockField) {
                                    return max(0, $s->{$stockField} - $s->reserved_stock);
                                });
                            } else {
                                if ($variant->vendorProducts && $variant->vendorProducts->count() > 0) {
                                    $availableStock = (int)$variant->vendorProducts->where('status', 'published')->sum('stock');
                                } else {
                                    $availableStock = (int)($variant->stock ?? 0);
                                }
                            }
                        }
                    } elseif ($masterId && class_exists(MasterProduct::class)) {
                        $master = MasterProduct::with('variants.vendorProducts')->find($masterId);
                        if ($master) {
                            $availableStock = (int)($master->price_info['total_stock'] ?? 0);
                        }
                    }

                    if ($requestedQty > $availableStock) {
                        $validator->errors()->add("items.{$index}.quantity", "تعداد درخواستی برای «{$title}» بیش از موجودی انبار است (موجودی فعلی: {$availableStock} عدد).");
                    }
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'invoice_number.unique' => 'این شماره فاکتور قبلاً ثبت شده است یا درخواست تکراری ارسال شده است.',
            'proforma_invoice_number.unique' => 'این شماره پیش‌فاکتور قبلاً ثبت شده است یا درخواست تکراری ارسال شده است.',
        ];
    }

    public function attributes(): array
    {
        return [
            'invoice_number' => 'شماره فاکتور',
            'proforma_invoice_number' => 'شماره پیش فاکتور',
            'customer_id' => 'مشتری',
            'issue_date' => 'تاریخ صدور',
            'due_date' => 'تاریخ سررسید',
        ];
    }
}
