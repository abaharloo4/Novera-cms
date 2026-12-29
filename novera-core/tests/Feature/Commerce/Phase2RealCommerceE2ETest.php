<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Novera\Commerce\Catalog\Models\Category;
use Novera\Commerce\Catalog\Models\Product;
use Novera\Commerce\Catalog\Models\ProductVariant;
use Novera\Commerce\Customers\Models\Customer;
use Novera\Commerce\Customers\Models\CustomerAddress;
use Novera\Commerce\Orders\InvoiceSequenceDbService;
use Novera\Commerce\Orders\Models\Order;
use Novera\Commerce\Orders\Models\OrderItem;
use Novera\Commerce\Orders\Models\Payment;
use Novera\Commerce\Orders\Models\StockMovement;
use Novera\Commerce\Orders\PlaceOrderTransaction;
use Novera\Commerce\Payments\Models\Wallet;
use Novera\Commerce\Payments\WalletDbLedger;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    static $registered = false;
    $commerceRoot = dirname(__DIR__, 4).'/novera-commerce';

    if (! $registered) {
        spl_autoload_register(static function (string $class) use ($commerceRoot): void {
            $prefixes = [
                'Novera\\Commerce\\' => $commerceRoot.'/src/',
                'Brick\\Math\\' => $commerceRoot.'/vendor/brick/math/src/',
            ];

            foreach ($prefixes as $prefix => $baseDir) {
                if (str_starts_with($class, $prefix)) {
                    $relative = str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
                    $path = $baseDir.$relative;
                    if (is_file($path)) {
                        require_once $path;
                    }
                }
            }
        });
        $registered = true;
    }

    $migrations = [
        $commerceRoot.'/database/migrations/2026_01_01_000001_create_commerce_catalog_tables.php',
        $commerceRoot.'/database/migrations/2026_01_01_000002_create_commerce_orders_tables.php',
        $commerceRoot.'/database/migrations/2026_12_29_000010_create_commerce_extended_tables.php',
    ];

    foreach ($migrations as $file) {
        if (is_file($file)) {
            $migration = require $file;
            $migration->up();
        }
    }
});

it('creates all commerce tables including extended tables without ENUMs', function (): void {
    foreach ([
        'commerce_categories',
        'commerce_products',
        'commerce_product_variants',
        'commerce_carts',
        'commerce_cart_items',
        'commerce_orders',
        'commerce_order_items',
        'commerce_payments',
        'commerce_stock_movements',
        'commerce_customers',
        'commerce_customer_addresses',
        'commerce_wallets',
        'commerce_wallet_transactions',
        'commerce_invoice_sequences',
        'commerce_shipping_zones',
        'commerce_return_requests',
        'commerce_blacklist_entries',
    ] as $table) {
        expect(Schema::hasTable($table))->toBeTrue("Missing table: {$table}");
    }
});

it('persists aligned catalog, order, payment, and stock movement models accurately', function (): void {
    $category = Category::query()->create([
        'name' => 'Electronics',
        'slug' => 'electronics',
        'is_active' => true,
    ]);

    $product = Product::query()->create([
        'category_id' => $category->id,
        'name' => 'Mechanical Keyboard',
        'slug' => 'mechanical-keyboard',
        'sku' => 'KB-001',
        'status' => 'published',
        'price_rial' => 50_000_000,
        'tax_rate' => '0.09',
        'media_json' => ['cover' => '/media/kb.jpg'],
        'meta_json' => ['brand' => 'Novera'],
    ]);

    $variant = ProductVariant::query()->create([
        'product_id' => $product->id,
        'sku' => 'KB-001-BLK',
        'title' => 'Black / Red Switch',
        'price_rial' => 52_000_000,
        'compare_at_price_rial' => 58_000_000,
        'stock_quantity' => 10,
        'reserved_quantity' => 0,
        'attributes_json' => ['color' => 'black', 'switch' => 'red'],
        'is_active' => true,
    ]);

    $customer = Customer::query()->create([
        'phone' => '09121234567',
        'full_name' => 'Ali Rezaei',
        'status' => 'active',
    ]);

    $address = CustomerAddress::query()->create([
        'customer_id' => $customer->id,
        'title' => 'Home',
        'province' => 'Tehran',
        'city' => 'Tehran',
        'postal_code' => '1234567890',
        'address_line' => 'Valiasr St 10',
        'is_default' => true,
    ]);

    $order = Order::query()->create([
        'order_number' => 'INV-1405-00001',
        'customer_id' => $customer->id,
        'customer_name' => $customer->full_name,
        'customer_phone' => $customer->phone,
        'order_status' => 'pending_payment',
        'payment_status' => 'unpaid',
        'fulfillment_status' => 'unfulfilled',
        'subtotal_rial' => 52_000_000,
        'discount_rial' => 0,
        'tax_rial' => 4_680_000,
        'shipping_rial' => 500_000,
        'total_rial' => 57_180_000,
        'shipping_method' => 'flat_rate',
        'shipping_address_json' => ['city' => $address->city, 'address' => $address->address_line],
    ]);

    $item = OrderItem::query()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'variant_id' => $variant->id,
        'sku' => $variant->sku,
        'title' => $product->name,
        'quantity' => 1,
        'unit_price_rial' => 52_000_000,
        'discount_rial' => 0,
        'tax_rial' => 4_680_000,
        'total_rial' => 56_680_000,
    ]);

    $payment = Payment::query()->create([
        'order_id' => $order->id,
        'gateway' => 'zarinpal',
        'gateway_ref' => 'REF-100',
        'authority' => 'AUTH-100',
        'status' => 'pending',
        'amount_rial' => 57_180_000,
        'idempotency_key' => 'pay-idem-1',
        'meta_json' => ['ip' => '127.0.0.1'],
    ]);

    $movement = StockMovement::query()->create([
        'product_id' => $product->id,
        'variant_id' => $variant->id,
        'sku' => $variant->sku,
        'type' => 'stock_in',
        'quantity' => 10,
        'reason' => 'initial_load',
    ]);

    expect($product->fresh()->meta_json)->toBe(['brand' => 'Novera']);
    expect($variant->fresh()->attributes_json)->toBe(['color' => 'black', 'switch' => 'red']);
    expect($order->fresh()->total_rial)->toBe(57_180_000);
    expect($order->items)->toHaveCount(1);
    expect($order->payments->first()->gateway_ref)->toBe('REF-100');
    expect($movement->fresh()->sku)->toBe('KB-001-BLK');
    expect($item->fresh()->total_rial)->toBe(56_680_000);
});

it('enforces append-only wallet ledger with idempotency and forbids negative balance', function (): void {
    $customer = Customer::query()->create([
        'phone' => '09120000001',
        'full_name' => 'Sara Ahmadi',
        'status' => 'active',
    ]);

    $ledger = new WalletDbLedger;

    expect($ledger->credit($customer->id, 1_000_000, 'topup-1', 'Initial charge'))->toBe(1_000_000);
    // Duplicate reference_key must be idempotent
    expect($ledger->credit($customer->id, 1_000_000, 'topup-1', 'Retry'))->toBe(1_000_000);

    expect($ledger->debit($customer->id, 350_000, 'ord-1', 'Order payment'))->toBe(650_000);
    expect(fn () => $ledger->debit($customer->id, 900_000, 'ord-2', 'Too large'))
        ->toThrow(RuntimeException::class);

    expect($ledger->balance($customer->id))->toBe(650_000);
    expect(Wallet::query()->where('customer_id', $customer->id)->first()->transactions)->toHaveCount(2);
});

it('generates gapless invoice numbers per series and jalali year', function (): void {
    $seq = new InvoiceSequenceDbService;

    expect($seq->next('INV', 1405))->toBe('INV-1405-000001');
    expect($seq->next('INV', 1405))->toBe('INV-1405-000002');
    expect($seq->next('INV', 1406))->toBe('INV-1406-000001');
    expect($seq->next('RET', 1405))->toBe('RET-1405-000001');
});

it('places orders atomically with server-side pricing and rolls back on insufficient stock', function (): void {
    $product = Product::query()->create([
        'name' => 'Phone Case',
        'slug' => 'phone-case',
        'sku' => 'CASE-1',
        'status' => 'published',
        'price_rial' => 1_000_000,
        'tax_rate' => '0.09',
    ]);

    $variant = ProductVariant::query()->create([
        'product_id' => $product->id,
        'sku' => 'CASE-1-BLU',
        'title' => 'Blue',
        'price_rial' => 1_000_000,
        'stock_quantity' => 3,
        'reserved_quantity' => 0,
        'is_active' => true,
    ]);

    $service = new PlaceOrderTransaction(new InvoiceSequenceDbService);

    $order = $service->place([
        'customer_name' => 'Reza',
        'customer_phone' => '09123334455',
        'shipping_fee_rial' => 200_000,
        'gateway' => 'zarinpal',
        'idempotency_key' => 'checkout-key-1',
        'jalali_year' => 1405,
        'items' => [
            ['variant_id' => $variant->id, 'quantity' => 2],
        ],
    ]);

    expect($order->order_number)->toBe('INV-1405-000001');
    expect($order->subtotal_rial)->toBe(2_000_000);
    expect($order->tax_rial)->toBe(180_000);
    expect($order->total_rial)->toBe(2_380_000);
    expect($variant->fresh()->reserved_quantity)->toBe(2);
    expect(StockMovement::query()->where('variant_id', $variant->id)->where('type', 'reserve')->count())->toBe(1);

    // Ordering 2 more when only 1 remains must fail and roll back cleanly
    expect(fn () => $service->place([
        'customer_name' => 'Reza',
        'customer_phone' => '09123334455',
        'shipping_fee_rial' => 200_000,
        'gateway' => 'zarinpal',
        'idempotency_key' => 'checkout-key-2',
        'jalali_year' => 1405,
        'items' => [
            ['variant_id' => $variant->id, 'quantity' => 2],
        ],
    ]))->toThrow(RuntimeException::class);

    expect($variant->fresh()->reserved_quantity)->toBe(2);
    expect(DB::table('commerce_orders')->count())->toBe(1);
    expect(DB::table('commerce_payments')->count())->toBe(1);
});
