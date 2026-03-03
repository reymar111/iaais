<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/DocumentCategories/Index', [
            'categories' => $categories,
            'filters'    => $request->only(['search']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/DocumentCategories/CreateEdit', [
            'mode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:document_categories,name'],
        ]);

        $data['slug'] = Str::slug($data['name']);

        $category = DocumentCategory::create($data);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($category)
            ->log('Document category created');

        return redirect()->route('admin.document-categories.index')
            ->with('success', "Category \"{$category->name}\" has been created.");
    }

    public function edit(DocumentCategory $documentCategory): Response
    {
        return Inertia::render('Admin/DocumentCategories/CreateEdit', [
            'mode'     => 'edit',
            'category' => $documentCategory,
        ]);
    }

    public function update(Request $request, DocumentCategory $documentCategory): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', "unique:document_categories,name,{$documentCategory->id}"],
        ]);

        $data['slug'] = Str::slug($data['name']);

        $documentCategory->update($data);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($documentCategory)
            ->log('Document category updated');

        return redirect()->route('admin.document-categories.index')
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

        return redirect()->route('admin.document-categories.index')
            ->with('success', "Category \"{$documentCategory->name}\" has been deleted.");
    }
}
