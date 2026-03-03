<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        $module      = $request->input('module');
        $causerId    = $request->input('causer_id');
        $description = $request->input('description');
        $dateFrom    = $request->input('date_from');
        $dateTo      = $request->input('date_to');

        $activities = Activity::with(['causer', 'subject'])
            ->when($module,      fn ($q) => $q->where('log_name', $module))
            ->when($causerId,    fn ($q) => $q->where('causer_id', $causerId))
            ->when($description, fn ($q) => $q->where('description', $description))
            ->when($dateFrom,    fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo,      fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->latest()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Activity $a) => [
                'id'             => $a->id,
                'log_name'       => $a->log_name,
                'description'    => $a->description,
                'change_summary' => $this->changeSummary($a),
                'causer_name'    => $a->causer?->name ?? 'System',
                'subject_label'  => $this->subjectLabel($a),
                'subject_url'    => $this->subjectUrl($a),
                'created_at'     => $a->created_at->format('M d, Y H:i'),
            ]);

        $users = User::orderBy('name')->get(['id', 'name']);

        return Inertia::render('ActivityLogs/Index', [
            'activities' => $activities,
            'users'      => $users,
            'filters'    => $request->only(['module', 'causer_id', 'description', 'date_from', 'date_to']),
        ]);
    }

    // ── Private helpers ────────────────────────────────────────────────────────

    private function changeSummary(Activity $a): string
    {
        if ($a->description === 'created') {
            return 'Record created';
        }

        $attrs = $a->properties->get('attributes', []);

        if (empty($attrs)) {
            return ucfirst($a->description);
        }

        $fields = collect(array_keys($attrs))
            ->map(fn ($k) => str_replace('_', ' ', $k))
            ->join(', ');

        return "Updated: {$fields}";
    }

    private function subjectLabel(Activity $a): string
    {
        if (! $a->subject_id) {
            return '—';
        }

        return match (class_basename($a->subject_type ?? '')) {
            'Document' => $a->subject?->title ?? "Document #{$a->subject_id}",
            'User'     => $a->subject?->name  ?? "User #{$a->subject_id}",
            default    => "#{$a->subject_id}",
        };
    }

    private function subjectUrl(Activity $a): ?string
    {
        if (! $a->subject_id) {
            return null;
        }

        return match (class_basename($a->subject_type ?? '')) {
            'Document' => route('documents.show', $a->subject_id),
            default    => null,
        };
    }
}
