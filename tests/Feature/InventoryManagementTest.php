<?php

use App\Enums\UserRole;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('rejects stock movement that would create a negative quantity', function () {
    $staff = User::factory()->create();
    $staff->role = UserRole::Nurse;
    $staff->save();
    $item = InventoryItem::query()->create([
        'sku' => 'GAUZE-1',
        'name' => 'Sterile gauze',
        'category' => 'First aid',
        'unit' => 'packs',
        'quantity' => 2,
        'minimum_stock' => 1,
    ]);

    $response = $this->actingAs($staff)->post(route('clinic.inventory.movements.store', $item), [
        'type' => 'stock_out',
        'quantity' => 3,
    ]);

    $response->assertInvalid(['quantity' => 'The stock-out quantity exceeds the available amount.']);
    expect($item->fresh()->quantity)->toBe(2);
    $this->assertDatabaseCount('inventory_transactions', 0);
});

it('increases inventory quantity and records stock-in movements', function () {
    $this->freezeTime();

    $staff = User::factory()->create();
    $staff->role = UserRole::Nurse;
    $staff->save();
    $item = InventoryItem::query()->create([
        'sku' => 'GAUZE-STOCK-IN',
        'name' => 'Sterile gauze packs',
        'category' => 'First aid',
        'unit' => 'packs',
        'quantity' => 100,
        'minimum_stock' => 10,
    ]);

    $response = $this->actingAs($staff)->post(route('clinic.inventory.movements.store', $item), [
        'type' => 'stock_in',
        'quantity' => 50,
    ]);

    $response->assertRedirect();
    expect($item->fresh()->quantity)->toBe(150);
    $this->assertDatabaseHas('inventory_transactions', [
        'inventory_item_id' => $item->id,
        'recorded_by' => $staff->id,
        'type' => 'stock_in',
        'quantity' => 50,
    ]);
});

it('shows low-stock and upcoming-expiry inventory indicators', function () {
    $this->freezeTime();

    $staff = User::factory()->create();
    $staff->role = UserRole::Nurse;
    $staff->save();
    InventoryItem::query()->create([
        'sku' => 'LOW-EXPIRING',
        'name' => 'Low stock first-aid kit',
        'category' => 'First aid',
        'unit' => 'kits',
        'quantity' => 2,
        'minimum_stock' => 3,
        'expires_on' => today()->addDays(30),
    ]);
    InventoryItem::query()->create([
        'sku' => 'NORMAL-STOCK',
        'name' => 'Regular first-aid kit',
        'category' => 'First aid',
        'unit' => 'kits',
        'quantity' => 10,
        'minimum_stock' => 2,
        'expires_on' => today()->addDays(61),
    ]);

    $this->actingAs($staff)
        ->get(route('clinic.inventory.index'))
        ->assertOk()
        ->assertViewHas('lowStockCount', 1)
        ->assertViewHas('expiringCount', 1);
});

it('allows nurses and doctors to record valid stock movements', function (UserRole $role) {
    $staff = User::factory()->create();
    $staff->role = $role;
    $staff->save();
    $item = InventoryItem::query()->create([
        'sku' => 'BANDAGE-1',
        'name' => 'Bandage rolls',
        'category' => 'First aid',
        'unit' => 'rolls',
        'quantity' => 8,
        'minimum_stock' => 2,
        'expires_on' => today()->addYear(),
    ]);

    $response = $this->actingAs($staff)->post(route('clinic.inventory.movements.store', $item), [
        'type' => 'stock_out',
        'quantity' => 3,
        'notes' => 'Used during clinic service.',
    ]);

    $response->assertRedirect();
    expect($item->fresh()->quantity)->toBe(5);
    $this->assertDatabaseHas('inventory_transactions', [
        'inventory_item_id' => $item->id,
        'recorded_by' => $staff->id,
        'type' => 'stock_out',
        'quantity' => 3,
    ]);
})->with([
    'nurse' => UserRole::Nurse,
    'doctor' => UserRole::Doctor,
]);

it('does not issue expired inventory', function () {
    $this->freezeTime();

    $staff = User::factory()->create();
    $staff->role = UserRole::Nurse;
    $staff->save();
    $item = InventoryItem::query()->create([
        'sku' => 'EXPIRED-1',
        'name' => 'Expired medicine',
        'category' => 'Medicine',
        'unit' => 'bottles',
        'quantity' => 4,
        'minimum_stock' => 1,
        'expires_on' => today()->subDay(),
    ]);

    $response = $this->actingAs($staff)->post(route('clinic.inventory.movements.store', $item), [
        'type' => 'stock_out',
        'quantity' => 1,
    ]);

    $response->assertInvalid(['type' => 'Expired items cannot be issued.']);
    expect($item->fresh()->quantity)->toBe(4);
    $this->assertDatabaseCount('inventory_transactions', 0);
});
