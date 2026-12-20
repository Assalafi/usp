<?php

namespace App\Http\Controllers;

use App\Support\PortalPermission;
use App\Support\IdCardAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class IdCardInventoryController extends Controller
{
    public function data(Request $request)
    {
        $this->authorizeAction('inventory');

        try {
            $perPage = max(10, min(100, (int) $request->input('per_page', 25)));
            $itemPage = max(1, (int) $request->input('item_page', 1));
            $damagePage = max(1, (int) $request->input('damage_page', 1));
            $filters = $this->filters($request);

            $itemsQuery = $this->itemsQuery($filters);
            $damageQuery = $this->damageQuery($filters);
            $itemTotal = (clone $itemsQuery)->count();
            $damageTotal = (clone $damageQuery)->count();

            $items = (clone $itemsQuery)
                ->orderByDesc('received_on')->orderByDesc('id')
                ->forPage($itemPage, $perPage)->get()
                ->map(fn ($row) => $this->itemPayload($row))->values();
            $damage = (clone $damageQuery)
                ->orderByDesc('date_to')->orderByDesc('id')
                ->forPage($damagePage, $perPage)->get()
                ->map(fn ($row) => $this->damagePayload($row))->values();

            $summary = $this->summary($filters);

            return response()->json([
                'items' => $items,
                'damage' => $damage,
                'summary' => $summary,
                'pagination' => [
                    'items' => ['page' => $itemPage, 'per_page' => $perPage, 'total' => $itemTotal, 'last_page' => max(1, (int) ceil($itemTotal / $perPage))],
                    'damage' => ['page' => $damagePage, 'per_page' => $perPage, 'total' => $damageTotal, 'last_page' => max(1, (int) ceil($damageTotal / $perPage))],
                ],
            ]);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => 'The ID-card inventory could not be loaded. Please try again.'], 500);
        }
    }

    public function storeItem(Request $request)
    {
        $this->authorizeAction('inventory_item_create');

        $validator = Validator::make($request->all(), [
            'item_name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'in:student,staff,both'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'expected_production' => ['required', 'integer', 'min:1', 'max:10000000'],
            'received_on' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:3000'],
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Please complete the item details.', 'errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();
        $id = DB::transaction(function () use ($data) {
            return DB::table('student_id_card_inventory_items')->insertGetId([
                'item_name' => trim($data['item_name']),
                'category' => $data['category'],
                'quantity' => (int) $data['quantity'],
                'expected_production' => (int) $data['expected_production'],
                'received_on' => $data['received_on'],
                'reference' => $this->nullableString($data['reference'] ?? null),
                'description' => $this->nullableString($data['description'] ?? null),
                'status' => 'active',
                'created_by' => $this->actor(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        IdCardAudit::record('inventory_stock_received', 'inventory_item', $id, ['item_name' => trim($data['item_name']), 'quantity' => (int) $data['quantity'], 'expected_production' => (int) $data['expected_production']]);

        return response()->json(['message' => 'Inventory item added successfully.', 'id' => $id], 201);
    }

    public function storeDamage(Request $request)
    {
        $this->authorizeAction('inventory_damage_create');

        $validator = Validator::make($request->all(), [
            'category' => ['required', 'in:student,staff,both'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
            'description' => ['required', 'string', 'max:3000'],
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Please complete the damage record details.', 'errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();
        $quantity = (int) $data['quantity'];
        $available = $this->availableCapacity();
        if ($quantity > $available) {
            $message = $available > 0
                ? "Only {$available} card(s) remain available. The requested quantity is {$quantity}. Reduce the quantity or add another card batch first."
                : 'No active card stock is recorded yet, or all recorded cards have already been generated or marked damaged. Add a batch under “Items received” before recording damage.';
            return response()->json([
                'message' => $message,
            ], 422);
        }

        $id = DB::transaction(function () use ($data, $quantity) {
            return DB::table('student_id_card_damage_records')->insertGetId([
                'category' => $data['category'],
                'quantity' => $quantity,
                'date_from' => $data['date_from'],
                'date_to' => $data['date_to'],
                'description' => trim($data['description']),
                'status' => 'active',
                'created_by' => $this->actor(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        IdCardAudit::record('inventory_damage_recorded', 'inventory_damage', $id, ['quantity' => $quantity, 'category' => $data['category'], 'date_from' => $data['date_from'], 'date_to' => $data['date_to']]);

        return response()->json(['message' => 'Damaged cards recorded successfully.', 'id' => $id], 201);
    }

    public function cancel(Request $request, string $type, int $id)
    {
        $this->authorizeAction('inventory_cancel');
        if (!in_array($type, ['item', 'damage'], true)) {
            return response()->json(['message' => 'That inventory record type is not recognised.'], 422);
        }

        $table = $type === 'item' ? 'student_id_card_inventory_items' : 'student_id_card_damage_records';
        $updated = DB::transaction(function () use ($table, $id) {
            $record = DB::table($table)->where('id', $id)->where('status', 'active')->lockForUpdate()->first();
            if (!$record) {
                return 0;
            }
            return DB::table($table)->where('id', $id)->update([
                'status' => 'cancelled',
                'cancelled_by' => $this->actor(),
                'cancelled_at' => now(),
                'updated_at' => now(),
            ]);
        });

        if (!$updated) {
            return response()->json(['message' => 'This record is already cancelled or could not be found.'], 404);
        }
        IdCardAudit::record('inventory_record_cancelled', $type === 'item' ? 'inventory_item' : 'inventory_damage', $id);
        return response()->json(['message' => 'Inventory record cancelled. The quantity has been removed from active totals.']);
    }

    private function filters(Request $request): array
    {
        $category = (string) $request->input('category', 'all');
        return [
            'search' => trim((string) $request->input('search', '')),
            'category' => in_array($category, ['student', 'staff', 'both'], true) ? $category : 'all',
            'date_from' => $request->filled('date_from') ? (string) $request->input('date_from') : null,
            'date_to' => $request->filled('date_to') ? (string) $request->input('date_to') : null,
            'include_cancelled' => $request->boolean('include_cancelled'),
        ];
    }

    private function itemsQuery(array $filters)
    {
        return DB::table('student_id_card_inventory_items')
            ->when(!$filters['include_cancelled'], fn ($q) => $q->where('status', 'active'))
            ->when($filters['category'] !== 'all', fn ($q) => $q->whereIn('category', [$filters['category'], 'both']))
            ->when($filters['date_from'], fn ($q, $date) => $q->whereDate('received_on', '>=', $date))
            ->when($filters['date_to'], fn ($q, $date) => $q->whereDate('received_on', '<=', $date))
            ->when($filters['search'], function ($q, $search) {
                $like = '%' . addcslashes($search, '%_') . '%';
                $q->where(function ($inner) use ($like) {
                    $inner->where('item_name', 'like', $like)->orWhere('reference', 'like', $like)->orWhere('description', 'like', $like);
                });
            });
    }

    private function damageQuery(array $filters)
    {
        return DB::table('student_id_card_damage_records')
            ->when(!$filters['include_cancelled'], fn ($q) => $q->where('status', 'active'))
            ->when($filters['category'] !== 'all', fn ($q) => $q->whereIn('category', [$filters['category'], 'both']))
            ->when($filters['date_from'], fn ($q, $date) => $q->whereDate('date_to', '>=', $date))
            ->when($filters['date_to'], fn ($q, $date) => $q->whereDate('date_from', '<=', $date))
            ->when($filters['search'], function ($q, $search) {
                $like = '%' . addcslashes($search, '%_') . '%';
                $q->where('description', 'like', $like);
            });
    }

    private function summary(array $filters): array
    {
        $items = $this->itemsQuery(array_merge($filters, ['include_cancelled' => false]));
        $damage = $this->damageQuery(array_merge($filters, ['include_cancelled' => false]));
        $received = (int) ((clone $items)->sum('quantity'));
        $expected = (int) ((clone $items)->sum('expected_production'));
        $damaged = (int) ((clone $damage)->sum('quantity'));
        $generated = $this->generatedCount($filters);
        return [
            'received_units' => $received,
            'expected_production' => $expected,
            'generated_cards' => $generated,
            'damaged_cards' => $damaged,
            'available_capacity' => max(0, $expected - $generated - $damaged),
            'active_items' => (int) ((clone $items)->count()),
            'active_damage_records' => (int) ((clone $damage)->count()),
        ];
    }

    private function generatedCount(array $filters): int
    {
        $count = 0;
        if (Schema::hasTable('student_id_card_generations')) {
            $count += (int) DB::table('student_id_card_generations')->whereNotNull('generated_at')
                ->when($filters['date_from'], fn ($q, $date) => $q->whereDate('generated_at', '>=', $date))
                ->when($filters['date_to'], fn ($q, $date) => $q->whereDate('generated_at', '<=', $date))->count();
        }
        if (Schema::hasTable('staff_id_card_generations')) {
            $count += (int) DB::table('staff_id_card_generations')->whereNotNull('generated_at')
                ->when($filters['date_from'], fn ($q, $date) => $q->whereDate('generated_at', '>=', $date))
                ->when($filters['date_to'], fn ($q, $date) => $q->whereDate('generated_at', '<=', $date))->count();
        }
        return $count;
    }

    private function availableCapacity(): int
    {
        $filters = ['search' => '', 'category' => 'all', 'date_from' => null, 'date_to' => null, 'include_cancelled' => false];
        $items = (int) $this->itemsQuery($filters)->sum('expected_production');
        $damage = (int) $this->damageQuery($filters)->sum('quantity');
        return max(0, $items - $this->generatedCount($filters) - $damage);
    }

    private function itemPayload($row): array
    {
        return [
            'id' => (int) $row->id,
            'item_name' => (string) $row->item_name,
            'category' => (string) $row->category,
            'quantity' => (int) $row->quantity,
            'expected_production' => (int) $row->expected_production,
            'received_on' => (string) $row->received_on,
            'reference' => $row->reference ? (string) $row->reference : null,
            'description' => $row->description ? (string) $row->description : null,
            'status' => (string) $row->status,
            'created_by' => $row->created_by ? (string) $row->created_by : null,
        ];
    }

    private function damagePayload($row): array
    {
        return [
            'id' => (int) $row->id,
            'category' => (string) $row->category,
            'quantity' => (int) $row->quantity,
            'date_from' => (string) $row->date_from,
            'date_to' => (string) $row->date_to,
            'description' => (string) $row->description,
            'status' => (string) $row->status,
            'created_by' => $row->created_by ? (string) $row->created_by : null,
        ];
    }

    private function actor(): string
    {
        return (string) (session('username') ?: session('user_id') ?: session('email') ?: 'system');
    }

    private function nullableString($value): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }

    private function authorizeAction(string $action): void
    {
        if (!session()->has('log')) {
            abort(401, 'Please sign in again.');
        }
        if (strtoupper((string) session('accType')) === 'ADMIN' || PortalPermission::allows('/student id card', $action)) {
            return;
        }
        abort(403, 'You do not have permission to use ID-card inventory.');
    }
}
