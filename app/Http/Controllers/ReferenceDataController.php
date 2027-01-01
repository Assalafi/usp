<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Unit;
use App\Models\Designation;
use App\Models\Grade;
use App\Models\Step;
use Illuminate\Validation\Rule;

class ReferenceDataController extends Controller
{
    private function getModel($type) {
        return match($type) {
            'unit' => Unit::class,
            'designation' => Designation::class,
            'grade' => Grade::class,
            'step' => Step::class,
        };
    }

    private function getTableName($type) {
        return match($type) {
            'unit' => 'units',
            'designation' => 'designations',
            'grade' => 'grades',
            'step' => 'steps',
        };
    }

    public function index($type) {
        if (!session()->has('log')) return redirect('/');

        $model = $this->getModel($type);
        $data = $model::orderBy('order', 'ASC')->orderBy('id', 'DESC')->get();
        $viewData = [
            'type' => $type,
            'data' => $data,
            'page' => $type === 'designation' ? 'reference-data/designations' : 'reference-data/index'
        ];
        return view('main', $viewData);
    }

    public function create($type) {
        if (!session()->has('log')) return redirect('/');
        $viewData = [
            'type' => $type,
            'page' => 'reference-data/create'
        ];
        return view('main', $viewData);
    }

    public function store(Request $req, $type) {
        if (!session()->has('log')) return redirect('/');
        if ($type === 'designation') {
            $req->merge(['name' => strtoupper(trim((string) $req->input('name')))]);
        }

        $rules = [
            'name' => 'required|string|max:255',
            'order' => 'nullable|integer|min:0',
            'status' => 'nullable|in:0,1',
        ];
        if ($type === 'designation') {
            $rules['name'] = ['required', 'string', 'max:255', Rule::unique('designations', 'name')];
            $rules['title'] = 'nullable|string|max:100';
        }
        $validated = $req->validate($rules);

        $model = $this->getModel($type);
        $values = [
            'name' => strtoupper(trim($req->name)),
            'order' => $validated['order'] ?? 0,
            'status' => $validated['status'] ?? '1',
        ];
        if ($type === 'designation') {
            $values['title'] = trim((string) ($validated['title'] ?? '')) ?: null;
        }
        $item = $model::create($values);

        if ($req->expectsJson()) {
            return response()->json(['message' => 'Designation added.', 'item' => $item], 201);
        }

        return redirect("/reference-data/$type")->with('success', ucfirst($type) . ' created successfully!');
    }

    public function edit($type, $id) {
        if (!session()->has('log')) return redirect('/');

        $model = $this->getModel($type);
        $item = $model::find($id);
        $viewData = [
            'type' => $type,
            'item' => $item,
            'page' => 'reference-data/edit'
        ];
        return view('main', $viewData);
    }

    public function update(Request $req, $type, $id) {
        if (!session()->has('log')) return redirect('/');
        if ($type === 'designation') {
            $req->merge(['name' => strtoupper(trim((string) $req->input('name')))]);
        }

        $rules = [
            'name' => 'required|string|max:255',
            'order' => 'nullable|integer|min:0',
            'status' => 'nullable|in:0,1',
        ];
        if ($type === 'designation') {
            $rules['name'] = ['required', 'string', 'max:255', Rule::unique('designations', 'name')->ignore($id)];
            $rules['title'] = 'nullable|string|max:100';
        }
        $validated = $req->validate($rules);

        $model = $this->getModel($type);
        $item = $model::findOrFail($id);
        $values = [
            'name' => strtoupper(trim($req->name)),
            'order' => $validated['order'] ?? 0,
            'status' => $validated['status'] ?? '1',
        ];
        if ($type === 'designation') {
            // Preserve the exact casing and punctuation entered by the administrator.
            $values['title'] = trim((string) ($validated['title'] ?? '')) ?: null;
        }
        $item->update($values);

        if ($req->expectsJson()) {
            return response()->json(['message' => 'Designation updated.', 'item' => $item->fresh()]);
        }

        return redirect("/reference-data/$type")->with('success', ucfirst($type) . ' updated successfully!');
    }

    public function delete(Request $req, $type, $id) {
        if (!session()->has('log')) return redirect('/');

        $model = $this->getModel($type);
        $item = $model::findOrFail($id);
        if ($type === 'designation' && \Illuminate\Support\Facades\DB::table('staff')->where('designation_id', $id)->exists()) {
            $message = 'This designation is assigned to staff. Update or move those staff records before deleting it.';
            if ($req->expectsJson()) return response()->json(['message' => $message], 409);
            return redirect("/reference-data/$type")->with('error', $message);
        }
        $item->delete();

        if ($req->expectsJson()) {
            return response()->json(['message' => ucfirst($type) . ' deleted.']);
        }

        return redirect("/reference-data/$type")->with('success', ucfirst($type) . ' deleted successfully!');
    }

    public function bulkUpload($type) {
        if (!session()->has('log')) return redirect('/');
        $viewData = [
            'type' => $type,
            'page' => 'reference-data/bulk-upload'
        ];
        return view('main', $viewData);
    }

    public function processBulkUpload(Request $req, $type) {
        if (!session()->has('log')) return redirect('/');

        $req->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv'
        ]);

        $model = $this->getModel($type);
        $file = $req->file('file');

        if ($file->getClientOriginalExtension() === 'csv') {
            $handle = fopen($file, 'r');
            $header = fgetcsv($handle);
            $imported = 0;
            while (($row = fgetcsv($handle)) !== FALSE) {
                $values = ['order' => $row[1] ?? 0, 'status' => $row[2] ?? '1'];
                if ($type === 'designation') {
                    $values['title'] = isset($row[3]) && trim((string) $row[3]) !== '' ? trim((string) $row[3]) : null;
                }
                $model::updateOrCreate(
                    ['name' => strtoupper($row[0])],
                    $values
                );
                $imported++;
            }
            fclose($handle);
        } else {
            // Excel processing would need Laravel Excel package
            return redirect()->back()->with('error', 'Excel upload requires Laravel Excel package. Please use CSV format.');
        }

        return redirect("/reference-data/$type")->with('success', "$imported records imported successfully!");
    }

    public function downloadTemplate($type) {
        $headers = $type === 'designation' ? ['Name', 'Order', 'Status', 'Title'] : ['Name', 'Order', 'Status'];
        $filename = $type . '_template.csv';

        $callback = function() use ($headers) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headers);
            fclose($file);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=$filename",
        ]);
    }
}
