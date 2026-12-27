<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Support\MisSupportAccess;

/**
 * Single source of truth for staff/admin page and action permissions.
 *
 * The legacy database stores actions as comma-separated values on `rolls`.
 * This class keeps that format compatible while making resolution consistent,
 * cached, and reusable by middleware, views, and permission administration.
 */
final class PortalPermission
{
    private const CACHE_SECONDS = 60;
    private const CACHE_VERSION_KEY = 'portal.permissions.version';

    private const ACTION_LABELS = [
        'view' => 'View',
        'create' => 'Create',
        'update' => 'Update',
        'delete' => 'Delete',
        'upload' => 'Upload',
        'approve' => 'Approve',
        'export' => 'Export',
        'download' => 'Download generated records',
        'restore' => 'Restore',
        'verify' => 'Verify',
        'cancel' => 'Cancel',
        'assign' => 'Assign',
        'remove' => 'Remove responsibility',
        'bulk_assign' => 'Bulk assign',
        'bulk_create' => 'Create payments in bulk',
        'bulk_delete' => 'Delete payments in bulk',
        'bulk_approve' => 'Approve payment claims in bulk',
        'reject' => 'Reject payment claims',
        'bulk_remove' => 'Bulk remove',
        'flag' => 'Flag',
        'unflag' => 'Unflag',
        'idcard' => 'Generate or open ID cards',
        'collect' => 'Record ID-card collection',
        'media' => 'Update card photo and signature',
        'issue' => 'Record an ID-card issue',
        'resolve_issue' => 'Resolve an ID-card issue',
        'inventory' => 'View ID-card inventory',
        'inventory_item_create' => 'Register received card stock',
        'inventory_damage_create' => 'Register damaged cards',
        'inventory_update' => 'Update inventory records',
        'inventory_cancel' => 'Cancel inventory records',
        'inventory_export' => 'Export inventory reports',
        'summary' => 'View ID-card production summary',
        'getpdf' => 'PDF download',
        'status' => 'Change status',
        'password' => 'Password reset',
        'faculty' => 'Faculty filter',
        'department' => 'Department filter',
        'program' => 'Programme filter',
        'level' => 'Level filter',
        'session' => 'Session filter',
        'gender' => 'Gender filter',
        'marital' => 'Marital status filter',
        'state' => 'State filter',
        'lga' => 'LGA filter',
        'phone' => 'Phone filter',
        'jamb' => 'JAMB filter',
        'id' => 'ID filter',
        'profile_status' => 'Profile status filter',
        'active_student' => 'Active students metric',
        'active_staff' => 'Active staff metric',
        'paid_student' => 'Paid students metric',
        'unpaid_student' => 'Unpaid students metric',
        'paid_hostel_pin' => 'Paid hostel pins metric',
        'paid_hostel' => 'Paid hostel metric',
        'paid_certificate' => 'Paid certificate metric',
        'paid_transcript' => 'Paid transcript metric',
        'suspended' => 'Suspended metric',
        'nysc' => 'NYSC metric',
        'exemption' => 'Exemption metric',
        'alumni' => 'Alumni metric',
        // Alumni management actions. These are deliberately separate so an
        // administrator can grant only the operations a staff member needs.
        'import' => 'Import alumni records',
        'update_picture' => 'Update alumni picture',
        'move' => 'Move students to alumni',
        'bulk_restore' => 'Bulk restore alumni',
        'template' => 'Download alumni template',
    ];

    private const ROUTE_ALIASES = [
        'fees-due' => '/fees due',
        'fees-due/school-summary' => '/fees due',
        'fees-due/school-records' => '/fees due',
        'fees-due/ug-summary' => '/fees due',
        'fees-due/rrr-lookup' => '/fees due',
        'admin/remita-split-report' => '/admin/remita-split-report',
        'admin/remita-finance-live' => '/admin/remita-finance-live',
        'admin/make-payment' => '/admin/make-payment',
        'verify-payments' => '/verify payments',
        'admin/verify-payments' => '/verify payments',
        'admin/receipts' => '/admin/receipts',
        // Student academic records are opened from the Student List. Reuse
        // that page permission for the detail, AJAX and PDF routes so staff
        // do not need a duplicate permission just to view a student's results.
        'admin/student-results' => '/students list',
        'admin/hostel-permit' => '/admin/hostel-permit',
        'change hall' => '/hostel recipients',
        'change bed' => '/hostel recipients',
        'revoke' => '/hostel recipients',
        'hostel-payment' => '/hostel recipients',
        'hostel bulk revoke' => '/hostel recipients',
        'hostel bulk revoke/preview' => '/hostel recipients',
        'hostel bulk revoke/process' => '/hostel recipients',
        'admin/applicant' => '/admin-applicant',
        'admin/admit-applicant' => '/admin-applicant',
        'admin/cleared-applicant' => '/admin-applicant',
        'admin/reject-applicant' => '/admin-applicant',
        'admin/reject-clearing-applicant' => '/admin-applicant',
        'admin/face-search' => '/students list',
        'student-id-card' => '/student id card',
        'student-id-card/summary' => '/student id card',
        'id card' => '/student id card',
        'mis-head/staff' => '/mis-head/staff',
        'nelfund-officer' => '/nelfund-officer',
        'nelfund-officer/approvals' => '/nelfund-officer',
        // Alumni management is one permission page.  Every nested action
        // must resolve back to it so an authorised staff member does not
        // lose access simply because a form posts to a legacy endpoint.
        'import-alumni' => '/alumni',
        'upload-student-to-alumni' => '/alumni',
        'upload-student-ids-to-alumni' => '/alumni',
        'admin/move-to-alumni' => '/alumni',
        'admin/restore-alumni' => '/alumni',
        'admin/restore-selected-alumni' => '/alumni',
        'admin/update-passwords-progress' => '/staff',
        'reset-staff-password' => '/staff',
        'staff-password' => '/staff',
        'reset-pass' => '/reset-passwords',
        'staff-record' => '/staff',
        'staff id card' => '/staff',
        'staff-record/download-cv' => '/staff',
        'staff/download-template' => '/staff',
        'staff/reset-password-progress' => '/staff',
        'staff/reset-password-stream' => '/staff',
        'reset-staff-password' => '/staff',
        'get-departments' => '/staff',
        'get-programs' => '/staff',
        'upload-degree' => '/staff',
        'update-staff' => '/staff',
        'attendance-page' => '/attendance',
        'attendance-getDate' => '/attendance',
        'committee-meeting-members' => '/committee meetings',
        'course system allocation' => '/course system allocation',
        'course-system-results' => '/course system allocation',
        'create-course-system-allocation' => '/course system allocation',
        'delete-course-system-allocation' => '/course system allocation',
        'course structure' => '/course structure',
        'create-course-structure' => '/course structure',
        'update-course-structure' => '/course structure',
        'delete-course-structure' => '/course structure',
        'upload-course-structure' => '/course structure',
        'pending-results' => '/approve results',
        'upload-payment' => '/fees due',
        'export-users' => '/registration',
        'export-courses' => '/course',
        'course ajax' => '/course',
        'assign-courses' => '/student course registration',
        'update-student-level' => '/students list',
        'update-med' => '/results',
        'delete-results' => '/results',
        // This action is additionally restricted to the stored draft batch
        // and MAIN lecturer allocation by ResultsController::pending.
        'comment-pending-result' => '/approve results',
        'initiate corrigenda' => '/corrigenda',
        'update corrigenda' => '/corrigenda',
        'corrigenda' => '/corrigenda',
        'delete-result' => '/approve results',
        'update-result-status' => '/approve results',
        'update-mark' => '/approve results',
        'approve-department-results' => '/approve results',
        'process-batch' => '/approve results',
        'process-next-batch' => '/approve results',
        'generate-status' => '/approve results',
        'admin-applicant' => '/admin-applicant',
        'admin/siwes' => '/admin/siwes',
        'inter-university-transfer/admin' => '/inter-university-transfer/admin',
        'inter-university-transfer/show' => '/inter-university-transfer/admin',
        'change-of-course/admin' => '/change-of-course/admin',
        'change-of-course/show' => '/change-of-course/admin',
        'change-of-course/bulk-edit' => '/change-of-course/admin',
        'change-of-course/bulk-update' => '/change-of-course/admin',
        'change-of-course/new-' => '/change-of-course/admin',
        'change-of-course/current-' => '/change-of-course/admin',
        'change-of-course/registrar-action' => '/change-of-course/admin',
        'change-of-course/vc-action' => '/change-of-course/admin',
        'change-of-course/admission-letter' => '/change-of-course/admin',
        'change-of-course/downloads' => '/change-of-course/admin',
        'change-of-course/resubmit' => '/change-of-course/admin',
        'change-of-course/bulk-download' => '/change-of-course/admin',
        'change-of-course/get-selected-applications' => '/change-of-course/admin',
        'change-of-course/track-download' => '/change-of-course/admin',
        'change-of-course/export' => '/change-of-course/admin',
        'recruitment' => '/recruitment',
        'recruitment/management' => '/recruitment/management',
        'recruitment/access' => '/recruitment/access',
        'developer-tasks' => '/developer-tasks',
        'certificate' => '/certificate',
        'affiliated-schools' => '/affiliated-schools',
        'alumni' => '/alumni',
        'staff' => '/staff',
        'student details' => '/student details',
        'student-results' => '/admin/student-results',
        'audit-logs' => '/audit-logs',
        'users' => '/users',
        'users2' => '/users2',
        'settings/general' => '/settings/general',
        'settings/update' => '/settings/general',
        'settings/update-single' => '/settings/general',
        'settings/security' => '/settings/general',
        'settings/reset' => '/settings/general',
        'settings/export' => '/settings/general',
        'reference-data' => '/reference-data',
        'offline-payments' => '/fees due',
        'upload-excel' => '/users',
        'assign-upload-excel' => '/users2',
        'admin/bulk-verify' => '/fees due',
        'pg-admission' => '/pg-admission',
        'program/sync-duration' => '/program',
        'results' => '/results',
        'college-results' => '/college results',
        'college-results/data' => '/college results',
        'election-results' => '/election results',
        'election live' => '/election live',
        'program-course-registration' => '/program course registration',
        'sync pages' => '/pages',
        'sync page-actions' => '/pages',
        'create page-action' => '/pages',
    ];

    public static function actionLabels(): array
    {
        return self::ACTION_LABELS;
    }

    public static function knownActions(): array
    {
        return array_keys(self::ACTION_LABELS);
    }

    public static function normalizeAction(?string $action): string
    {
        $action = trim((string) $action);
        if ($action === '') {
            return '';
        }

        $action = preg_replace('/([a-z])([A-Z])/', '$1_$2', $action);
        $action = strtolower((string) $action);
        $action = preg_replace('/[^a-z0-9]+/', '_', $action);
        return trim((string) $action, '_');
    }

    public static function normalizeActionList($value): string
    {
        return collect(explode(',', (string) $value))
            ->map(fn ($action) => self::normalizeAction($action))
            ->filter()
            ->unique()
            ->values()
            ->implode(',');
    }

    public static function normalizeLink(?string $link): string
    {
        $link = trim(urldecode((string) $link));
        $link = preg_replace('#/+#', '/', $link);
        $link = '/' . ltrim((string) $link, '/');
        return strtolower(rtrim($link, '/')) ?: '/';
    }

    public static function linkCandidates(?string $link): array
    {
        $normalized = self::normalizeLink($link);
        $withoutSlash = ltrim($normalized, '/');
        $encoded = '/' . str_replace(' ', '%20', $withoutSlash);
        return array_values(array_unique([$normalized, $encoded, '/' . $withoutSlash]));
    }

    public static function currentIdentities(): array
    {
        $values = [
            // A direct account grant is always checked first.
            session('username'),
            // Role grants are stored in rolls.username.  The appointment
            // field is resolved below from the current staff record whenever
            // possible; role supports newer login/session implementations.
            session('role'),
        ];

        // Do not trust a stale session appointment after an administrator
        // changes a staff record.  Add the current appointment as another
        // identity when it is available.  This is deliberately best-effort:
        // permission checks must continue to work in tests and installations
        // that do not have the staff table yet.
        $username = trim((string) session('username'));
        $staffAppointment = null;
        $staffTableAvailable = false;
        if ($username !== '') {
            try {
                if (DB::getSchemaBuilder()->hasTable('staff')) {
                    $staffTableAvailable = true;
                    $staffAppointment = DB::table('staff')
                        ->where('username', $username)
                        ->value('appointment');
                }
            } catch (\Throwable $exception) {
                // Keep the session identities when the staff lookup is not
                // available (for example during migrations or unit tests).
            }
        }

        // If the staff table is available, it is authoritative.  This avoids
        // retaining a revoked appointment from an old login session.  Keep
        // the session value only as a compatibility fallback for test and
        // transitional installations where no matching staff record exists.
        if ($staffTableAvailable && trim((string) $staffAppointment) !== '') {
            $values[] = $staffAppointment;
        } else {
            $values[] = session('appointment');
        }

        return collect($values)
            ->map(fn ($value) => trim(preg_replace('/\s+/u', ' ', (string) $value)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Return comparison keys for account and role identities.
     *
     * Permission records have historically been entered as VC, vc, Dean,
     * DEAN, or with trailing spaces.  Matching the normalized key keeps those
     * existing assignments valid while allowing any future role name to work
     * without another hard-coded condition.
     */
    private static function identityKeys(array $identities = null): array
    {
        $identities = $identities ?? self::currentIdentities();

        return collect($identities)
            ->map(fn ($value) => strtolower(trim(preg_replace('/\s+/u', ' ', (string) $value))))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Check the current user's normalized appointment/role identity.
     *
     * Controllers can use this for workflow-specific rules without repeating
     * fragile case-sensitive session comparisons.  Page access itself remains
     * data-driven through the rolls table.
     */
    public static function hasRole(string $role): bool
    {
        $key = strtolower(trim(preg_replace('/\s+/u', ' ', $role)));
        return $key !== '' && in_array($key, self::identityKeys(), true);
    }

    public static function hasAnyRole(array $roles): bool
    {
        $keys = self::identityKeys();
        return collect($roles)
            ->map(fn ($role) => strtolower(trim(preg_replace('/\s+/u', ' ', (string) $role))))
            ->filter()
            ->intersect($keys)
            ->isNotEmpty();
    }

    public static function flush(): void
    {
        $version = (int) Cache::get(self::CACHE_VERSION_KEY, 1);
        Cache::forever(self::CACHE_VERSION_KEY, $version + 1);
    }

    private static function cacheVersion(): int
    {
        if (! Cache::has(self::CACHE_VERSION_KEY)) {
            Cache::forever(self::CACHE_VERSION_KEY, 1);
        }
        return (int) Cache::get(self::CACHE_VERSION_KEY, 1);
    }

    public static function rowsForLink(?string $link): Collection
    {
        if (session('accType') === 'Admin' || !session()->has('log')) {
            return collect();
        }

        $identities = self::currentIdentities();
        $identityKeys = self::identityKeys($identities);
        $key = 'portal.permissions.rows.v' . self::cacheVersion() . '.' . sha1(implode('|', [implode(',', $identityKeys), self::normalizeLink($link)]));
        return Cache::remember($key, self::CACHE_SECONDS, function () use ($link) {
            $identities = self::currentIdentities();
            $identityKeys = self::identityKeys($identities);
            if (!$identityKeys) {
                return collect();
            }

            // Use a normalized comparison instead of a case-sensitive exact
            // match.  This is important for role assignments such as `VC`
            // being used by a staff record saved as `vc` or `VC `.
            return DB::table('rolls')
                ->whereRaw(
                    'LOWER(TRIM(username)) IN (' . implode(',', array_fill(0, count($identityKeys), '?')) . ')',
                    $identityKeys
                )
                ->where(function ($query) use ($link) {
                    $query->whereIn('link', self::linkCandidates($link));
                })
                ->where(function ($query) {
                    $query->whereNull('status')->orWhere('status', '!=', '0');
                })
                ->orderBy('id')
                ->get();
        });
    }

    /**
     * Active navigation rows assigned directly to the account or to any of
     * its current roles.  Navigation must use the same resolver as middleware;
     * otherwise a role can be allowed to open a page but the link disappears
     * from the sidebar because of a case/spacing difference.
     */
    public static function navigationRows(): Collection
    {
        if (session('accType') === 'Admin' || !session()->has('log')) {
            return collect();
        }

        $identities = self::currentIdentities();
        $identityKeys = self::identityKeys($identities);
        if (!$identityKeys) {
            return collect();
        }

        $key = 'portal.permissions.navigation.v' . self::cacheVersion() . '.' . sha1(implode(',', $identityKeys));
        return Cache::remember($key, self::CACHE_SECONDS, function () use ($identityKeys) {
            $rows = DB::table('rolls')
                ->whereRaw(
                    'LOWER(TRIM(username)) IN (' . implode(',', array_fill(0, count($identityKeys), '?')) . ')',
                    $identityKeys
                )
                ->where(function ($query) {
                    $query->whereNull('status')->orWhere('status', '!=', '0');
                })
                ->select('page', 'main', 'link', 'main_order', 'sub_order', 'username')
                ->orderBy('main_order')
                ->orderBy('sub_order')
                ->orderBy('id')
                ->get()
                // A page may be granted once directly and once through a
                // role. Navigation needs one link, while rowsForLink keeps
                // every grant for action resolution.
                ->unique(fn ($row) => self::normalizeLink($row->link))
                ->values();

            $mis = self::misSupportPermissions('/student id card');
            if ($mis !== null && in_array('view', $mis, true)) {
                $page = DB::table('pages')->whereIn('link', self::linkCandidates('/student id card'))->first(['page', 'main', 'link', 'main_order', 'sub_order']);
                if ($page) {
                    $rows = $rows->reject(fn ($row) => self::normalizeLink($row->link) === '/student id card');
                    $rows->push((object) array_merge((array) $page, ['username' => session('username')]));
                }
            }
            return $rows->sortBy([['main_order', 'asc'], ['sub_order', 'asc']])->values();
        });
    }

    public static function actionsForLink(?string $link): array
    {
        $mis = self::misSupportPermissions($link);
        if ($mis !== null) return $mis;
        return self::rowsForLink($link)
            ->flatMap(function ($row) {
                return array_map([self::class, 'normalizeAction'], explode(',', (string) $row->action));
            })
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public static function hasPageAccess(?string $link): bool
    {
        $mis = self::misSupportPermissions($link);
        if ($mis !== null) return in_array('view', $mis, true);
        return session('accType') === 'Admin' || self::rowsForLink($link)->isNotEmpty();
    }

    public static function allows(?string $link, ?string $action): bool
    {
        if (session('accType') === 'Admin') {
            return true;
        }

        $mis = self::misSupportPermissions($link);
        if ($mis !== null) {
            $requested = self::normalizeAction($action);
            return $requested === '' || $requested === 'view' || in_array($requested, $mis, true);
        }

        $rows = self::rowsForLink($link);
        if ($rows->isEmpty()) {
            return false;
        }

        $requested = self::normalizeAction($action);
        if ($requested === '' || $requested === 'view') {
            // Legacy assignments pre-date the explicit view action. Any row
            // that grants a non-empty action list already grants page access.
            return true;
        }

        $actions = self::actionsForLink($link);
        return in_array($requested, $actions, true) || in_array('*', $actions, true);
    }

    /** MIS Support receives a deliberately separate, per-person grant list. */
    private static function misSupportPermissions(?string $link): ?array
    {
        if (self::normalizeLink($link) !== '/student id card' || session('accType') === 'Admin' || !session()->has('log')) return null;
        try {
            $staff = DB::table('staff')->whereRaw('LOWER(TRIM(username)) = ?', [strtolower(trim((string) session('username')) )])->first(['id', 'unit_id', 'appointment']);
            if (!MisSupportAccess::isSupport($staff)) return null;
            return MisSupportAccess::forStaff((int) $staff->id);
        } catch (\Throwable $exception) {
            return ['view'];
        }
    }

    public static function actionClass(string $action): string
    {
        return Str::camel(self::normalizeAction($action)) . 'Action';
    }

    public static function pageExists(?string $link): bool
    {
        $key = 'portal.permissions.page.v' . self::cacheVersion() . '.' . sha1(self::normalizeLink($link));
        return (bool) Cache::remember($key, self::CACHE_SECONDS, function () use ($link) {
            return DB::table('pages')->whereIn('link', self::linkCandidates($link))->exists();
        });
    }

    public static function resolve(Request $request): ?array
    {
        $path = trim(urldecode($request->path()), '/');
        $name = strtolower((string) optional($request->route())->getName());
        $uri = strtolower((string) optional($request->route())->uri());

        if ($path === '') {
            return null;
        }

        $link = self::linkForPath($path);
        $action = self::actionForPath($path, $name, $uri, $request->method());

        return ['link' => self::normalizeLink($link), 'action' => $action];
    }

    private static function linkForPath(string $path): string
    {
        if (str_starts_with($path, 'change-of-course/')) {
            return '/change-of-course/admin';
        }
        if (str_starts_with($path, 'inter-university-transfer/admin') || str_starts_with($path, 'inter-university-transfer/show')) {
            return '/inter-university-transfer/admin';
        }

        foreach (self::ROUTE_ALIASES as $prefix => $link) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return $link;
            }
        }

        if (preg_match('/^(create|update|delete|upload)\s+(.+)$/i', $path, $match)) {
            return '/' . trim($match[2]);
        }

        foreach (['abs', 'obs', 'available bed space', 'online bed space', 'hostel recipients', 'hostel bulk revoke', 'manage hostel'] as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return '/' . $prefix;
            }
        }

        $first = explode('/', $path)[0];
        return '/' . $first;
    }

    private static function actionForPath(string $path, string $name, string $uri, string $method): string
    {
        if ($path === 'verify-payments' || str_starts_with($path, 'verify-payments/')) {
            if (str_contains($path, 'bulk-approve')) return 'bulk_approve';
            if (str_contains($path, '/verify')) return 'verify';
            if (str_contains($path, '/approve')) return 'approve';
            if (str_contains($path, '/reject')) return 'reject';
            if (str_contains($path, '/status')) return 'status';
            return 'view';
        }
        if (str_starts_with($path, 'fees-due/rrr-lookup')) return 'view';

        if (str_starts_with($path, 'mis-head/staff')) {
            if (str_contains($path, 'bulk-assign')) return 'bulk_assign';
            if (str_contains($path, 'bulk-remove')) return 'bulk_remove';
            if (str_ends_with($path, '/assign')) return 'assign';
            if (str_ends_with($path, '/remove')) return 'remove';
            return 'view';
        }

        if (str_starts_with($path, 'nelfund-approvals')) {
            if (str_contains($path, '/approve')) return 'approve';
            if (str_contains($path, '/reject')) return 'reject';
            return 'view';
        }

        if (str_starts_with($path, 'nelfund-officer/')) {
            if ($path === 'nelfund-officer/approvals') return 'view';
            if (str_starts_with($path, 'nelfund-officer/receipt/')) return 'getpdf';
            if (str_starts_with($path, 'nelfund-officer/export')) return 'export';
            if ($path === 'nelfund-officer/students') return 'create';
            if ($path === 'nelfund-officer/students/bulk') return 'bulk_create';
            if ($path === 'nelfund-officer/template') return 'upload';
            if (preg_match('#^nelfund-officer/(preview|commit)/(single|bulk|upload)$#', $path, $match)) {
                return ['single'=>'create','bulk'=>'bulk_create','upload'=>'upload'][$match[2]];
            }
            if ($path === 'nelfund-officer/payments/bulk') return 'bulk_delete';
            if (preg_match('#^nelfund-officer/payments/\d+$#', $path)) return strtoupper($method) === 'DELETE' ? 'delete' : 'update';
            return 'view';
        }

        // The ID-card centre has one page permission plus independent action
        // permissions for every state-changing or reporting endpoint. Keep
        // this explicit: the generic path heuristics below must never turn a
        // media, issue, inventory, or summary action into a plain page view.
        if (str_starts_with($path, 'student-id-card/')) {
            $httpMethod = strtoupper($method);
            if (preg_match('#^student-id-card/staff/download/[^/]+$#', $path)) return 'download';
            if (str_starts_with($path, 'student-id-card/summary/export')) return 'export';
            if (str_starts_with($path, 'student-id-card/summary')) return 'summary';
            if (str_starts_with($path, 'student-id-card/inventory/items')) return 'inventory_item_create';
            if (str_starts_with($path, 'student-id-card/inventory/damage')) return 'inventory_damage_create';
            if (preg_match('#^student-id-card/inventory/[^/]+/[^/]+/cancel$#', $path)) return 'inventory_cancel';
            if ($path === 'student-id-card/inventory') return 'inventory';
            if ($path === 'student-id-card/issues/resolve') return 'resolve_issue';
            if ($path === 'student-id-card/review/verify') return 'verify';
            if ($path === 'student-id-card/review/approve') return 'approve';
            if ($path === 'student-id-card/staff/review/verify') return 'verify';
            if ($path === 'student-id-card/staff/review/approve') return 'approve';
            if ($path === 'student-id-card/issues' && $httpMethod !== 'GET') return 'issue';
            if ($path === 'student-id-card/media' && $httpMethod !== 'GET') return 'media';
            if (str_starts_with($path, 'student-id-card/staff/card/')) return 'idcard';
            if (str_contains($path, '/collect')) {
                return 'collect';
            }
            if (str_contains($path, '/generate')) {
                return 'idcard';
            }
            if (str_contains($path, '/reset')) {
                return 'update';
            }
            return 'view';
        }
        if (str_starts_with($path, 'id card')) {
            return 'idcard';
        }

        // The approval catalogue page itself is a read operation.  Only its
        // nested POST/GET workflow endpoints perform approval actions; the
        // generic `approve` keyword rule must not turn the page load into an
        // update permission check.
        if ($path === 'approve results') {
            return 'view';
        }

        // Deleting an approval batch must never be authorised by Update alone.
        if (in_array($path, ['delete-result', 'delete-results', 'delete results'], true)) return 'delete';
        // Change of Course has distinct record permissions. Opening a record
        // is a view operation, the edit/reset screens are updates, approval
        // submissions require approval access, and downloads require export.
        // Handle these before the generic path heuristics below.
        if (str_starts_with($path, 'change-of-course/')) {
            if (str_contains($path, 'admission-letter')
                || str_contains($path, 'bulk-download')
                || str_contains($path, 'track-download')
                || str_contains($path, '/export')) {
                return 'export';
            }

            if (str_contains($path, 'new-hod-action')
                || str_contains($path, 'new-dean-action')
                || str_contains($path, 'provost-action')
                || str_contains($path, 'current-hod-action')
                || str_contains($path, 'current-dean-action')
                || str_contains($path, 'registrar-action')
                || str_contains($path, 'vc-action')) {
                return 'approve';
            }

            if (str_contains($path, 'bulk-edit')
                || str_contains($path, 'bulk-update')
                || str_contains($path, 'resubmit')) {
                return 'update';
            }

            if (str_contains($path, 'downloads')) {
                return 'export';
            }

            if (str_contains($path, 'get-selected-applications')) {
                return 'view';
            }

            return 'view';
        }

        // Result approval is a workflow, not a normal CRUD resource. The
        // legacy roles for HOD/Dean/VC were created with page access only
        // (their action column is null), while the submit/reject forms post
        // to the generated "create/update approve results" endpoints. Let
        // those requests reach the approval controller, which enforces the
        // current stage, appointment and academic ownership server-side.
        // Treating them as a view here preserves compatibility without
        // granting a blanket create/update permission to every page user.
        if (in_array(strtolower($path), ['create approve results', 'update approve results'], true)) {
            return 'view';
        }

        // Alumni has independent permissions for each management operation.
        if (in_array($path, ['import-alumni', 'upload-student-to-alumni', 'upload-student-ids-to-alumni'], true)) {
            return 'import';
        }
        if ($path === 'update alumni') {
            return 'update_picture';
        }
        if ($path === 'delete alumni') {
            return 'delete';
        }
        if (str_contains($path, 'alumni/download-template')) {
            return 'template';
        }
        if (str_contains($path, 'move-to-alumni')) {
            return 'move';
        }
        if ($path === 'admin/restore-selected-alumni'
            || in_array($path, [
                'admin/restore-alumni-progress',
                'admin/restore-alumni-stream',
                'admin/restore-alumni-by-year-progress',
                'admin/restore-alumni-by-year-stream',
            ], true)) {
            return 'bulk_restore';
        }

        if (preg_match('/^(create|update|delete|upload)\s+/', $path, $match)) {
            return strtolower($match[1]);
        }

        $download = str_contains($path, 'export')
            || str_contains($path, 'download')
            || str_contains($path, '/pdf')
            || str_contains($path, 'print-');
        if ($download || str_ends_with($name, '.export') || str_contains($name, 'download')) {
            return 'export';
        }

        if (str_contains($path, 'restore-alumni') || str_contains($path, 'restore-selected-alumni')) {
            return 'restore';
        }

        if (str_contains($path, '/data') || str_contains($path, 'search') || str_contains($path, 'get-')) {
            return 'view';
        }

        if (str_contains($path, 'ajax')) {
            return 'view';
        }

        if (str_contains($path, 'upload') || str_contains($path, 'import')) {
            return 'upload';
        }

        if (str_contains($path, 'verify') || str_contains($path, 'cancel') || str_contains($path, 'restore') || str_contains($path, 'assign') || str_contains($path, 'flag') || str_contains($path, 'unflag') || str_contains($path, 'approve') || str_contains($path, 'reject') || str_contains($path, 'review') || str_contains($path, 'submit') || str_contains($path, 'sync') || str_contains($path, 'reset') || str_contains($path, 'action') || str_contains($name, '.store') || str_contains($name, '.update') || str_contains($name, '.delete')) {
            return 'update';
        }

        if (in_array(strtoupper($method), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return 'update';
        }

        return 'view';
    }
}
