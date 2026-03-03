<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AcademicPeriodController extends Controller
{
    public function index(): Response
    {
        $periods = AcademicPeriod::withCount('documents')
            ->orderByDesc('school_year')
            ->orderBy('semester')
            ->paginate(20);

        return Inertia::render('Admin/AcademicPeriods/Index', [
            'periods' => $periods,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/AcademicPeriods/CreateEdit', [
            'mode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'school_year' => ['required', 'string', 'regex:/^\d{4}-\d{4}$/'],
            'semester'    => ['required', 'in:1st,2nd,summer'],
            'is_active'   => ['boolean'],
        ]);

        $period = DB::transaction(function () use ($data): AcademicPeriod {
            if (!empty($data['is_active'])) {
                AcademicPeriod::query()->update(['is_active' => false]);
            }

            $period = AcademicPeriod::create($data);

            activity()
                ->causedBy(auth()->user())
                ->performedOn($period)
                ->log('Academic period created');

            return $period;
        });



        return redirect()->route('admin.academic-periods.index')
            ->with('success', "Academic period \"{$period->full_label}\" has been created.");
    }

    public function edit(AcademicPeriod $academicPeriod): Response
    {
        return Inertia::render('Admin/AcademicPeriods/CreateEdit', [
            'mode'   => 'edit',
            'period' => $academicPeriod,
        ]);
    }

    public function update(Request $request, AcademicPeriod $academicPeriod): RedirectResponse
    {
        $data = $request->validate([
            'school_year' => ['required', 'string', 'regex:/^\d{4}-\d{4}$/'],
            'semester'    => ['required', 'in:1st,2nd,summer'],
            'is_active'   => ['boolean'],
        ]);

        DB::transaction(function () use ($data, $academicPeriod) {
            if (!empty($data['is_active'])) {
                AcademicPeriod::where('id', '!=', $academicPeriod->id)->update(['is_active' => false]);
            }

            $academicPeriod->update($data);

            activity()
                ->causedBy(auth()->user())
                ->performedOn($academicPeriod)
                ->log('Academic period updated');
        });

        return redirect()->route('admin.academic-periods.index')
            ->with('success', "Academic period \"{$academicPeriod->full_label}\" has been updated.");
    }

    public function toggleActive(AcademicPeriod $academicPeriod): RedirectResponse
    {
        DB::transaction(function () use ($academicPeriod) {
            // Set all others inactive, then activate this one
            AcademicPeriod::query()->update(['is_active' => false]);
            $academicPeriod->update(['is_active' => true]);

            activity()
                ->causedBy(auth()->user())
                ->performedOn($academicPeriod)
                ->log('Academic period set as active');
        });

        return back()->with('success', "\"{$academicPeriod->full_label}\" is now the active academic period.");
    }

    public function destroy(AcademicPeriod $academicPeriod): RedirectResponse
    {
        if ($academicPeriod->documents()->exists()) {
            return back()->with('error', 'Cannot delete an academic period that has documents.');
        }

        activity()
            ->causedBy(auth()->user())
            ->performedOn($academicPeriod)
            ->log('Academic period deleted');

        $academicPeriod->delete();

        return redirect()->route('admin.academic-periods.index')
            ->with('success', "Academic period \"{$academicPeriod->full_label}\" has been deleted.");
    }
}
