<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class DocumentReportExport implements WithMultipleSheets
{
    public function __construct(
        private readonly array $data,
        private readonly string $type,
    ) {}

    public function sheets(): array
    {
        return match ($this->type) {
            'document_summary'      => $this->documentSummarySheets(),
            'submission_compliance' => $this->complianceSheets(),
            'department_report'     => $this->departmentSheets(),
            'faculty_checklist'     => $this->facultyChecklistSheets(),
        };
    }

    // ── Sheet builders ────────────────────────────────────────────────────────

    private function documentSummarySheets(): array
    {
        return [
            new SimpleSheet(
                'By Status',
                ['Status', 'Count'],
                collect($this->data['by_status'])->map(fn ($r) => [$r['status'], $r['count']]),
            ),
            new SimpleSheet(
                'By Category',
                ['Category', 'Count'],
                collect($this->data['by_category'])->map(fn ($r) => [$r['name'], $r['count']]),
            ),
            new SimpleSheet(
                'By Program',
                ['Program', 'Count'],
                collect($this->data['by_program'])->map(fn ($r) => [$r['name'], $r['count']]),
            ),
        ];
    }

    private function complianceSheets(): array
    {
        $details = collect();
        foreach ($this->data['departments'] as $dept) {
            foreach ($dept['faculty'] as $f) {
                $details->push([
                    $dept['name'],
                    $f['name'],
                    $f['submitted'],
                    $f['compliant'] ? 'Yes' : 'No',
                ]);
            }
        }

        $summary = collect($this->data['departments'])->map(fn ($d) => [
            $d['name'],
            $d['total_faculty'],
            $d['faculty_submitted'],
            $d['compliance_pct'] . '%',
        ]);

        return [
            new SimpleSheet(
                'Faculty Details',
                ['Department', 'Faculty Name', 'Documents Submitted', 'Compliant'],
                $details,
            ),
            new SimpleSheet(
                'Department Summary',
                ['Department', 'Total Faculty', 'Compliant Faculty', 'Compliance %'],
                $summary,
            ),
        ];
    }

    private function facultyChecklistSheets(): array
    {
        $categories = $this->data['categories'];   // [['id' => N, 'name' => '...'], ...]
        $headers    = array_merge(
            ['Faculty Name'],
            array_column($categories, 'name'),
        );

        $sheets = [];

        foreach ($this->data['programs'] as $program) {
            $rows = collect($program['rows'])->map(function (array $row) use ($categories) {
                $cells = [$row['faculty_name']];
                foreach ($categories as $cat) {
                    $status  = $row['statuses'][$cat['id']] ?? null;
                    $cells[] = $status === 'accepted'  ? "\u{2713}"   // ✓
                             : ($status !== null        ? '!'
                             :                           '');
                }
                return $cells;
            });

            $sheets[] = new SimpleSheet(
                substr($program['code'], 0, 31),
                $headers,
                $rows,
            );
        }

        return $sheets;
    }

    private function departmentSheets(): array
    {
        return collect($this->data['departments'])->map(function ($dept) {
            $rows = collect($dept['by_status'])->map(fn ($s) => [$s['status'], $s['count']]);

            return new SimpleSheet(
                substr($dept['code'], 0, 31), // Excel sheet titles max 31 chars
                ['Status', 'Count'],
                $rows,
            );
        })->all();
    }
}
