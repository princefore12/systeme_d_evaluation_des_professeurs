<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const MIN_RANDOM_ID = 1_000_000_000_000;

    private const MAX_RANDOM_ID = 9_007_199_254_740_991;

    public function up(): void
    {
        if (! Schema::hasColumn('jetons_evaluation', 'is_hmac_peppered')) {
            Schema::table('jetons_evaluation', function (Blueprint $table): void {
                $table->boolean('is_hmac_peppered')->default(true)->after('token_hash');
            });

            // Conserver la compatibilité des coupons imprimés avant migration (upgrade auto au premier usage)
            DB::table('jetons_evaluation')->update(['is_hmac_peppered' => false]);
        }

        if (! $this->indexExists('soumissions_anonymes', 'soumissions_camp_classe_volet_idx')) {
            Schema::table('soumissions_anonymes', function (Blueprint $table): void {
                $table->index(['campagne_id', 'classe_id', 'type_volet'], 'soumissions_camp_classe_volet_idx');
            });
        }

        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $fkName = $this->findForeignKeyName('reponses_details', 'soumission_id');
            if ($fkName !== null) {
                Schema::table('reponses_details', function (Blueprint $table) use ($fkName): void {
                    $table->dropForeign($fkName);
                });
            }

            DB::statement('ALTER TABLE emargements_jeton MODIFY id BIGINT UNSIGNED NOT NULL');
            DB::statement('ALTER TABLE soumissions_anonymes MODIFY id BIGINT UNSIGNED NOT NULL');
            DB::statement('ALTER TABLE reponses_details MODIFY id BIGINT UNSIGNED NOT NULL');

            Schema::table('reponses_details', function (Blueprint $table): void {
                $table->foreign('soumission_id', 'reponses_details_soumission_id_foreign')
                    ->references('id')
                    ->on('soumissions_anonymes')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        $this->randomizeExistingIds();
    }

    public function down(): void
    {
        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $fkName = $this->findForeignKeyName('reponses_details', 'soumission_id');
            if ($fkName !== null) {
                Schema::table('reponses_details', function (Blueprint $table) use ($fkName): void {
                    $table->dropForeign($fkName);
                });
            }

            DB::statement('ALTER TABLE emargements_jeton MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
            DB::statement('ALTER TABLE soumissions_anonymes MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
            DB::statement('ALTER TABLE reponses_details MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');

            Schema::table('reponses_details', function (Blueprint $table): void {
                $table->foreign('soumission_id', 'reponses_details_soumission_id_foreign')
                    ->references('id')
                    ->on('soumissions_anonymes')
                    ->cascadeOnDelete();
            });
        }

        if ($this->indexExists('soumissions_anonymes', 'soumissions_camp_classe_volet_idx')) {
            Schema::table('soumissions_anonymes', function (Blueprint $table): void {
                $table->dropIndex('soumissions_camp_classe_volet_idx');
            });
        }

        if (Schema::hasColumn('jetons_evaluation', 'is_hmac_peppered')) {
            Schema::table('jetons_evaluation', function (Blueprint $table): void {
                $table->dropColumn('is_hmac_peppered');
            });
        }
    }

    private function randomizeExistingIds(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');
            try {
                DB::transaction(function (): void {
                    $this->randomizeTable('emargements_jeton');
                    $soumMap = $this->randomizeTable('soumissions_anonymes');
                    foreach ($soumMap as $oldId => $newId) {
                        DB::table('reponses_details')->where('soumission_id', $oldId)->update(['soumission_id' => $newId]);
                    }
                    $this->randomizeTable('reponses_details');
                });
            } finally {
                DB::statement('PRAGMA foreign_keys = ON');
            }

            return;
        }

        DB::transaction(function (): void {
            $this->randomizeTable('emargements_jeton');
            $this->randomizeTable('soumissions_anonymes');
            $this->randomizeTable('reponses_details');
        });
    }

    /**
     * @return array<int, int> Table de correspondance [ancien_id => nouvel_id]
     */
    private function randomizeTable(string $table): array
    {
        $ids = DB::table($table)->pluck('id')->map(fn (mixed $v): int => (int) $v)->all();
        if ($ids === []) {
            return [];
        }

        $used = array_fill_keys($ids, true);
        $mapping = [];
        foreach ($ids as $oldId) {
            if ($oldId >= self::MIN_RANDOM_ID) {
                continue;
            }

            do {
                $newId = random_int(self::MIN_RANDOM_ID, self::MAX_RANDOM_ID);
            } while (isset($used[$newId]));

            $used[$newId] = true;
            DB::table($table)->where('id', $oldId)->update(['id' => $newId]);
            $mapping[$oldId] = $newId;
        }

        return $mapping;
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            $rows = DB::select("PRAGMA index_list('{$table}')");
            foreach ($rows as $row) {
                if (($row->name ?? '') === $indexName) {
                    return true;
                }
            }

            return false;
        }

        $rows = DB::select(
            'SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?',
            [$table, $indexName],
        );

        return $rows !== [];
    }

    private function findForeignKeyName(string $table, string $column): ?string
    {
        $rows = DB::select(
            'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL LIMIT 1',
            [$table, $column],
        );

        return isset($rows[0]->CONSTRAINT_NAME) ? (string) $rows[0]->CONSTRAINT_NAME : null;
    }
};
