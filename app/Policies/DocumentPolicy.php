<?php

namespace App\Policies;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    /**
     * Dean sees all documents.
     * Program Chair sees documents from their program.
     * Faculty sees only their own uploaded documents.
     */
    public function view(User $user, Document $document): bool
    {
        // Internal/repository documents are visible to Dean only
        if ($document->is_internal) {
            return $user->isDean();
        }

        if ($user->isDean()) {
            return true;
        }

        if ($user->isProgramChair()) {
            return $document->program_id === $user->program_id;
        }

        if ($user->isFaculty()) {
            return $document->uploaded_by === $user->id;
        }

        return false;
    }

    /**
     * Faculty, Program Chair, and Dean can upload documents.
     * Dean can upload internal (non-workflow) documents only.
     */
    public function create(User $user): bool
    {
        return $user->isFaculty() || $user->isProgramChair() || $user->isDean();
    }

    /**
     * Only the Dean can upload internal/repository documents.
     */
    public function createInternal(User $user): bool
    {
        return $user->isDean();
    }

    /**
     * Faculty can edit their own draft documents.
     */
    public function update(User $user, Document $document): bool
    {
        return $user->isFaculty()
            && $document->uploaded_by === $user->id
            && in_array($document->status, [
                DocumentStatus::Draft,
                DocumentStatus::ReturnedByChair,
            ]);
    }

    /**
     * Faculty can delete their own draft documents.
     */
    public function delete(User $user, Document $document): bool
    {
        return $user->isFaculty()
            && $document->uploaded_by === $user->id
            && $document->status === DocumentStatus::Draft;
    }

    // ── Workflow action policies ───────────────────────────────────────────────

    /**
     * Faculty can submit their own draft documents.
     */
    public function submit(User $user, Document $document): bool
    {
        return $user->isFaculty()
            && $document->uploaded_by === $user->id
            && $document->status === DocumentStatus::Draft;
    }

    /**
     * Program Chair can approve submitted documents from their program.
     */
    public function approve(User $user, Document $document): bool
    {
        return $user->isProgramChair()
            && $document->program_id === $user->program_id
            && $document->status === DocumentStatus::Submitted;
    }

    /**
     * Program Chair can return submitted or dean-returned documents from their program.
     */
    public function returnByChair(User $user, Document $document): bool
    {
        return $user->isProgramChair()
            && $document->program_id === $user->program_id
            && in_array($document->status, [
                DocumentStatus::Submitted,
                DocumentStatus::ReturnedByDean,
            ]);
    }

    /**
     * Program Chair can transmit approved or dean-returned documents.
     */
    public function transmit(User $user, Document $document): bool
    {
        return $user->isProgramChair()
            && $document->program_id === $user->program_id
            && in_array($document->status, [
                DocumentStatus::ApprovedByChair,
                DocumentStatus::ReturnedByDean,
            ]);
    }

    /**
     * Dean can accept transmitted documents.
     */
    public function accept(User $user, Document $document): bool
    {
        return $user->isDean()
            && $document->status === DocumentStatus::Transmitted;
    }

    /**
     * Dean can return transmitted documents.
     */
    public function returnByDean(User $user, Document $document): bool
    {
        return $user->isDean()
            && $document->status === DocumentStatus::Transmitted;
    }

    /**
     * Faculty can resubmit their own returned documents.
     */
    public function resubmit(User $user, Document $document): bool
    {
        return $user->isFaculty()
            && $document->uploaded_by === $user->id
            && in_array($document->status, [
                DocumentStatus::ReturnedByChair,
                DocumentStatus::ReturnedByDean,
            ]);
    }
}
