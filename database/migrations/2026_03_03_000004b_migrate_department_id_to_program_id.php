<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Originally intended to migrate department_id → program_id on users and documents.
 * Both tables were already created with program_id from their respective create migrations,
 * so this migration is a no-op kept only to preserve migration history ordering.
 */
return new class extends Migration
{
    public function up(): void
    {
        // users.program_id — already added by 2026_03_03_000004_update_users_table
        // documents.program_id — created directly in 2026_03_03_000005_create_documents_table
        // Nothing to do here.
    }

    public function down(): void
    {
        // Nothing to undo.
    }
};
