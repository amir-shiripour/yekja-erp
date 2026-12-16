<?php

return [
    'label' => 'فروشگاه',
    'description' => 'گردش‌کارهای مرتبط با سفارش‌ها، محصولات و فروشندگان',
    'settings_permission' => 'market.settings.manage',
    'settings_route' => 'user.settings.market.general',
    'url_prefixes' => ['user/market', 'user/settings/market', 'market'],
    'order' => 98,
    'classifiers' => [
        'key_prefixes' => ['market_'],
        'event_prefixes' => ['market_'],
    ],
];
