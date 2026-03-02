<?php

namespace App\Policies;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    /**
     * Dean sees all documents.
     * Program Chair sees documents from their department.
     * Faculty sees only their own uploaded documents.
     */
    public function view(User $user, Document $document): bool
    {
        if ($user->isDean()) {
            return true;
        }

        if ($user->isProgramChair()) {
            return $document->department_id === $user->department_id;
        }

        if ($user->isFaculty()) {
            return $document->uploaded_by === $user->id;
        }

        return false;
    }

    /**
     * Faculty and Program Chair can upload documents.
     */
    public function create(User $user): bool
    {
        return $user->isFaculty() || $user->isProgramChair();
    }

    public function update(User $user, Document $document): bool
    {
        // Not implemented in the current phase
        return false;
    }

    public function delete(User $user, Document $document): bool
    {
        // Not implemented in the current phase
        return false;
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
     * Program Chair can approve submitted documents from their department.
     */
    public function approve(User $user, Document $document): bool
    {
        return $user->isProgramChair()
            && $document->department_id === $user->department_id
            && $document->status === DocumentStatus::Submitted;
    }

    /**
     * Program Chair can return submitted documents from their department.
     */
    public function returnByChair(User $user, Document $document): bool
    {
        return $user->isProgramChair()
            && $document->department_id === $user->department_id
            && $document->status === DocumentStatus::Submitted;
    }

    /**
     * Program Chair can transmit documents they have approved.
     */
    public function transmit(User $user, Document $document): bool
    {
        return $user->isProgramChair()
            && $document->department_id === $user->department_id
            && $document->status === DocumentStatus::ApprovedByChair;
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
