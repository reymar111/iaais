<?php

namespace App\Http\Controllers;

use App\Models\DocumentCategory;
use Inertia\Inertia;
use Inertia\Response;

class DocumentCategoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('DocumentCategories/Index');
    }

    public function create(): Response
    {
        return Inertia::render('DocumentCategories/Create');
    }

    public function store(): never
    {
        abort(501, 'Not implemented yet.');
    }

    public function show(DocumentCategory $documentCategory): Response
    {
        return Inertia::render('DocumentCategories/Show', ['documentCategory' => $documentCategory]);
    }

    public function edit(DocumentCategory $documentCategory): Response
    {
        return Inertia::render('DocumentCategories/Edit', ['documentCategory' => $documentCategory]);
    }

    public function update(DocumentCategory $documentCategory): never
    {
        abort(501, 'Not implemented yet.');
    }

    public function destroy(DocumentCategory $documentCategory): never
    {
        abort(501, 'Not implemented yet.');
    }
}
