<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var list<string>
     */
    private const SPECIALITE_CODES = ['I', 'IMT', 'EEA'];

    public function up(): void
    {
        if (! Schema::hasColumn('ues', 'filieres_cibles')) {
            Schema::table('ues', function (Blueprint $table): void {
                $table->json('filieres_cibles')->nullable()->after('filiere_id');
            });
        }

        DB::table('filieres')
            ->where('code', 'TC')
            ->update(['intitule' => 'Tronc Commun Licence 2 (ITER)']);

        DB::table('users')
            ->where('username', 'rf.iter')
            ->update([
                'fonction_qualite' => 'Responsable de Filière ITER (Tronc commun L1/L2 et filières I, IMT, EEA — L1 à L3)',
            ]);

        $filieresByCode = DB::table('filieres')->pluck('id', 'code')->map(fn ($id): int => (int) $id)->all();
        $filieresById = array_flip($filieresByCode);

        $ues = DB::table('ues')->get(['id', 'code', 'niveau', 'filiere_id', 'filieres_cibles']);

        foreach ($ues as $ue) {
            $currentCode = $filieresById[(int) $ue->filiere_id] ?? null;

            if ($ue->niveau === 'L3' && ($ue->filieres_cibles === null || in_array($currentCode, ['TC', 'TC_L1'], true))) {
                $targetCodes = $this->resolveL3SpecialiteCodes((int) $ue->id, (string) $ue->code, $currentCode);
                $primaryCode = $targetCodes[0];
                $primaryId = $filieresByCode[$primaryCode] ?? (int) $ue->filiere_id;

                DB::table('ues')
                    ->where('id', $ue->id)
                    ->update([
                        'filiere_id' => $primaryId,
                        'filieres_cibles' => json_encode($targetCodes, JSON_THROW_ON_ERROR),
                    ]);

                continue;
            }

            if ($ue->filieres_cibles === null && $currentCode !== null) {
                DB::table('ues')
                    ->where('id', $ue->id)
                    ->update([
                        'filieres_cibles' => json_encode([$currentCode], JSON_THROW_ON_ERROR),
                    ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ues', 'filieres_cibles')) {
            Schema::table('ues', function (Blueprint $table): void {
                $table->dropColumn('filieres_cibles');
            });
        }
    }

    /**
     * @return list<string>
     */
    private function resolveL3SpecialiteCodes(int $ueId, string $ueCode, ?string $currentCode): array
    {
        $codesFromAffectations = DB::table('affectations')
            ->join('ecues', 'ecues.id', '=', 'affectations.ecue_id')
            ->join('classes', 'classes.id', '=', 'affectations.classe_id')
            ->join('filieres', 'filieres.id', '=', 'classes.filiere_id')
            ->where('ecues.ue_id', $ueId)
            ->whereIn('filieres.code', self::SPECIALITE_CODES)
            ->distinct()
            ->pluck('filieres.code')
            ->map(fn ($code): string => strtoupper((string) $code))
            ->all();

        $ordered = array_values(array_filter(
            self::SPECIALITE_CODES,
            fn (string $code): bool => in_array($code, $codesFromAffectations, true),
        ));

        if ($ordered !== []) {
            return $ordered;
        }

        if ($currentCode !== null && in_array($currentCode, self::SPECIALITE_CODES, true)) {
            return [$currentCode];
        }

        if (strtoupper($ueCode) === 'STCU58') {
            return ['IMT', 'EEA'];
        }

        return self::SPECIALITE_CODES;
    }
};
