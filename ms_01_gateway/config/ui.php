<?php

declare(strict_types=1);

/*
 * Web UI. Each service is called at its gateway upstream (config/gateway.php),
 * under `base`, authenticated as set by `auth`: none, jwt (a token for the
 * signed-in user) or static (the service's own token for the user's role).
 */
return [
    'services' => [
        'commodity' => ['base' => '', 'auth' => 'jwt'],
        'payment' => ['base' => '', 'auth' => 'none'],
        'retail' => ['base' => '/api', 'auth' => 'none'],
        'distribution' => ['base' => '', 'auth' => 'none'],
        'warehouse' => ['base' => '', 'auth' => 'static', 'tokens' => [
            'OWNER' => env('WAREHOUSE_OWNER_TOKEN'),
            'WAREHOUSE_MANAGER' => env('WAREHOUSE_MANAGER_TOKEN'),
        ]],
        'supplier' => ['base' => '', 'auth' => 'static', 'tokens' => [
            'OWNER' => env('SUPPLIER_OWNER_TOKEN'),
            'SUPPLIER_ADMIN' => env('SUPPLIER_ADMIN_TOKEN'),
            'WAREHOUSE_MANAGER' => env('SUPPLIER_WAREHOUSE_TOKEN'),
        ]],
    ],

    // service => menu label and pages as [route name, label, roles]
    'nav' => [
        'commodity' => ['label' => 'Komoditas', 'pages' => [
            ['commodity.items', 'Barang', ['OWNER', 'CASHIER', 'RETAIL_MANAGER', 'WAREHOUSE_MANAGER']],
            ['commodity.categories', 'Kategori', ['OWNER', 'CASHIER', 'RETAIL_MANAGER', 'WAREHOUSE_MANAGER']],
        ]],
        'payment' => ['label' => 'Pembayaran', 'pages' => [
            ['payment.payments', 'Pembayaran', ['CASHIER', 'RETAIL_MANAGER', 'OWNER']],
        ]],
        'retail' => ['label' => 'Retail', 'pages' => [
            ['retail.dashboard', 'Dashboard', ['RETAIL_MANAGER', 'OWNER']],
            ['retail.pos', 'Kasir', ['CASHIER']],
            ['retail.sales', 'Penjualan', ['CASHIER', 'RETAIL_MANAGER', 'OWNER']],
            ['retail.stock', 'Stok', ['CASHIER', 'RETAIL_MANAGER', 'OWNER']],
            ['retail.restock', 'Restock', ['RETAIL_MANAGER', 'WAREHOUSE_MANAGER', 'OWNER']],
            ['retail.products', 'Produk', ['OWNER']],
        ]],
        'distribution' => ['label' => 'Distribusi', 'pages' => [
            ['distribution.shipments', 'Pengiriman', ['WAREHOUSE_MANAGER', 'COURIER', 'RETAIL_MANAGER', 'OWNER']],
            ['distribution.couriers', 'Kurir', ['WAREHOUSE_MANAGER', 'OWNER']],
        ]],
        'warehouse' => ['label' => 'Gudang', 'pages' => [
            ['warehouse.stocks', 'Stok', ['WAREHOUSE_MANAGER', 'OWNER']],
            ['warehouse.warehouses', 'Gudang', ['OWNER']],
            ['warehouse.movements', 'Pergerakan', ['WAREHOUSE_MANAGER']],
            ['warehouse.restock', 'Permintaan Restock', ['WAREHOUSE_MANAGER']],
            ['warehouse.purchasing', 'Pembelian', ['WAREHOUSE_MANAGER']],
        ]],
        'supplier' => ['label' => 'Supplier', 'pages' => [
            ['supplier.orders', 'Purchase Order', ['SUPPLIER_ADMIN', 'WAREHOUSE_MANAGER', 'OWNER']],
            ['supplier.products', 'Katalog', ['SUPPLIER_ADMIN', 'OWNER', 'WAREHOUSE_MANAGER']],
            ['supplier.suppliers', 'Supplier', ['OWNER']],
        ]],
    ],
];
