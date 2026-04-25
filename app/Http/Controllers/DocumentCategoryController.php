<?php

namespace App\Http\Controllers;

use App\Models\DocumentCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class DocumentCategoryController extends Controller
{
    public function index(Request $request): Response
    {
        $categories = DocumentCategory::withCount('documents')
            ->when($request->input('search'), function ($q, $s) {
                $q->where('name', 'like', "%{$s}%");
            })
            ->when($request->input('section'), function ($q, $s) {
                $q->where('section', $s);
            })
            ->orderBy('section')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('DocumentCategories/Index', [
            'categories' => $categories,
            'filters'    => $request->only(['search', 'section']),
            'sections'   => $this->sectionOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('DocumentCategories/CreateEdit', [
            'mode'     => 'create',
            'sections' => $this->sectionOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'              => ['required', 'string', 'max:255', 'unique:document_categories,name'],
            'section'           => ['required', 'string', 'in:' . implode(',', array_column($this->sectionOptions(), 'value'))],
            'requires_workflow' => ['required', 'boolean'],
        ]);

        $data['slug'] = Str::slug($data['name']);

        $category = DocumentCategory::create($data);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($category)
            ->log('Document category created');

        return redirect()->route('document-categories.index')
            ->with('success', "Category \"{$category->name}\" has been created.");
    }

    public function edit(DocumentCategory $documentCategory): Response
    {
        return Inertia::render('DocumentCategories/CreateEdit', [
            'mode'     => 'edit',
            'category' => $documentCategory,
            'sections' => $this->sectionOptions(),
        ]);
    }

    public function update(Request $request, DocumentCategory $documentCategory): RedirectResponse
    {
        $data = $request->validate([
            'name'              => ['required', 'string', 'max:255', "unique:document_categories,name,{$documentCategory->id}"],
            'section'           => ['required', 'string', 'in:' . implode(',', array_column($this->sectionOptions(), 'value'))],
            'requires_workflow' => ['required', 'boolean'],
        ]);

        $data['slug'] = Str::slug($data['name']);

        $documentCategory->update($data);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($documentCategory)
            ->log('Document category updated');

        return redirect()->route('document-categories.index')
            ->with('success', "Category \"{$documentCategory->name}\" has been updated.");
    }

    public function destroy(DocumentCategory $documentCategory): RedirectResponse
    {
        if ($documentCategory->documents()->exists()) {
            return back()->with('error', 'Cannot delete a category that has documents assigned.');
        }

        activity()
            ->causedBy(auth()->user())
            ->performedOn($documentCategory)
            ->log('Document category deleted');

        $documentCategory->delete();

        return redirect()->route('document-categories.index')
            ->with('success', "Category \"{$documentCategory->name}\" has been deleted.");
    }

    private function sectionOptions(): array
    {
        return [
            ['value' => 'academic_policies',      'label' => 'I — Academic Policies & Mandates'],
            ['value' => 'curriculum_program',      'label' => 'II — Curriculum & Program Documents'],
            ['value' => 'faculty_records',         'label' => 'III — Faculty Records & Development Files'],
            ['value' => 'academic_planning',       'label' => 'IV — Academic Planning & Reports'],
            ['value' => 'student_records',         'label' => 'V — Student Academic Records'],
            ['value' => 'qa_accreditation',        'label' => 'VI — Quality Assurance & Accreditation'],
            ['value' => 'ched_compliance',         'label' => 'VII — CHED Compliance'],
            ['value' => 'instructional_resources', 'label' => 'VIII — Instructional & Learning Resources'],
            ['value' => 'admin_governance',        'label' => 'IX — Administrative & Governance Documents'],
            ['value' => 'monitoring_tools',        'label' => 'X — Special Monitoring Tools'],
        ];
    }
}
