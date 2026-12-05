<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LEGACY_MIGRATION = '2026_12_05_000003_add_role_and_aktif_to_users_table';

    public function up(): void
    {
        $hasRole = Schema::hasColumn('users', 'role');
        $hasAktif = Schema::hasColumn('users', 'aktif');
        $hasRoleIndex = Schema::hasIndex('users', 'users_role_index');

        Schema::table('users', function (Blueprint $table) use ($hasRole, $hasAktif, $hasRoleIndex): void {
            if (! $hasRole) {
                $table->string('role', 20)->default('editor');
            }

            if (! $hasAktif) {
                $table->boolean('aktif')->default(false);
            }

            if (! $hasRoleIndex) {
                $table->index('role');
            }
        });
    }

    public function down(): void
    {
        if (DB::table('migrations')->where('migration', self::LEGACY_MIGRATION)->exists()) {
            return;
        }

        if (Schema::hasIndex('users', 'users_role_index')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropIndex('users_role_index'));
        }

        $columns = array_values(array_filter(
            ['role', 'aktif'],
            fn (string $column): bool => Schema::hasColumn('users', $column),
        ));

        if ($columns !== []) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn($columns));
        }
    }
};
