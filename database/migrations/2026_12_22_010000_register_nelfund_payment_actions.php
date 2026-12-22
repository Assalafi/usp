<?php

use App\Support\PortalPermission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $actions = ['view','create','bulk_create','upload','update','delete','getpdf','export'];
        foreach (['pages','rolls'] as $table) {
            $query = DB::table($table)->whereIn('link',PortalPermission::linkCandidates('/nelfund-officer'));
            if ($table === 'rolls') $query->whereRaw('LOWER(TRIM(username)) = ?', ['nelfund officer']);
            foreach ($query->get(['id','action']) as $row) {
                $merged = array_unique(array_merge(explode(',',(string) $row->action),$actions));
                DB::table($table)->where('id',$row->id)->update(['action'=>implode(',',array_filter($merged)),'updated_at'=>now()]);
            }
        }
        PortalPermission::flush();
    }

    public function down(): void
    {
        foreach (['pages','rolls'] as $table) {
            $query = DB::table($table)->whereIn('link',PortalPermission::linkCandidates('/nelfund-officer'));
            if ($table === 'rolls') $query->whereRaw('LOWER(TRIM(username)) = ?', ['nelfund officer']);
            foreach ($query->get(['id','action']) as $row) {
                $remaining = array_diff(explode(',',(string) $row->action),['create','bulk_create','upload','update','delete']);
                DB::table($table)->where('id',$row->id)->update(['action'=>implode(',',$remaining),'updated_at'=>now()]);
            }
        }
        PortalPermission::flush();
    }
};
