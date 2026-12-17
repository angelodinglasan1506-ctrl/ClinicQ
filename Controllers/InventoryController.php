<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Http\Requests\Inventory\RecordStockMovementRequest;
use App\Http\Requests\Inventory\StoreInventoryItemRequest;
use App\Http\Requests\Inventory\UpdateInventoryItemRequest;
use App\Models\AuditLog;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(): View
    {
        Gate::authorize(Permission::ManageInventory->value);

        return view('clinic.inventory.index', [
            'items' => InventoryItem::query()->orderBy('name')->paginate(20),
            'lowStockCount' => InventoryItem::query()->whereColumn('quantity', '<=', 'minimum_stock')->count(),
            'expiringCount' => InventoryItem::query()
                ->whereNotNull('expires_on')
                ->whereBetween('expires_on', [today(), today()->addDays(60)])
                ->count(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', InventoryItem::class);

        return view('clinic.inventory.create');
    }

    public function store(StoreInventoryItemRequest $request): RedirectResponse
    {
        Gate::authorize('create', InventoryItem::class);
        $validated = $request->validated();

        $item = DB::transaction(function () use ($request, $validated): InventoryItem {
            $item = InventoryItem::query()->create($validated);

            if ($item->quantity > 0) {
                $item->transactions()->create([
                    'recorded_by' => $request->user()->id,
                    'type' => 'stock_in',
                    'quantity' => $item->quantity,
                    'notes' => 'Opening stock',
                ]);
            }

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'inventory.item_created',
                'subject_type' => InventoryItem::class,
                'subject_id' => $item->id,
                'metadata' => ['sku' => $item->sku],
            ]);

            return $item;
        });

        return redirect()->route('clinic.inventory.index')->with('status', "{$item->name} added to inventory.");
    }

    public function edit(InventoryItem $inventoryItem): View
    {
        Gate::authorize('view', $inventoryItem);

        return view('clinic.inventory.edit', ['item' => $inventoryItem]);
    }

    public function update(UpdateInventoryItemRequest $request, InventoryItem $inventoryItem): RedirectResponse
    {
        Gate::authorize('update', $inventoryItem);
        $inventoryItem->update($request->validated());

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => 'inventory.item_updated',
            'subject_type' => InventoryItem::class,
            'subject_id' => $inventoryItem->id,
            'metadata' => [],
        ]);

        return redirect()->route('clinic.inventory.index')->with('status', 'Inventory item updated.');
    }

    public function destroy(Request $request, InventoryItem $inventoryItem): RedirectResponse
    {
        Gate::authorize('delete', $inventoryItem);
        $inventoryItem->delete();

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => 'inventory.item_archived',
            'subject_type' => InventoryItem::class,
            'subject_id' => $inventoryItem->id,
            'metadata' => [],
        ]);

        return back()->with('status', 'Inventory item archived.');
    }

    public function recordMovement(RecordStockMovementRequest $request, InventoryItem $inventoryItem): RedirectResponse
    {
        Gate::authorize(Permission::ManageInventory->value);
        $validated = $request->validated();

        DB::transaction(function () use ($request, $inventoryItem, $validated): void {
            $item = InventoryItem::query()
                ->whereKey($inventoryItem->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($validated['type'] === 'stock_out' && $item->isExpired()) {
                throw ValidationException::withMessages([
                    'type' => 'Expired items cannot be issued.',
                ]);
            }

            if ($validated['type'] === 'stock_out' && $item->quantity < $validated['quantity']) {
                throw ValidationException::withMessages([
                    'quantity' => 'The stock-out quantity exceeds the available amount.',
                ]);
            }

            $newQuantity = $validated['type'] === 'stock_in'
                ? $item->quantity + $validated['quantity']
                : $item->quantity - $validated['quantity'];

            $item->update(['quantity' => $newQuantity]);
            InventoryTransaction::query()->create([
                'inventory_item_id' => $item->id,
                'recorded_by' => $request->user()->id,
                'type' => $validated['type'],
                'quantity' => $validated['quantity'],
                'notes' => $validated['notes'] ?? null,
            ]);

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'inventory.stock_moved',
                'subject_type' => InventoryItem::class,
                'subject_id' => $item->id,
                'metadata' => [
                    'type' => $validated['type'],
                    'quantity' => $validated['quantity'],
                ],
            ]);
        }, 3);

        return back()->with('status', 'Inventory movement recorded.');
    }
}
