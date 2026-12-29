<?php

use Illuminate\Database\Migrations\Migration;

// integration_transfer_lines.integration_uuid is nullable in its initial
// migration so serial-number-only Item transfers work on fresh installs.
// This compatibility migration intentionally performs no raw SQL, keeping
// SQLite-based test environments supported as well.
return new class extends Migration
{
    public function up(): void
    {
        //
    }

    public function down(): void
    {
        //
    }
};
