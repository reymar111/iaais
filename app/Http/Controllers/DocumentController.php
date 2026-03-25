<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Http\Requests\StoreDocumentRequest;
use App\Http\Requests\UpdateDocumentRequest;
use App\Models\AcademicPeriod;
use App\Models\Document;
use App\Models\Program;
use App\Models\DocumentCategory;
use App\Models\DocumentVersion;
use App\Models\DocumentWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $query = Document::with(['category', 'program', 'academicPeriod', 'uploader'])
            ->latest();

        // Role-based scoping
        if ($user->isFaculty()) {
            $query->where('uploaded_by', $user->id);
        } elseif ($user->isProgramChair()) {
            $query->where(function ($q) use ($user) {
                $q->where('program_id', $user->program_id)
                  ->orWhere('current_handler_id', $user->id);
            });
        }
        // Dean: no constraints — sees all documents

        // Text search (title or description)
        if ($search = $request->string('search')->trim()->value()) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Dropdown filters
        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }
        if ($periodId = $request->input('academic_period_id')) {
            $query->where('academic_period_id', $periodId);
        }
        if ($user->isDean() && $programId = $request->input('program_id')) {
            $query->where('program_id', $programId);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $documents = $query->paginate(15)->withQueryString();

        $documents->through(fn (Document $doc) => [
            'id'              => $doc->id,
            'title'           => $doc->title,
            'status'          => $doc->status->value,
            'status_label'    => $doc->status->label(),
            'status_color'    => $doc->status->color(),
            'created_at'      => $doc->created_at->format('M j, Y'),
            'category'        => $doc->category
                ? ['id' => $doc->category->id, 'name' => $doc->category->name]
                : null,
            'program'         => $doc->program
                ? ['id' => $doc->program->id, 'name' => $doc->program->name, 'code' => $doc->program->code]
                : null,
            'academic_period' => $doc->academicPeriod
                ? ['id' => $doc->academicPeriod->id, 'label' => $doc->academicPeriod->full_label]
                : null,
            'uploader'        => $doc->uploader
                ? ['id' => $doc->uploader->id, 'name' => $doc->uploader->name]
                : null,
        ]);

        return Inertia::render('Documents/Index', [
            'documents'       => $documents,
            'categories'      => DocumentCategory::orderBy('name')
                ->get(['id', 'name'])
                ->map(fn ($c) => ['id' => $c->id, 'label' => $c->name]),
            'academicPeriods' => AcademicPeriod::orderByDesc('school_year')
                ->orderByDesc('id')
                ->get()
                ->map(fn (AcademicPeriod $p) => ['id' => $p->id, 'label' => $p->full_label]),
            'programs'        => $user->isDean()
                ? Program::orderBy('name')
                    ->get(['id', 'name', 'code'])
                    ->map(fn ($p) => ['id' => $p->id, 'label' => "{$p->code} — {$p->name}"])
                : [],
            'filters'         => [
                'search'             => $request->input('search'),
                'category_id'        => $request->input('category_id'),
                'academic_period_id' => $request->input('academic_period_id'),
                'program_id'         => $request->input('program_id'),
                'status'             => $request->input('status'),
            ],
            'userRole'        => $user->role->value,
        ]);
    }

    public function create(): Response
    {
        $activePeriod = AcademicPeriod::where('is_active', true)->first();

        return Inertia::render('Documents/Upload', [
            'categories'     => DocumentCategory::orderBy('name')->get(['id', 'name', 'slug']),
            'academicPeriods' => AcademicPeriod::orderByDesc('school_year')
                ->orderByDesc('id')
                ->get()
                ->map(fn (AcademicPeriod $p) => [
                    'id'        => $p->id,
                    'label'     => $p->full_label,
                    'is_active' => $p->is_active,
                ]),
            'activePeriodId' => $activePeriod?->id,
        ]);
    }

    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        $user      = $request->user();
        $period    = AcademicPeriod::findOrFail($request->academic_period_id);
        $folder    = "documents/{$user->program_id}/{$period->school_year}";
        $files     = $request->file('files');
        $fileCount = count($files);

        $title = DB::transaction(function () use ($request, $user, $folder, $files): string {
            $firstFile = $files[0];
            $firstPath = $firstFile->store($folder);

            $document = Document::create([
                'title'              => $request->title,
                'description'        => $request->description,
                'category_id'        => $request->category_id,
                'program_id'         => $user->program_id,
                'academic_period_id' => $request->academic_period_id,
                'file_path'          => $firstPath,
                'file_name'          => $firstFile->getClientOriginalName(),
                'file_size'          => $firstFile->getSize(),
                'file_type'          => $firstFile->getMimeType(),
                'uploaded_by'        => $user->id,
                'status'             => DocumentStatus::Draft,
            ]);

            foreach ($files as $index => $file) {
                $storedPath = $index === 0 ? $firstPath : $file->store($folder);
                $document->versions()->create([
                    'version_number' => $index + 1,
                    'file_path'      => $storedPath,
                    'file_name'      => $file->getClientOriginalName(),
                    'uploaded_by'    => $user->id,
                ]);
            }

            return $document->title;
        });

        activity()
            ->causedBy($user)
            ->log("Document '{$title}' uploaded with {$fileCount} file(s)");

        return redirect()
            ->route('documents.index')
            ->with('success', "\"{$title}\" has been uploaded successfully with {$fileCount} file(s).");
    }

    public function show(Document $document): Response
    {
        $user = request()->user();
        $this->loadDocumentRelations($document);

        $canEdit = $user->isFaculty()
            && $document->uploaded_by === $user->id
            && in_array($document->status, [DocumentStatus::Draft, DocumentStatus::ReturnedByChair]);

        return Inertia::render('Documents/Show', [
            'document'         => $this->buildDocumentPayload($document),
            'availableActions' => $this->computeAvailableActions($document, $user),
            'reviewUrl'        => route('documents.review', $document),
            'editUrl'          => $canEdit ? route('documents.edit', $document) : null,
        ]);
    }

    public function review(Document $document): Response
    {
        $user = request()->user();
        $this->loadDocumentRelations($document);

        $canEdit = $user->isFaculty()
            && $document->uploaded_by === $user->id
            && in_array($document->status, [DocumentStatus::Draft, DocumentStatus::ReturnedByChair]);

        return Inertia::render('Documents/Review', [
            'document'         => $this->buildDocumentPayload($document),
            'availableActions' => $this->computeAvailableActions($document, $user),
            'workflowUrl'      => route('documents.workflow', $document),
            'editUrl'          => $canEdit ? route('documents.edit', $document) : null,
        ]);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function loadDocumentRelations(Document $document): void
    {
        $document->load([
            'category',
            'program',
            'academicPeriod',
            'uploader',
            'currentHandler',
            'versions.uploader',
            'workflows.actor',
        ]);
    }

    private function buildDocumentPayload(Document $document): array
    {
        return [
            'id'              => $document->id,
            'title'           => $document->title,
            'description'     => $document->description,
            'status'          => $document->status->value,
            'status_label'    => $document->status->label(),
            'status_color'    => $document->status->color(),
            'file_name'       => $document->file_name,
            'file_size'       => $document->file_size,
            'file_type'       => $document->file_type,
            'preview_url'     => route('documents.preview', $document),
            'download_url'    => route('documents.download', $document),
            'created_at'      => $document->created_at->format('M d, Y g:i A'),
            'updated_at'      => $document->updated_at->format('M d, Y g:i A'),
            'category'        => $document->category
                ? ['id' => $document->category->id, 'name' => $document->category->name]
                : null,
            'program'         => $document->program
                ? ['id' => $document->program->id, 'name' => $document->program->name, 'code' => $document->program->code]
                : null,
            'academic_period' => $document->academicPeriod
                ? ['id' => $document->academicPeriod->id, 'label' => $document->academicPeriod->full_label]
                : null,
            'uploader'        => $document->uploader
                ? ['id' => $document->uploader->id, 'name' => $document->uploader->name]
                : null,
            'current_handler' => $document->currentHandler
                ? ['id' => $document->currentHandler->id, 'name' => $document->currentHandler->name]
                : null,
            'versions'        => $document->versions()
                ->with('uploader')
                ->orderByDesc('version_number')
                ->get()
                ->map(fn (DocumentVersion $v) => [
                    'id'             => $v->id,
                    'version_number' => $v->version_number,
                    'file_name'      => $v->file_name,
                    'file_type'      => Storage::exists($v->file_path) ? Storage::mimeType($v->file_path) : null,
                    'created_at'     => $v->created_at->format('M d, Y g:i A'),
                    'uploader'       => $v->uploader
                        ? ['id' => $v->uploader->id, 'name' => $v->uploader->name]
                        : null,
                    'download_url'   => route('documents.versions.download', [$document, $v]),
                    'preview_url'    => route('documents.versions.preview', [$document, $v]),
                ]),
            'workflows'       => $document->workflows()
                ->with('actor')
                ->orderBy('created_at')
                ->get()
                ->map(fn (DocumentWorkflow $w) => [
                    'id'          => $w->id,
                    'action'      => $w->action,
                    'from_status' => $w->from_status?->value,
                    'from_label'  => $w->from_status?->label(),
                    'to_status'   => $w->to_status->value,
                    'to_label'    => $w->to_status->label(),
                    'to_color'    => $w->to_status->color(),
                    'remarks'     => $w->remarks,
                    'created_at'  => $w->created_at->format('M d, Y g:i A'),
                    'actor'       => $w->actor
                        ? ['id' => $w->actor->id, 'name' => $w->actor->name]
                        : null,
                ]),
        ];
    }

    private function computeAvailableActions(Document $document, \App\Models\User $user): array
    {
        $actions = [];

        if ($user->isFaculty() && $document->uploaded_by === $user->id) {
            if ($document->status === DocumentStatus::Draft) {
                $actions[] = 'submit';
            }
            if (in_array($document->status, [DocumentStatus::ReturnedByChair, DocumentStatus::ReturnedByDean])) {
                $actions[] = 'resubmit';
            }
        }

        if ($user->isProgramChair() && $document->program_id === $user->program_id) {
            if ($document->status === DocumentStatus::Submitted) {
                $actions[] = 'approve';
                $actions[] = 'return_by_chair';
            }
            if ($document->status === DocumentStatus::ApprovedByChair) {
                $actions[] = 'transmit';
            }
            if ($document->status === DocumentStatus::ReturnedByDean) {
                $actions[] = 'transmit';        // Re-transmit back to Dean
                $actions[] = 'return_by_chair';  // Return further to Faculty
            }
        }

        if ($user->isDean() && $document->status === DocumentStatus::Transmitted) {
            $actions[] = 'accept';
            $actions[] = 'return_by_dean';
        }

        return $actions;
    }

    public function preview(Document $document): BinaryFileResponse
    {
        abort_if(! Storage::exists($document->file_path), 404, 'File not found.');

        return response()->file(Storage::path($document->file_path));
    }

    public function download(Document $document): BinaryFileResponse
    {
        abort_if(! Storage::exists($document->file_path), 404, 'File not found.');

        return response()->download(Storage::path($document->file_path), $document->file_name);
    }

    public function downloadVersion(Document $document, DocumentVersion $version): BinaryFileResponse
    {
        abort_if($version->document_id !== $document->id, 404);
        abort_if(! Storage::exists($version->file_path), 404, 'File not found.');

        return response()->download(Storage::path($version->file_path), $version->file_name);
    }

    public function previewVersion(Document $document, DocumentVersion $version): BinaryFileResponse
    {
        abort_if($version->document_id !== $document->id, 404);
        abort_if(! Storage::exists($version->file_path), 404, 'File not found.');

        return response()->file(Storage::path($version->file_path));
    }

    public function edit(Document $document): Response
    {
        $user = request()->user();

        abort_unless(
            $user->isFaculty()
            && $document->uploaded_by === $user->id
            && in_array($document->status, [DocumentStatus::Draft, DocumentStatus::ReturnedByChair]),
            403,
            'You can only edit your own draft or returned documents.',
        );

        $document->load(['versions.uploader', 'category', 'academicPeriod']);

        return Inertia::render('Documents/Edit', [
            'document' => [
                'id'                => $document->id,
                'title'             => $document->title,
                'description'       => $document->description,
                'category_id'       => $document->category_id,
                'academic_period_id' => $document->academic_period_id,
                'versions'          => $document->versions()
                    ->with('uploader')
                    ->orderBy('version_number')
                    ->get()
                    ->map(fn (DocumentVersion $v) => [
                        'id'             => $v->id,
                        'version_number' => $v->version_number,
                        'file_name'      => $v->file_name,
                        'created_at'     => $v->created_at->format('M d, Y g:i A'),
                        'uploader'       => $v->uploader
                            ? ['id' => $v->uploader->id, 'name' => $v->uploader->name]
                            : null,
                    ]),
            ],
            'categories'      => DocumentCategory::orderBy('name')->get(['id', 'name', 'slug']),
            'academicPeriods' => AcademicPeriod::orderByDesc('school_year')
                ->orderByDesc('id')
                ->get()
                ->map(fn (AcademicPeriod $p) => [
                    'id'        => $p->id,
                    'label'     => $p->full_label,
                    'is_active' => $p->is_active,
                ]),
        ]);
    }

    public function update(UpdateDocumentRequest $request, Document $document): RedirectResponse
    {
        $user = $request->user();
        $period = AcademicPeriod::findOrFail($request->academic_period_id);
        $folder = "documents/{$user->program_id}/{$period->school_year}";

        DB::transaction(function () use ($request, $document, $user, $folder) {
            // Update metadata
            $document->update([
                'title'              => $request->title,
                'description'        => $request->description,
                'category_id'        => $request->category_id,
                'academic_period_id' => $request->academic_period_id,
            ]);

            // Remove versions if requested
            if ($request->filled('remove_versions')) {
                $versionsToRemove = $document->versions()
                    ->whereIn('id', $request->remove_versions)
                    ->get();

                foreach ($versionsToRemove as $version) {
                    Storage::delete($version->file_path);
                    $version->delete();
                }
            }

            // Add new files
            if ($request->hasFile('new_files')) {
                $maxVersion = $document->versions()->max('version_number') ?? 0;

                foreach ($request->file('new_files') as $index => $file) {
                    $storedPath = $file->store($folder);
                    $document->versions()->create([
                        'version_number' => $maxVersion + $index + 1,
                        'file_path'      => $storedPath,
                        'file_name'      => $file->getClientOriginalName(),
                        'uploaded_by'    => $user->id,
                    ]);
                }
            }

            // Update the document's primary file to the latest version
            $latestVersion = $document->versions()->orderByDesc('version_number')->first();
            if ($latestVersion) {
                $document->update([
                    'file_path' => $latestVersion->file_path,
                    'file_name' => $latestVersion->file_name,
                    'file_size' => Storage::size($latestVersion->file_path),
                    'file_type' => Storage::mimeType($latestVersion->file_path),
                ]);
            }
        });

        activity()
            ->causedBy($user)
            ->performedOn($document)
            ->log("Document '{$document->title}' updated");

        return redirect()
            ->route('documents.show', $document)
            ->with('success', "\"{$document->title}\" has been updated successfully.");
    }

    public function destroy(Document $document): RedirectResponse
    {
        $user = request()->user();

        abort_unless(
            $user->isFaculty()
            && $document->uploaded_by === $user->id
            && $document->status === DocumentStatus::Draft,
            403,
            'You can only delete your own draft documents.',
        );

        $title = $document->title;

        DB::transaction(function () use ($document) {
            // Delete all version files from storage
            foreach ($document->versions as $version) {
                Storage::delete($version->file_path);
            }
            Storage::delete($document->file_path);

            $document->versions()->delete();
            $document->workflows()->delete();
            $document->delete();
        });

        activity()
            ->causedBy($user)
            ->log("Document '{$title}' deleted");

        return redirect()
            ->route('documents.index')
            ->with('success', "\"{$title}\" has been deleted.");
    }
}
