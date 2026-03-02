<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkflowActionRequest;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Services\DocumentWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class DocumentWorkflowController extends Controller
{
    public function __construct(private readonly DocumentWorkflowService $workflowService) {}

    public function action(WorkflowActionRequest $request, Document $document): RedirectResponse
    {
        $action  = $request->validated('action');
        $remarks = $request->validated('remarks');
        $user    = $request->user();

        // Authorize the specific workflow action via DocumentPolicy
        match ($action) {
            'submit'          => $this->authorize('submit',        $document),
            'approve'         => $this->authorize('approve',       $document),
            'return_by_chair' => $this->authorize('returnByChair', $document),
            'transmit'        => $this->authorize('transmit',      $document),
            'accept'          => $this->authorize('accept',        $document),
            'return_by_dean'  => $this->authorize('returnByDean',  $document),
            'resubmit'        => $this->authorize('resubmit',      $document),
        };

        try {
            if ($action === 'resubmit' && $request->hasFile('file')) {
                // Store new file version then resubmit atomically
                DB::transaction(function () use ($request, $document, $user): void {
                    $this->storeNewVersion($request->file('file'), $document, $user);
                    $this->workflowService->resubmit($document, $user);
                });
            } else {
                match ($action) {
                    'submit'          => $this->workflowService->submit($document, $user),
                    'approve'         => $this->workflowService->approve($document, $user),
                    'return_by_chair' => $this->workflowService->returnByChair($document, $user, (string) $remarks),
                    'transmit'        => $this->workflowService->transmit($document, $user),
                    'accept'          => $this->workflowService->accept($document, $user),
                    'return_by_dean'  => $this->workflowService->returnByDean($document, $user, (string) $remarks),
                    'resubmit'        => $this->workflowService->resubmit($document, $user),
                };
            }
        } catch (\RuntimeException $e) {
            return redirect()
                ->route('documents.index')
                ->with('error', $e->getMessage());
        }

        $successMessages = [
            'submit'          => 'Document submitted to Program Chair.',
            'approve'         => 'Document approved.',
            'return_by_chair' => 'Document returned to faculty.',
            'transmit'        => 'Document transmitted to Dean.',
            'accept'          => 'Document accepted.',
            'return_by_dean'  => 'Document returned to Program Chair.',
            'resubmit'        => 'Document resubmitted.',
        ];

        return redirect()
            ->route('documents.index')
            ->with('success', $successMessages[$action]);
    }

    private function storeNewVersion(UploadedFile $file, Document $document, \App\Models\User $user): void
    {
        $document->loadMissing('academicPeriod');

        $year   = $document->academicPeriod?->school_year ?? now()->year;
        $folder = "documents/{$document->department_id}/{$year}";
        $path   = $file->store($folder);

        $nextVersion = $document->versions()->max('version_number') + 1;

        DocumentVersion::create([
            'document_id'    => $document->id,
            'version_number' => $nextVersion,
            'file_path'      => $path,
            'file_name'      => $file->getClientOriginalName(),
            'uploaded_by'    => $user->id,
        ]);

        $document->update([
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'file_type' => $file->getMimeType(),
        ]);
    }
}
