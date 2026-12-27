<?php

return [
    /*
    | Block orders for more units than are in stock (and require a size/colour
    | to be chosen on variable products). Turn off with SHOP_ENFORCE_STOCK=false
    | in .env if your stock counts are not kept up to date yet.
    */
    'enforce_stock_on_order' => env('SHOP_ENFORCE_STOCK', true),

    /*
    | While a customer is paying online (Paystack / OPay), their items are held
    | for this many minutes so nobody else can buy the last one. If they don't
    | pay in time the items can be bought by others again.
    */
    'payment_hold_minutes' => (int) env('SHOP_PAYMENT_HOLD_MINUTES', 20),

    /*
    | Logistics marketplace couriers at checkout (Dispatch › Logistics). Off: customers
    | only see GozakMart's normal shipping. Set LOGISTICS_COURIERS_ENABLED=true to offer them.
    */
    'logistics_couriers_enabled' => (bool) env('LOGISTICS_COURIERS_ENABLED', false),

    /*
    | Customer-facing website(s) built on this API (the Next.js shop at shop.gozakmart.ng).
    | After paying, Paystack/OPay send the shopper back here only when the
    | return address starts with one of these. Comma-separated in .env.
    */
    'storefront_urls' => array_values(array_filter(array_map(
        fn ($u) => rtrim(trim($u), '/'),
        explode(',', env('STOREFRONT_URLS', 'https://shop.gozakmart.ng,https://gozakmart.ng,https://www.gozakmart.ng,http://localhost:3000'))
    ))),
];
