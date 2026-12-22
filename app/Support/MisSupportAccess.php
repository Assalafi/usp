<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class MisSupportAccess
{
    public const UNIT_ID = 35;
    public const APPOINTMENT = 'MIS SUPPORT';

    private const DEFINITIONS = [
        'view' => ['label' => 'View records', 'help' => 'Open the ID-card centre and inspect staff or student records.', 'group' => 'Basics'],
        'verify' => ['label' => 'Verify documents', 'help' => 'Confirm that a photo and signature are suitable for production.', 'group' => 'Review'],
        'approve' => ['label' => 'Approve production', 'help' => 'Approve a verified record for card production.', 'group' => 'Review'],
        'idcard' => ['label' => 'Generate cards', 'help' => 'Generate or open a finished identity card.', 'group' => 'Production'],
        'download' => ['label' => 'Download generated cards', 'help' => 'Download a staff card after it has been generated.', 'group' => 'Production'],
        'media' => ['label' => 'Update photo and signature', 'help' => 'Prepare or replace card documents.', 'group' => 'Documents'],
        'collect' => ['label' => 'Record collection', 'help' => 'Mark a printed card as collected.', 'group' => 'Collection'],
        'issue' => ['label' => 'Record an issue', 'help' => 'Record a problem with a card or its documents.', 'group' => 'Issues'],
        'resolve_issue' => ['label' => 'Resolve an issue', 'help' => 'Close an issue after the correction is complete.', 'group' => 'Issues'],
        'inventory' => ['label' => 'View inventory', 'help' => 'View stock and damage records.', 'group' => 'Inventory'],
        'inventory_item_create' => ['label' => 'Register received stock', 'help' => 'Add newly received blank cards to stock.', 'group' => 'Inventory'],
        'inventory_damage_create' => ['label' => 'Record damaged cards', 'help' => 'Register cards that cannot be used.', 'group' => 'Inventory'],
        'inventory_cancel' => ['label' => 'Cancel inventory record', 'help' => 'Cancel an incorrect stock or damage entry.', 'group' => 'Inventory'],
        'summary' => ['label' => 'View production summary', 'help' => 'See production, collection and stock totals.', 'group' => 'Reports'],
        'export' => ['label' => 'Export reports', 'help' => 'Download ID-card operational reports.', 'group' => 'Reports'],
    ];

    public static function definitions(): array { return self::DEFINITIONS; }
    public static function keys(): array { return array_keys(self::DEFINITIONS); }

    public static function normalize($permissions): array
    {
        if (is_string($permissions)) $permissions = json_decode($permissions, true) ?: [];
        $permissions = is_array($permissions) ? $permissions : [];
        $permissions = array_values(array_unique(array_intersect(array_map('strval', $permissions), self::keys())));
        if (!in_array('view', $permissions, true)) array_unshift($permissions, 'view');
        return $permissions;
    }

    public static function forStaff(int $staffId): array
    {
        $row = DB::table('mis_staff_page_permissions')->where('staff_id', $staffId)->first('permissions');
        return self::normalize($row->permissions ?? ['view']);
    }

    public static function save(int $staffId, array $permissions, ?int $updatedBy = null): void
    {
        $now = now();
        DB::table('mis_staff_page_permissions')->updateOrInsert(
            ['staff_id' => $staffId],
            ['permissions' => json_encode(self::normalize($permissions)), 'updated_by' => $updatedBy, 'updated_at' => $now, 'created_at' => $now]
        );
    }

    public static function clear(int $staffId): void
    {
        DB::table('mis_staff_page_permissions')->where('staff_id', $staffId)->delete();
    }

    public static function isSupport(?object $staff): bool
    {
        return $staff && (int) ($staff->unit_id ?? 0) === self::UNIT_ID
            && strtoupper(trim((string) ($staff->appointment ?? ''))) === self::APPOINTMENT;
    }
}
