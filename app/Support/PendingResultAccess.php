<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Omission comments belong to the assigned main lecturer's draft course only. */
final class PendingResultAccess
{
    public static function canView(string $code, string $session): bool
    {
        if (session('accType') === 'Admin') return true;
        if (session('accType') !== 'Staff') return false;
        $assigned = DB::table('course_allocation')
            ->whereRaw('UPPER(TRIM(username)) = ?', [strtoupper(trim((string) session('username')))])
            ->whereRaw('UPPER(TRIM(course)) = ?', [strtoupper(trim($code))])
            ->where(function ($query) use ($session) {
                $query->whereNull('session')->orWhere('session', '')->orWhere('session', $session);
            })->exists();
        if ($assigned) return true;
        if (!PortalPermission::hasPageAccess('/approve results')) return false;
        $course = DB::table('course')->where('code', $code)->select('department', 'faculty')->first();
        $appointment = strtoupper(trim((string) session('appointment')));
        if ($appointment === 'HOD') {
            return $course && self::academicEntityMatches('department', $course->department, session('department'));
        }
        if ($appointment === 'DEAN') {
            if (!$course) return false;
            // Legacy course rows can carry a stale faculty code. The
            // department's authoritative faculty is preferred so a Dean is
            // not denied access to a valid batch in that department.
            $faculty = trim((string) $course->faculty);
            if (trim((string) $course->department) !== '') {
                $departmentFaculty = DB::table('department')
                    ->where(function ($query) use ($course) {
                        $value = strtoupper(trim((string) $course->department));
                        $query->whereRaw('UPPER(TRIM(code)) = ?', [$value])
                            ->orWhereRaw('UPPER(TRIM(title)) = ?', [$value]);
                    })->value('faculty');
                if (trim((string) $departmentFaculty) !== '') {
                    $faculty = trim((string) $departmentFaculty);
                }
            }
            return self::academicEntityMatches('faculty', $faculty, session('faculty'));
        }
        return true; // Retain read access explicitly granted on Approve Results.
    }

    private static function academicEntityMatches(string $table, ?string $recordValue, ?string $sessionValue): bool
    {
        $recordValue = trim((string) $recordValue);
        $sessionValue = trim((string) $sessionValue);
        if ($recordValue === '' || $sessionValue === '') return false;
        $normalize = static fn ($value) => strtoupper(trim(preg_replace('/\s+/u', ' ', (string) $value)));
        if ($normalize($recordValue) === $normalize($sessionValue)) return true;
        $find = static function (string $value) use ($table) {
            return DB::table($table)->where(function ($query) use ($value) {
                $normalized = strtoupper(trim($value));
                $query->whereRaw('UPPER(TRIM(code)) = ?', [$normalized])
                    ->orWhereRaw('UPPER(TRIM(title)) = ?', [$normalized]);
            })->select('code', 'title')->first();
        };
        $record = $find($recordValue);
        $session = $find($sessionValue);
        return $record && $session && (
            $normalize($record->code ?? '') === $normalize($session->code ?? '')
            || $normalize($record->title ?? '') === $normalize($session->title ?? '')
        );
    }

    public static function canComment(string $code, string $session, string $semester): bool
    {
        if (session('accType') === 'Admin') {
            $batch = DB::table('results')->where(['code' => $code, 'session' => $session, 'semester' => $semester]);
            return (clone $batch)->where('approve', 'system')->exists()
                && !(clone $batch)->where(function ($query) { $query->whereNull('approve')->orWhere('approve', '!=', 'system'); })->exists();
        }
        if (session('accType') !== 'Staff' || !$code || !$session || !$semester) return false;
        $actions = PortalPermission::actionsForLink('/approve results');
        // A MAIN lecturer who uploaded the draft must be able to complete
        // the first submission step even when the legacy page grant was
        // saved as `view` only.  Ownership and draft-stage checks below are
        // still mandatory; this does not grant approval rights to later
        // reviewers.
        if ($actions && !array_intersect($actions, ['*', 'view', 'update', 'approve', 'create'])) return false;
        $username = strtoupper(trim((string) session('username')));
        $allocated = DB::table('course_allocation')
            ->whereRaw('UPPER(TRIM(username)) = ?', [$username])
            ->whereRaw('UPPER(TRIM(course)) = ?', [strtoupper(trim($code))])
            ->whereRaw('UPPER(TRIM(type)) = ?', ['MAIN'])
            ->where(function ($query) use ($session) {
                $query->whereNull('session')->orWhere('session', '')->orWhere('session', $session);
            })->exists();
        if (!$allocated) return false;
        // A course code can be used by more than one department/programme.
        // Lecturer submission must therefore be scoped to the rows uploaded
        // by the logged-in lecturer, rather than the whole code/session batch.
        // Otherwise another lecturer's already-progressed rows can hide the
        // submit button for the lecturer who still owns his own draft.
        $batch = DB::table('results')
            ->where(['code' => $code, 'session' => $session, 'semester' => $semester])
            ->whereRaw('UPPER(TRIM(lecturer)) = ?', [$username]);
        if (!(clone $batch)->exists()) return false;
        // Both conditions already govern lecturer submission. Check every row,
        // not merely the first result, before changing an omission comment.
        return !(clone $batch)->where(function ($query) {
            $query->whereNull('approve')->orWhere('approve', '!=', 'system');
        })->exists();
    }
}
