<?php
namespace App\Imports;

use Maatwebsite\Excel\Concerns\ToCollection;
use Illuminate\Support\Collection;
use App\Models\Course;

class CourseImport implements ToCollection
{
    protected $data = [];
    protected $firstRow = true; // Flag to exclude the first row
    protected ?array $academicContext;

    public function __construct(?array $academicContext = null)
    {
        $this->academicContext = $academicContext;
    }

    public function collection(Collection $rows)
    {
        set_time_limit(0);
        foreach ($rows as $row) {
            if ($this->firstRow) {
                $this->firstRow = false;
                continue; // Skip the first row
            }

            // The course-page import uses its selected academic context and ignores
            // spreadsheet columns H-J. Keep the original mapping for legacy callers.
            if (!empty($row[0])) {
                $faculty = $this->academicContext['faculty'] ?? strtoupper($row[7] ?? '');
                $department = $this->academicContext['department'] ?? strtoupper($row[8] ?? '');
                $program = $this->academicContext['program'] ?? strtoupper($row[9] ?? '');
                Course::updateOrCreate(
                    ['code' => strtoupper(str_replace(' ', '', $row[0]))],
                    ['title' => strtoupper(addslashes($row[1])),
                    'type' => strtoupper($row[2]),
                    'class' => strtoupper($row[3]),
                    'unit' => strtoupper($row[4]),
                    'level' => strtoupper($row[5]),
                    'semester' => strtoupper($row[6]),
                    'faculty' => $faculty,
                    'department' => $department,
                    'program' => $program,
                    'status' => '1'
                    ]
                );
            }
        }
    }
}

