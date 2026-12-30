<?php

namespace Modules\ContractForge\Support;

/**
 * Single source of truth for the ContractForge quick-access menu.
 */
class ContractAdminNavigation
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function quickAccessItems(string $activeKey = ''): array
    {
        $items = [
            [
                'key' => 'contracts',
                'label' => 'قراردادهای صادر شده',
                'description' => 'مشاهده، چاپ و پیگیری قراردادها',
                'href' => route('user.contracts.index'),
                'variant' => 'indigo',
                'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
            ],
            [
                'key' => 'templates',
                'label' => 'قالب‌های قرارداد',
                'description' => 'طراحی و ویرایش قالب‌ها',
                'href' => route('user.contracts.templates.index'),
                'variant' => 'emerald',
                'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/></svg>',
            ],
            [
                'key' => 'attachments',
                'label' => 'پیوست‌های قرارداد',
                'description' => 'مهر، لوگو، فایل و متن پیوست',
                'href' => route('user.contracts.attachments.index'),
                'variant' => 'purple',
                'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>',
            ],
            [
                'key' => 'rules',
                'label' => 'قوانین تولید خودکار',
                'description' => 'شرایط صدور خودکار قرارداد',
                'href' => route('user.contracts.rules.index'),
                'variant' => 'sky',
                'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>',
            ],
            [
                'key' => 'settings',
                'label' => 'تنظیمات قرارداد و امضا',
                'description' => 'شماره‌گذاری، امضای پیش‌فرض و OTP',
                'href' => route('user.contracts.settings.edit'),
                'variant' => 'amber',
                'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
            ],
        ];

        foreach ($items as &$item) {
            if ($item['key'] === $activeKey) {
                $item['active'] = true;
            }
            unset($item['key']);
        }
        unset($item);

        return $items;
    }
}
