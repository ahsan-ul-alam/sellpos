<?php

use App\Http\Middleware\BlockWritesInDemo;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;

beforeEach(function () {
    Setting::flush();
    $this->user = User::factory()->create(['password' => 'secret-pass']);
    $this->product = Product::create([
        'name' => 'Rice 5kg', 'sku' => 'R5', 'unit' => 'pcs',
        'cost_price' => 380, 'sell_price' => 420, 'stock' => 10, 'alert_quantity' => 2,
    ]);
});

test('demo mode blocks adding, editing and deleting', function () {
    config(['app.demo' => true]);
    $this->actingAs($this->user);

    $this->from('/products')
        ->put("/products/{$this->product->id}", ['name' => 'Changed'])
        ->assertRedirect('/products')
        ->assertSessionHasErrors('demo')
        ->assertSessionHas('error', BlockWritesInDemo::MESSAGE);

    $this->delete("/products/{$this->product->id}")->assertSessionHasErrors('demo');
    $this->post('/customers', ['name' => 'New'])->assertSessionHasErrors('demo');
    $this->put('/settings', ['store_name' => 'Hacked'])->assertSessionHasErrors('demo');
    $this->post('/pos', [
        'items' => [['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 420]],
        'received' => 420,
        'payment_method' => 'cash',
    ])->assertSessionHasErrors('demo');

    expect($this->product->fresh()->name)->toBe('Rice 5kg')
        ->and($this->product->fresh()->stock)->toBe(10.0)
        ->and(Customer::count())->toBe(0)
        ->and(Sale::count())->toBe(0);
});

test('demo mode still lets people view pages and sign in and out', function () {
    config(['app.demo' => true]);

    $this->post('/login', ['email' => $this->user->email, 'password' => 'secret-pass'])
        ->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($this->user);

    $this->get('/products')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('demo', true));

    $this->post('/logout');
    $this->assertGuest();
});

test('demo mode answers JSON requests with 403', function () {
    config(['app.demo' => true]);
    $this->actingAs($this->user);

    $this->deleteJson("/products/{$this->product->id}")
        ->assertForbidden()
        ->assertJson(['message' => BlockWritesInDemo::MESSAGE]);
});

test('changes work normally when demo mode is off', function () {
    config(['app.demo' => false]);
    $this->actingAs($this->user);

    $this->post('/customers', ['name' => 'Rahim'])->assertSessionHasNoErrors();

    expect(Customer::count())->toBe(1);
});
