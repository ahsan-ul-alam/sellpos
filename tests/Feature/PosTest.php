<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Setting::flush();
    $this->actingAs(User::factory()->create());
    $this->product = Product::create([
        'name' => 'Rice 5kg', 'sku' => 'R5', 'unit' => 'pcs',
        'cost_price' => 380, 'sell_price' => 420, 'stock' => 10, 'alert_quantity' => 2,
    ]);
    $this->customer = Customer::create(['name' => 'Rahim', 'phone' => '0171']);
});

test('every page renders', function (string $url) {
    $this->get($url)->assertOk();
})->with([
    '/', '/pos', '/sales', '/orders', '/orders/create', '/customers', '/dues',
    '/products', '/purchases', '/purchases/create', '/expenses', '/reports', '/settings',
]);

test('a cash sale takes stock out and shows change on the receipt', function () {
    $this->post('/pos', [
        'items' => [['product_id' => $this->product->id, 'quantity' => 2, 'unit_price' => 420]],
        'discount' => 40,
        'received' => 1000,
        'payment_method' => 'cash',
    ])->assertRedirect();

    $sale = Sale::sole();

    expect($sale->invoice_no)->toBe('INV-000001')
        ->and($sale->total)->toBe(800.0)
        ->and($sale->paid)->toBe(800.0)
        ->and($sale->received)->toBe(1000.0)
        ->and($sale->due)->toBe(0.0)
        ->and($this->product->fresh()->stock)->toBe(8.0)
        ->and(Payment::sum('amount'))->toEqual(800);

    $this->get("/sales/{$sale->id}")->assertOk();
});

test('tax from settings is added to the total', function () {
    Setting::put(['tax_rate' => '5']);

    $this->post('/pos', [
        'items' => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 400]],
        'received' => 420,
        'payment_method' => 'card',
    ]);

    expect(Sale::sole())->tax->toBe(20.0)->total->toBe(420.0)->due->toBe(0.0);
});

test('a sale on credit needs a customer', function () {
    $this->post('/pos', [
        'items' => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 420]],
        'received' => 100,
        'payment_method' => 'cash',
    ])->assertSessionHasErrors('customer_id');

    expect(Sale::count())->toBe(0)
        ->and($this->product->fresh()->stock)->toBe(10.0);
});

test('selling more than the stock is refused', function () {
    $this->post('/pos', [
        'items' => [['product_id' => $this->product->id, 'quantity' => 11, 'unit_price' => 420]],
        'received' => 5000,
        'payment_method' => 'cash',
    ])->assertSessionHasErrors('items');

    expect(Sale::count())->toBe(0);
});

test('collecting a due settles the oldest invoices first', function () {
    foreach ([2, 1] as $daysAgo) {
        $this->post('/pos', [
            'items' => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 420]],
            'customer_id' => $this->customer->id,
            'received' => 20,
            'payment_method' => 'cash',
        ]);
        Sale::latest('id')->first()?->update(['sold_at' => now()->subDays($daysAgo)]);
    }

    expect((float) Sale::sum('due'))->toBe(800.0);

    $this->post("/customers/{$this->customer->id}/payments", ['amount' => 500, 'method' => 'mobile'])
        ->assertSessionHasNoErrors();

    [$older, $newer] = Sale::orderBy('sold_at')->get()->all();

    expect($older->due)->toBe(0.0)->and($older->status)->toBe('paid')
        ->and($newer->due)->toBe(300.0)->and($newer->status)->toBe('partial');

    $this->post("/customers/{$this->customer->id}/payments", ['amount' => 301, 'method' => 'cash'])
        ->assertSessionHasErrors('amount');
});

test('an order is billed with its advance when delivered', function () {
    $this->post('/orders', [
        'customer_id' => $this->customer->id,
        'items' => [['product_id' => $this->product->id, 'quantity' => 3, 'unit_price' => 420]],
        'advance' => 500,
        'advance_method' => 'mobile',
    ])->assertRedirect();

    $order = Order::sole();
    expect($order->order_no)->toBe('ORD-00001')
        ->and($order->total)->toBe(1260.0)
        ->and($this->product->fresh()->stock)->toBe(10.0);

    $this->patch("/orders/{$order->id}/status", ['status' => 'ready'])->assertSessionHasNoErrors();

    $this->post("/orders/{$order->id}/complete", ['received' => 600, 'method' => 'cash'])->assertRedirect();

    $sale = Sale::sole();
    expect($order->fresh()->status)->toBe('completed')
        ->and($order->fresh()->sale_id)->toBe($sale->id)
        ->and($sale->paid)->toBe(1100.0)
        ->and($sale->due)->toBe(160.0)
        ->and($sale->payments()->count())->toBe(2)
        ->and($this->product->fresh()->stock)->toBe(7.0);

    $this->post("/orders/{$order->id}/complete", ['received' => 0, 'method' => 'cash'])
        ->assertSessionHasErrors('status');
});

test('a purchase adds stock and updates the cost price', function () {
    $this->post('/purchases', [
        'supplier' => 'ACI',
        'purchased_at' => now()->toDateString(),
        'items' => [['product_id' => $this->product->id, 'quantity' => 5, 'unit_cost' => 390]],
    ])->assertRedirect();

    expect($this->product->fresh())->stock->toBe(15.0)->cost_price->toBe(390.0);
});

test('a product photo can be uploaded, replaced and removed', function () {
    Storage::fake('public');

    $this->post("/products/{$this->product->id}", [
        '_method' => 'put',
        'name' => 'Rice 5kg', 'unit' => 'pcs', 'cost_price' => 380, 'sell_price' => 420,
        'stock' => 10, 'alert_quantity' => 2, 'is_active' => '1',
        'photo' => UploadedFile::fake()->image('rice.jpg', 200, 200),
    ])->assertSessionHasNoErrors();

    $path = $this->product->fresh()->getAttributes()['image'];
    Storage::disk('public')->assertExists($path);
    expect($this->product->fresh()->image_url)->toBe('/storage/'.$path);

    $this->post("/products/{$this->product->id}", [
        '_method' => 'put',
        'name' => 'Rice 5kg', 'unit' => 'pcs', 'cost_price' => 380, 'sell_price' => 420,
        'stock' => 10, 'alert_quantity' => 2, 'remove_photo' => '1',
    ])->assertSessionHasNoErrors();

    Storage::disk('public')->assertMissing($path);
    expect($this->product->fresh()->image_url)->toBeNull();
});

test('the theme can be changed, but only to a known theme', function () {
    $this->put('/settings/theme', ['theme' => 'forest'])->assertSessionHasNoErrors();
    expect(Setting::store()['theme'])->toBe('forest');

    $this->put('/settings/theme', ['theme' => 'neon'])->assertSessionHasErrors('theme');
    expect(Setting::store()['theme'])->toBe('forest');

    $this->get('/')->assertSee('data-theme="forest"', false);
});

test('a store logo can be uploaded, replaced and removed', function () {
    Storage::fake('public');

    $this->post('/settings/logo', ['logo' => UploadedFile::fake()->image('logo.png', 300, 300)])
        ->assertSessionHasNoErrors();
    $first = Setting::store()['store_logo'];
    Storage::disk('public')->assertExists($first);
    expect(Setting::store()['logo_url'])->toBe('/storage/'.$first);

    $this->post('/settings/logo', ['logo' => UploadedFile::fake()->image('new.png')]);
    Storage::disk('public')->assertMissing($first);

    $this->delete('/settings/logo')->assertSessionHasNoErrors();
    expect(Setting::store())->store_logo->toBe('')->logo_url->toBe('');

    $this->post('/settings/logo', ['logo' => UploadedFile::fake()->create('x.pdf', 5, 'application/pdf')])
        ->assertSessionHasErrors('logo');
});

test('a photo can be set straight from the product list', function () {
    Storage::fake('public');

    $this->post("/products/{$this->product->id}/photo", [
        'photo' => UploadedFile::fake()->image('a.jpg'),
    ])->assertSessionHasNoErrors();
    $first = $this->product->fresh()->getAttributes()['image'];

    $this->post("/products/{$this->product->id}/photo", [
        'photo' => UploadedFile::fake()->image('b.jpg'),
    ])->assertSessionHasNoErrors();
    $second = $this->product->fresh()->getAttributes()['image'];

    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($second);

    $this->post("/products/{$this->product->id}/photo", [
        'photo' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
    ])->assertSessionHasErrors('photo');
});

test('a customer with sales cannot be deleted', function () {
    $this->post('/pos', [
        'items' => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 420]],
        'customer_id' => $this->customer->id,
        'received' => 420,
        'payment_method' => 'cash',
    ]);

    $this->delete("/customers/{$this->customer->id}")->assertSessionHas('error');
    expect(Customer::count())->toBe(1);
});
