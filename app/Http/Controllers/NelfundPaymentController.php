<?php

namespace App\Http\Controllers;

use App\Services\NelfundPaymentService;
use App\Support\PortalPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class NelfundPaymentController extends Controller
{
    private const MODES = ['single'=>'create', 'bulk'=>'bulk_create', 'upload'=>'upload'];

    private function authorizeAction(string $action): string
    {
        $username = trim((string) session('username'));
        abort_unless(session()->has('log') && session('accType') === 'Staff' && $username !== '', 403);
        $appointment = DB::table('staff')->where('username',$username)->value('appointment');
        abort_unless(strtoupper(trim((string) $appointment)) === 'NELFUND OFFICER' && PortalPermission::allows('/nelfund-officer',$action),403);
        return $username;
    }

    public function students(Request $request, NelfundPaymentService $payments, string $mode = 'single')
    {
        $this->authorizeAction($mode === 'bulk' ? 'bulk_create' : 'create');
        $data = $request->validate(['search'=>'required|string|min:2|max:120', 'session'=>'nullable|string|max:15']);
        return response()->json(['students'=>$payments->students($data['search'], $data['session'] ?? null)])->header('Cache-Control', 'private, no-store');
    }

    public function template()
    {
        $this->authorizeAction('upload');
        return response()->streamDownload(function () {
            $out = fopen('php://output','w');
            fwrite($out,"\xEF\xBB\xBF");
            fputcsv($out,['Student ID','Level','Amount','Reference']);
            fclose($out);
        }, 'nelfund-payment-template.csv',['Content-Type'=>'text/csv; charset=UTF-8']);
    }

    public function preview(Request $request, string $mode, NelfundPaymentService $payments)
    {
        abort_unless(isset(self::MODES[$mode]),404);
        $owner = $this->authorizeAction(self::MODES[$mode]);
        $data = $request->validate(['session'=>'required|string|max:15','type'=>'required|in:full,part']);
        if ($mode === 'upload') {
            $request->validate(['file'=>'required|file|mimes:xlsx,xls,csv,txt|max:'.NelfundPaymentService::MAX_UPLOAD_FILE_KB]);
            try { $rows = $payments->readWorkbook($request->file('file')); }
            catch (ValidationException $e) { throw $e; }
            catch (\Throwable $e) { report($e); throw ValidationException::withMessages(['file'=>'The spreadsheet could not be read. Check the file and try again.']); }
        } else {
            $limit = $mode === 'single' ? 1 : NelfundPaymentService::MAX_MANUAL;
            $validated = $request->validate(['rows'=>'required|array|min:1|max:'.$limit,'rows.*.student'=>'nullable|string|max:100','rows.*.reference'=>'nullable|string|max:100','rows.*.level'=>'nullable|in:100,200,300,400,500,600,700','rows.*.amount'=>'nullable|string|max:30']);
            $rows = $validated['rows'];
        }
        if (!$rows || count($rows) > NelfundPaymentService::MAX_UPLOAD) throw ValidationException::withMessages(['rows'=>'Enter at least one payment, with a maximum of 100,000 rows per upload.']);
        $batch = $payments->prepare($rows,$data['session'],$data['type']);
        $token = (string) Str::uuid();
        $valid = $batch['rows'];
        if ($valid) Cache::put('nelfund-payment-preview:'.$token,['owner'=>$owner,'mode'=>$mode,'rows'=>$valid,'offset'=>0,'results'=>[],'posted'=>0,'failed'=>0],$mode === 'upload' ? now()->addHours(2) : now()->addMinutes(30));
        return response()->json(['token'=>$valid ? $token : null,'total'=>count($rows),'valid'=>count($valid),'invalid'=>count($batch['issues']),
            'amount'=>round(array_sum(array_column($valid,'amount')),2),'rows'=>$valid,'issues'=>$batch['issues'],'chunk_size'=>NelfundPaymentService::CHUNK]);
    }

    public function commit(Request $request, string $mode, NelfundPaymentService $payments)
    {
        abort_unless(isset(self::MODES[$mode]),404);
        $owner = $this->authorizeAction(self::MODES[$mode]);
        $data = $request->validate(['token'=>'required|uuid','offset'=>'required|integer|min:0']);
        $key = 'nelfund-payment-preview:'.$data['token'];
        return Cache::lock($key.':lock',120)->block(5,function () use ($key,$owner,$mode,$data,$payments) {
            $batch = Cache::get($key);
            abort_unless($batch && $batch['owner'] === $owner && $batch['mode'] === $mode,422,'This preview has expired. Review the records again.');
            $offset = (int) $data['offset'];
            if (isset($batch['results'][$offset])) return response()->json($batch['results'][$offset]);
            abort_unless($offset === $batch['offset'],409,'The batch has changed. Please retry the current step.');
            $errors = []; $posted = 0;
            $rows = array_slice($batch['rows'],$offset,NelfundPaymentService::CHUNK);
            foreach ($rows as $row) {
                try { $payments->post($row,$mode); $posted++; }
                catch (ValidationException $e) { $errors[] = ['row'=>$row['row'],'student'=>$row['student'],'message'=>collect($e->errors())->flatten()->first()]; }
                catch (\Throwable $e) { report($e); $errors[] = ['row'=>$row['row'],'student'=>$row['student'],'message'=>'The payment could not be saved. It can be reviewed and retried.']; }
            }
            $batch['offset'] += count($rows); $batch['posted'] += $posted; $batch['failed'] += count($errors);
            $result = ['processed'=>$batch['offset'],'total'=>count($batch['rows']),'posted'=>$batch['posted'],'failed'=>$batch['failed'],'errors'=>$errors,'done'=>$batch['offset'] >= count($batch['rows'])];
            $batch['results'][$offset] = $result;
            Cache::put($key,$batch,now()->addMinutes(30));
            return response()->json($result);
        });
    }

    public function update(Request $request, int $id, NelfundPaymentService $payments)
    {
        $this->authorizeAction('update');
        $data = $request->validate(['session'=>'required|string|max:15','level'=>'nullable|in:100,200,300,400,500,600,700','reference'=>'required|string|max:20','amount'=>'required|numeric|min:0.01|max:100000000','reason'=>'required|string|min:5|max:500']);
        $payments->update($id,$data);
        return response()->json(['message'=>'Payment updated.']);
    }

    public function bulkDestroy(Request $request, NelfundPaymentService $payments)
    {
        $this->authorizeAction('bulk_delete');
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:250',
            'ids.*' => 'integer|min:1',
            'reason' => 'required|string|min:5|max:500',
        ]);
        $count = $payments->removeMany(array_values(array_unique(array_map('intval', $data['ids']))), $data['reason']);
        return response()->json([
            'message' => $count.' NELFUND payment'.($count === 1 ? '' : 's').' removed. The audit records have been retained.',
            'count' => $count,
        ]);
    }

    public function destroy(Request $request, int $id, NelfundPaymentService $payments)
    {
        $this->authorizeAction('delete');
        $data = $request->validate(['reason'=>'required|string|min:5|max:500']);
        $payments->remove($id,$data['reason']);
        return response()->json(['message'=>'Payment removed from the student’s funded balance. The audit record has been retained.']);
    }
}
