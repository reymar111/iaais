<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProgramController extends Controller
{
    public function index(Request $request): Response
    {
        $programs = Program::with('department')
            ->withCount('users')
            ->when($request->input('department_id'), fn ($q, $d) => $q->where('department_id', $d))
            ->when($request->input('search'), function ($q, $s) {
                $q->where(function ($q) use ($s) {
                    $q->where('name', 'like', "%{$s}%")
                      ->orWhere('code', 'like', "%{$s}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Programs/Index', [
            'programs'    => $programs,
            'departments' => Department::orderBy('name')->get(['id', 'name', 'code']),
            'filters'     => $request->only(['search', 'department_id']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Programs/CreateEdit', [
            'mode'        => 'create',
            'departments' => Department::orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'code'          => ['required', 'string', 'max:20', 'unique:programs,code'],
            'department_id' => ['required', 'exists:departments,id'],
        ]);

        $program = Program::create($data);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($program)
            ->log('Program created');

        return redirect()->route('admin.programs.index')
            ->with('success', "Program \"{$program->name}\" has been created.");
    }

    public function edit(Program $program): Response
    {
        return Inertia::render('Admin/Programs/CreateEdit', [
            'mode'        => 'edit',
            'program'     => $program->load('department'),
            'departments' => Department::orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    public function update(Request $request, Program $program): RedirectResponse
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'code'          => ['required', 'string', 'max:20', "unique:programs,code,{$program->id}"],
            'department_id' => ['required', 'exists:departments,id'],
        ]);

        $program->update($data);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($program)
            ->log('Program updated');

        return redirect()->route('admin.programs.index')
            ->with('success', "Program \"{$program->name}\" has been updated.");
    }

    public function destroy(Program $program): RedirectResponse
    {
        if ($program->users()->exists() || $program->documents()->exists()) {
            return back()->with('error', 'Cannot delete a program with assigned users or documents.');
        }

        activity()
            ->causedBy(auth()->user())
            ->performedOn($program)
            ->log('Program deleted');

        $program->delete();

        return redirect()->route('admin.programs.index')
            ->with('success', "Program \"{$program->name}\" has been deleted.");
    }
}
