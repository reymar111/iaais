<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Enums\UserRole;
use App\Models\Document;
use App\Models\DocumentWorkflow;
use App\Models\User;
use App\Notifications\DocumentWorkflowNotification;
use Illuminate\Support\Facades\DB;

class DocumentWorkflowService
{
    /**
     * Faculty submits a draft document to the Program Chair.
     */
    public function submit(Document $document, User $user): void
    {
        if ($document->is_internal) {
            throw new \RuntimeException('Internal/repository documents do not go through the approval workflow.');
        }

        if ($document->status !== DocumentStatus::Draft) {
            throw new \RuntimeException('Only draft documents can be submitted.');
        }

        $chair = $this->requireProgramChair($document->program_id);

        DB::transaction(function () use ($document, $user, $chair): void {
            $this->applyTransition(
                document: $document,
                actor: $user,
                action: 'submitted',
                toStatus: DocumentStatus::Submitted,
                handlerId: $chair->id,
            );
        });

        $chair->notify(new DocumentWorkflowNotification(
            document: $document,
            message: "{$user->name} submitted \"{$document->title}\" for your review.",
            url: "/documents/{$document->id}/review",
            actionType: 'submitted',
        ));
    }

    /**
     * Program Chair approves a submitted document.
     */
    public function approve(Document $document, User $user): void
    {
        if ($document->is_internal) {
            throw new \RuntimeException('Internal/repository documents do not go through the approval workflow.');
        }

        // Chair-uploaded docs go directly to the Dean — the chair-review stage is skipped
        if ($document->uploader->isProgramChair()) {
            throw new \RuntimeException('Documents uploaded by a Program Chair are transmitted directly to the Dean and cannot be reviewed at the chair stage.');
        }

        if ($document->status !== DocumentStatus::Submitted) {
            throw new \RuntimeException('Only submitted documents can be approved.');
        }

        DB::transaction(function () use ($document, $user): void {
            $this->applyTransition(
                document: $document,
                actor: $user,
                action: 'approved',
                toStatus: DocumentStatus::ApprovedByChair,
                handlerId: $user->id, // Chair retains ownership for the transmit step
            );
        });

        $faculty = User::find($document->uploaded_by);
        $faculty?->notify(new DocumentWorkflowNotification(
            document: $document,
            message: "Your document \"{$document->title}\" was approved by {$user->name}.",
            url: "/documents/{$document->id}",
            actionType: 'approved',
        ));
    }

    /**
     * Program Chair returns a submitted document to the Faculty with remarks.
     */
    public function returnByChair(Document $document, User $user, string $remarks): void
    {
        if ($document->is_internal) {
            throw new \RuntimeException('Internal/repository documents do not go through the approval workflow.');
        }

        // Chair-uploaded docs skip chair-review stage — they go directly to Dean
        if ($document->uploader->isProgramChair()) {
            throw new \RuntimeException('Documents uploaded by a Program Chair are transmitted directly to the Dean and cannot be reviewed at the chair stage.');
        }

        $allowedStatuses = [DocumentStatus::Submitted, DocumentStatus::ReturnedByDean];

        if (! in_array($document->status, $allowedStatuses)) {
            throw new \RuntimeException('Only submitted or dean-returned documents can be returned by the Chair.');
        }

        DB::transaction(function () use ($document, $user, $remarks): void {
            $this->applyTransition(
                document: $document,
                actor: $user,
                action: 'return_by_chair',
                toStatus: DocumentStatus::ReturnedByChair,
                handlerId: $document->uploaded_by, // Returns to original faculty uploader
                remarks: $remarks,
            );
        });

        $faculty = User::find($document->uploaded_by);
        $faculty?->notify(new DocumentWorkflowNotification(
            document: $document,
            message: "{$user->name} returned \"{$document->title}\" with remarks.",
            url: "/documents/{$document->id}/review",
            actionType: 'returned_by_chair',
        ));
    }

    /**
     * Program Chair transmits an approved document to the Dean.
     */
    public function transmit(Document $document, User $user): void
    {
        $allowedStatuses = [DocumentStatus::ApprovedByChair, DocumentStatus::ReturnedByDean];

        if (! in_array($document->status, $allowedStatuses)) {
            throw new \RuntimeException('Only approved or dean-returned documents can be transmitted to the Dean.');
        }

        $dean = $this->requireDean();

        DB::transaction(function () use ($document, $user, $dean): void {
            $this->applyTransition(
                document: $document,
                actor: $user,
                action: 'transmitted',
                toStatus: DocumentStatus::Transmitted,
                handlerId: $dean->id,
            );
        });

        $dean->notify(new DocumentWorkflowNotification(
            document: $document,
            message: "{$user->name} transmitted \"{$document->title}\" for your review.",
            url: "/documents/{$document->id}/review",
            actionType: 'transmitted',
        ));
    }

    /**
     * Dean accepts a transmitted document, finalizing it.
     */
    public function accept(Document $document, User $user): void
    {
        if ($document->status !== DocumentStatus::Transmitted) {
            throw new \RuntimeException('Only transmitted documents can be accepted.');
        }

        DB::transaction(function () use ($document, $user): void {
            $this->applyTransition(
                document: $document,
                actor: $user,
                action: 'accepted',
                toStatus: DocumentStatus::Accepted,
                handlerId: null, // Finalized — no further handler needed
            );
        });

        $chair = $this->requireProgramChair($document->program_id);
        $chair->notify(new DocumentWorkflowNotification(
            document: $document,
            message: "The Dean accepted \"{$document->title}\".",
            url: "/documents/{$document->id}",
            actionType: 'accepted',
        ));
    }

    /**
     * Dean returns a transmitted document to the Program Chair with remarks.
     */
    public function returnByDean(Document $document, User $user, string $remarks): void
    {
        if ($document->status !== DocumentStatus::Transmitted) {
            throw new \RuntimeException('Only transmitted documents can be returned by the Dean.');
        }

        $chair = $this->requireProgramChair($document->program_id);

        DB::transaction(function () use ($document, $user, $chair, $remarks): void {
            $this->applyTransition(
                document: $document,
                actor: $user,
                action: 'return_by_dean',
                toStatus: DocumentStatus::ReturnedByDean,
                handlerId: $chair->id, // Returns to Program Chair for review
                remarks: $remarks,
            );
        });

        $chair->notify(new DocumentWorkflowNotification(
            document: $document,
            message: "The Dean returned \"{$document->title}\" with remarks.",
            url: "/documents/{$document->id}/review",
            actionType: 'returned_by_dean',
        ));
    }

    /**
     * Faculty resubmits a returned document back to the Program Chair.
     */
    public function resubmit(Document $document, User $user): void
    {
        $returnedStatuses = [
            DocumentStatus::ReturnedByChair,
            DocumentStatus::ReturnedByDean,
        ];

        if (! in_array($document->status, $returnedStatuses)) {
            throw new \RuntimeException('Only returned documents can be resubmitted.');
        }

        $chair = $this->requireProgramChair($document->program_id);

        DB::transaction(function () use ($document, $user, $chair): void {
            $this->applyTransition(
                document: $document,
                actor: $user,
                action: 'resubmitted',
                toStatus: DocumentStatus::Submitted,
                handlerId: $chair->id,
            );
        });

        $chair->notify(new DocumentWorkflowNotification(
            document: $document,
            message: "{$user->name} resubmitted \"{$document->title}\" for your review.",
            url: "/documents/{$document->id}/review",
            actionType: 'resubmitted',
        ));
    }

    // ── Private helpers ────────────────────────────────────────────────────────

    /**
     * Apply a status transition: update the document and record the workflow entry.
     */
    private function applyTransition(
        Document $document,
        User $actor,
        string $action,
        DocumentStatus $toStatus,
        int|null $handlerId,
        ?string $remarks = null,
    ): void {
        $fromStatus = $document->status;

        $document->status             = $toStatus;
        $document->current_handler_id = $handlerId;
        $document->save();

        DocumentWorkflow::create([
            'document_id' => $document->id,
            'from_status' => $fromStatus,
            'to_status'   => $toStatus,
            'action'      => $action,
            'acted_by'    => $actor->id,
            'remarks'     => $remarks,
        ]);

        activity('document')
            ->causedBy($actor)
            ->performedOn($document)
            ->withProperties([
                'action'      => $action,
                'from_status' => $fromStatus->value,
                'to_status'   => $toStatus->value,
                'remarks'     => $remarks,
            ])
            ->log($action);
    }

    /**
     * Find the active Program Chair for the given department, or throw.
     */
    private function requireProgramChair(int $programId): User
    {
        $chair = User::where('role', UserRole::ProgramChair)
            ->where('program_id', $programId)
            ->where('is_active', true)
            ->first();

        if (! $chair) {
            throw new \RuntimeException('No active Program Chair found for this program.');
        }

        return $chair;
    }

    /**
     * Find the active Dean, or throw.
     */
    private function requireDean(): User
    {
        $dean = User::where('role', UserRole::Dean)
            ->where('is_active', true)
            ->first();

        if (! $dean) {
            throw new \RuntimeException('No active Dean account found.');
        }

        return $dean;
    }
}
