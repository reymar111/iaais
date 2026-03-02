<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Http\Requests\StoreDocumentRequest;
use App\Models\AcademicPeriod;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\DocumentVersion;
use App\Models\DocumentWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $query = Document::with(['category', 'department', 'academicPeriod', 'uploader'])
            ->latest();

        // Role-based scoping
        if ($user->isFaculty()) {
            $query->where('uploaded_by', $user->id);
        } elseif ($user->isProgramChair()) {
            $query->where(function ($q) use ($user) {
                $q->where('department_id', $user->department_id)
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
        if ($user->isDean() && $deptId = $request->input('department_id')) {
            $query->where('department_id', $deptId);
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
            'created_at'      => $doc->created_at->toDateString(),
            'category'        => $doc->category
                ? ['id' => $doc->category->id, 'name' => $doc->category->name]
                : null,
            'department'      => $doc->department
                ? ['id' => $doc->department->id, 'name' => $doc->department->name, 'code' => $doc->department->code]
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
            'departments'     => $user->isDean()
                ? Department::orderBy('name')
                    ->get(['id', 'name', 'code'])
                    ->map(fn ($d) => ['id' => $d->id, 'label' => "{$d->code} — {$d->name}"])
                : [],
            'filters'         => [
                'search'             => $request->input('search'),
                'category_id'        => $request->input('category_id'),
                'academic_period_id' => $request->input('academic_period_id'),
                'department_id'      => $request->input('department_id'),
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
        $user   = $request->user();
        $file   = $request->file('file');
        $period = AcademicPeriod::findOrFail($request->academic_period_id);

        // Store file at storage/app/documents/{department_id}/{school_year}/
        $folder     = "documents/{$user->department_id}/{$period->school_year}";
        $storedPath = $file->store($folder);

        $document = Document::create([
            'title'              => $request->title,
            'description'        => $request->description,
            'category_id'        => $request->category_id,
            'department_id'      => $user->department_id,
            'academic_period_id' => $request->academic_period_id,
            'file_path'          => $storedPath,
            'file_name'          => $file->getClientOriginalName(),
            'file_size'          => $file->getSize(),
            'file_type'          => $file->getMimeType(),
            'uploaded_by'        => $user->id,
            'status'             => DocumentStatus::Draft,
        ]);

        // Create the initial version record (version 1)
        $document->versions()->create([
            'version_number' => 1,
            'file_path'      => $storedPath,
            'file_name'      => $file->getClientOriginalName(),
            'uploaded_by'    => $user->id,
        ]);

        activity()
            ->causedBy($user)
            ->performedOn($document)
            ->log('Document uploaded');

        return redirect()
            ->route('documents.show', $document)
            ->with('success', "\"{$document->title}\" has been uploaded successfully.");
    }

    public function show(Document $document): Response
    {
        $user = request()->user();
        $this->loadDocumentRelations($document);

        return Inertia::render('Documents/Show', [
            'document'         => $this->buildDocumentPayload($document),
            'availableActions' => $this->computeAvailableActions($document, $user),
            'reviewUrl'        => route('documents.review', $document),
        ]);
    }

    public function review(Document $document): Response
    {
        $user = request()->user();
        $this->loadDocumentRelations($document);

        return Inertia::render('Documents/Review', [
            'document'         => $this->buildDocumentPayload($document),
            'availableActions' => $this->computeAvailableActions($document, $user),
            'workflowUrl'      => route('documents.workflow', $document),
        ]);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function loadDocumentRelations(Document $document): void
    {
        $document->load([
            'category',
            'department',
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
            'department'      => $document->department
                ? ['id' => $document->department->id, 'name' => $document->department->name, 'code' => $document->department->code]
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
                    'created_at'     => $v->created_at->format('M d, Y g:i A'),
                    'uploader'       => $v->uploader
                        ? ['id' => $v->uploader->id, 'name' => $v->uploader->name]
                        : null,
                    'download_url'   => route('documents.versions.download', [$document, $v]),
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

        if ($user->isProgramChair() && $document->department_id === $user->department_id) {
            if ($document->status === DocumentStatus::Submitted) {
                $actions[] = 'approve';
                $actions[] = 'return_by_chair';
            }
            if ($document->status === DocumentStatus::ApprovedByChair) {
                $actions[] = 'transmit';
            }
        }

        if ($user->isDean() && $document->status === DocumentStatus::Transmitted) {
            $actions[] = 'accept';
            $actions[] = 'return_by_dean';
        }

        return $actions;
    }

    public function preview(Document $document): \Illuminate\Http\Response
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

    public function edit(Document $document): Response
    {
        return Inertia::render('Documents/Edit', ['document' => $document]);
    }

    public function update(Document $document): never
    {
        abort(501, 'Not implemented yet.');
    }

    public function destroy(Document $document): never
    {
        abort(501, 'Not implemented yet.');
    }
}
