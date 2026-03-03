<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DepartmentController extends Controller
{
    public function index(Request $request): Response
    {
        $departments = Department::withCount('programs')
            ->when($request->input('search'), function ($q, $s) {
                $q->where(function ($q) use ($s) {
                    $q->where('name', 'like', "%{$s}%")
                      ->orWhere('code', 'like', "%{$s}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Departments/Index', [
            'departments' => $departments,
            'filters'     => $request->only(['search']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Departments/CreateEdit', [
            'mode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', 'unique:departments,code'],
        ]);

        $department = Department::create($data);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($department)
            ->log('Department created');

        return redirect()->route('admin.departments.index')
            ->with('success', "Department \"{$department->name}\" has been created.");
    }

    public function edit(Department $department): Response
    {
        return Inertia::render('Admin/Departments/CreateEdit', [
            'mode'       => 'edit',
            'department' => $department,
        ]);
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', "unique:departments,code,{$department->id}"],
        ]);

        $department->update($data);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($department)
            ->log('Department updated');

        return redirect()->route('admin.departments.index')
            ->with('success', "Department \"{$department->name}\" has been updated.");
    }

    public function destroy(Department $department): RedirectResponse
    {
        if ($department->programs()->exists()) {
            return back()->with('error', 'Cannot delete a department that has programs assigned.');
        }

        activity()
            ->causedBy(auth()->user())
            ->performedOn($department)
            ->log('Department deleted');

        $department->delete();

        return redirect()->route('admin.departments.index')
            ->with('success', "Department \"{$department->name}\" has been deleted.");
    }
}
