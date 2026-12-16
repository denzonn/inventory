<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;

it('renders the category tree and unit tab', function () {
    $parent = Category::factory()->create(['name' => 'Elektronik']);
    Category::factory()->create(['name' => 'Kabel', 'parent_id' => $parent->id]);
    Unit::factory()->create(['code' => 'KARTON', 'name' => 'Karton']);

    $this->actingAs(userWithRole('super-admin'))
        ->get('/categories')
        ->assertOk()
        ->assertSee('Elektronik')
        ->assertSee('Kabel')
        ->assertSee('KARTON');
});

it('creates, updates and deletes categories and prevents cycles', function () {
    $this->actingAs(userWithRole('purchasing'));

    $this->post('/categories', ['name' => 'Alat Tulis'])->assertRedirect();
    $parent = Category::firstWhere('name', 'Alat Tulis');
    $this->post('/categories', ['name' => 'Pulpen', 'parent_id' => $parent->id])->assertRedirect();
    $child = Category::firstWhere('name', 'Pulpen');

    $this->put("/categories/{$parent->id}", ['name' => 'ATK', 'parent_id' => $child->id])->assertSessionHasErrors('parent_id');
    $this->put("/categories/{$parent->id}", ['name' => 'ATK'])->assertRedirect();
    expect($parent->fresh()->name)->toBe('ATK');

    // purchasing tidak punya master.delete
    $this->delete("/categories/{$child->id}")->assertForbidden();
});

it('blocks deleting categories that still have children or products', function () {
    $this->actingAs(userWithRole('super-admin'));
    $parent = Category::factory()->create();
    $child = Category::factory()->create(['parent_id' => $parent->id]);
    Product::factory()->create(['category_id' => $child->id]);

    $this->delete("/categories/{$parent->id}")->assertRedirect();
    $this->delete("/categories/{$child->id}")->assertRedirect();
    expect(Category::count())->toBe(2);
});

it('manages units', function () {
    $this->actingAs(userWithRole('super-admin'));

    $this->post('/units', ['code' => 'LUSIN', 'name' => 'Lusin'])->assertRedirect('/categories?tab=satuan');
    $unit = Unit::firstWhere('code', 'LUSIN');
    $this->post('/units', ['code' => 'LUSIN', 'name' => 'Dobel'])->assertSessionHasErrors('code', null, 'unit');

    $this->put("/units/{$unit->id}", ['code' => 'LUSIN', 'name' => 'Lusin (12)'])->assertRedirect();
    expect($unit->fresh()->name)->toBe('Lusin (12)');

    $used = Product::factory()->create()->baseUnit;
    $this->delete("/units/{$used->id}")->assertSessionHas('error');
    $this->delete("/units/{$unit->id}")->assertSessionHas('status');
    expect(Unit::find($unit->id))->toBeNull()->and(Unit::find($used->id))->not->toBeNull();
});
