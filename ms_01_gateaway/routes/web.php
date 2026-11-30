<?php

declare(strict_types=1);

use App\Livewire\Commodity\Categories;
use App\Livewire\Commodity\Items;
use App\Livewire\Distribution\Couriers;
use App\Livewire\Distribution\Shipments;
use App\Livewire\Login;
use App\Livewire\Payment\Payments;
use App\Livewire\Retail\Dashboard;
use App\Livewire\Retail\Pos;
use App\Livewire\Retail\Products;
use App\Livewire\Retail\Restock;
use App\Livewire\Retail\Sales;
use App\Livewire\Retail\Stock;
use App\Livewire\Supplier\Orders;
use App\Livewire\Supplier\Suppliers;
use App\Livewire\Warehouse\Movements;
use App\Livewire\Warehouse\Purchasing;
use App\Livewire\Warehouse\RestockOrders;
use App\Livewire\Warehouse\Stocks;
use App\Livewire\Warehouse\Warehouses;
use App\Support\Ui\Viewer;
use Illuminate\Support\Facades\Route;

Route::livewire('login', Login::class)->name('login');

Route::post('logout', function (Viewer $viewer) {
    $viewer->logout();

    return redirect()->route('login');
})->name('logout');

// Send each user to the first page their role may open.
Route::get('/', function (Viewer $viewer) {
    if (! $viewer->check()) {
        return redirect()->route('login');
    }

    $page = collect(config('ui.nav'))->flatMap(fn (array $section) => $section['pages'])
        ->first(fn (array $page) => $viewer->is(...$page[2]));

    return redirect()->route($page[0]);
})->name('home');

Route::prefix('commodity')->name('commodity.')->group(function (): void {
    Route::livewire('items', Items::class)->name('items');
    Route::livewire('categories', Categories::class)->name('categories');
});

Route::prefix('payment')->name('payment.')->group(function (): void {
    Route::livewire('payments', Payments::class)->name('payments');
});

Route::prefix('retail')->name('retail.')->group(function (): void {
    Route::livewire('dashboard', Dashboard::class)->name('dashboard');
    Route::livewire('pos', Pos::class)->name('pos');
    Route::livewire('sales', Sales::class)->name('sales');
    Route::livewire('stock', Stock::class)->name('stock');
    Route::livewire('restock', Restock::class)->name('restock');
    Route::livewire('products', Products::class)->name('products');
});

Route::prefix('distribution')->name('distribution.')->group(function (): void {
    Route::livewire('shipments', Shipments::class)->name('shipments');
    Route::livewire('couriers', Couriers::class)->name('couriers');
});

Route::prefix('warehouse')->name('warehouse.')->group(function (): void {
    Route::livewire('stocks', Stocks::class)->name('stocks');
    Route::livewire('warehouses', Warehouses::class)->name('warehouses');
    Route::livewire('movements', Movements::class)->name('movements');
    Route::livewire('restock', RestockOrders::class)->name('restock');
    Route::livewire('purchasing', Purchasing::class)->name('purchasing');
});

Route::prefix('supplier')->name('supplier.')->group(function (): void {
    Route::livewire('orders', Orders::class)->name('orders');
    Route::livewire('products', App\Livewire\Supplier\Products::class)->name('products');
    Route::livewire('suppliers', Suppliers::class)->name('suppliers');
});
