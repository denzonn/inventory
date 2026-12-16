<?php

use App\Models\Customer;
use App\Models\Supplier;

it('lists, creates and updates suppliers', function () {
    $this->actingAs(userWithRole('purchasing'));

    $this->get('/suppliers')->assertOk()->assertSee('Tambah Supplier');

    $this->post('/suppliers', ['code' => 'SUP-001', 'name' => 'PT Sumber Makmur', 'payment_term_days' => 30, 'is_active' => 1])
        ->assertRedirect('/suppliers');
    $supplier = Supplier::firstWhere('code', 'SUP-001');

    $this->get('/suppliers')->assertSee('PT Sumber Makmur');
    $this->get("/suppliers/{$supplier->id}")->assertOk()->assertSee('PT Sumber Makmur')->assertSee('Riwayat PO')->assertSee('Batch Diterima');

    $this->put("/suppliers/{$supplier->id}", ['code' => 'SUP-001', 'name' => 'PT Sumber Makmur Jaya', 'payment_term_days' => 45])
        ->assertRedirect('/suppliers');
    expect($supplier->fresh())->name->toBe('PT Sumber Makmur Jaya')->payment_term_days->toBe(45);
});

it('validates suppliers and enforces permissions', function () {
    $this->actingAs(userWithRole('purchasing'))
        ->post('/suppliers', ['code' => '', 'name' => '', 'payment_term_days' => -1, 'email' => 'bukan-email'])
        ->assertSessionHasErrors(['code', 'name', 'payment_term_days', 'email']);

    $this->actingAs(userWithRole('staff-gudang'))->get('/suppliers')->assertForbidden();
});

it('lists, filters, creates and updates customers', function () {
    $this->actingAs(userWithRole('sales'));
    Customer::factory()->create(['name' => 'Toko Bandung Jaya', 'city' => 'Bandung']);
    Customer::factory()->create(['name' => 'Toko Surabaya Abadi', 'city' => 'Surabaya']);

    $this->get('/customers')->assertOk()->assertSee('Toko Bandung Jaya')->assertSee('Toko Surabaya Abadi');
    $this->get('/customers?city=Bandung')->assertSee('Toko Bandung Jaya')->assertDontSee('Toko Surabaya Abadi');

    $this->post('/customers', ['code' => 'CUST-9', 'name' => 'CV Maju', 'city' => 'Jakarta', 'is_active' => 1])->assertRedirect('/customers');
    $customer = Customer::firstWhere('code', 'CUST-9');
    $this->put("/customers/{$customer->id}", ['code' => 'CUST-9', 'name' => 'CV Maju Terus', 'city' => 'Jakarta'])->assertRedirect();
    expect($customer->fresh()->name)->toBe('CV Maju Terus');

    $this->post('/customers', ['code' => 'CUST-9', 'name' => 'X'])->assertSessionHasErrors(['code', 'city']);
    $this->actingAs(userWithRole('staff-gudang'))->post('/customers', ['code' => 'C', 'name' => 'C', 'city' => 'C'])->assertForbidden();
});
