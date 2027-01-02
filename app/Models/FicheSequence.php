<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Contrôle administratif des fiches de séquence déposées (cadrage M. CAMARA, zéro login enseignant).
 */
class FicheSequence extends Model
{
    protected $table = 'fiches_sequences';

    public const DEPOT_NON_DEPOSEE = 'non_deposee';

    public const DEPOT_RETARD = 'deposee_retard';

    public const DEPOT_A_TEMPS = 'deposee_a_temps';

    public const QUALITE_INCOMPLET = 'incomplet';

    public const QUALITE_PARTIEL = 'partiel';

    public const QUALITE_COMPLET = 'complet';

    public const COUVERTURE_NON = 'non';

    public const COUVERTURE_PARTIELLE = 'partielle';

    public const COUVERTURE_COMPLETE = 'complete';

    protected $fillable = [
        'affectation_id',
        'statut_depot',
        'date_depot',
        'qualite_remplissage',
        'vh_prevu_total',
        'vh_realise_total',
        'couverture_notions',
        'scan_fiche_path',
        'observations_direction',
        'controle_par_user_id',
        'date_controle',
    ];

    protected function casts(): array
    {
        return [
            'date_depot' => 'date',
            'date_controle' => 'date',
            'vh_prevu_total' => 'integer',
            'vh_realise_total' => 'integer',
        ];
    }

    public function affectation(): BelongsTo
    {
        return $this->belongsTo(Affectation::class);
    }

    public function controlePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'controle_par_user_id');
    }

    public function tauxExecutionHoraire(): ?float
    {
        if ($this->vh_prevu_total <= 0) {
            return null;
        }

        return round(($this->vh_realise_total / $this->vh_prevu_total) * 100, 1);
    }

    public function statutLabel(): string
    {
        return match ($this->statut_depot) {
            self::DEPOT_A_TEMPS => 'Déposée à temps',
            self::DEPOT_RETARD => 'Déposée en retard',
            default => 'Non déposée',
        };
    }

    public static function formatMinutes(int $minutes): string
    {
        $minutes = max(0, $minutes);
        $heures = intdiv($minutes, 60);
        $reste = $minutes % 60;

        if ($reste === 0) {
            return $heures.'h';
        }

        return sprintf('%dh%02d', $heures, $reste);
    }

    /**
     * Recalcule automatiquement le bilan FicheSequence à partir des séances saisies.
     */
    public static function synchroniserDepuisSeances(Affectation $affectation, ?User $actor = null): self
    {
        // Verrou pessimiste sur l'affectation parente pour sérialiser le recalcul (anti-TOCTOU)
        Affectation::whereKey($affectation->id)->lockForUpdate()->firstOrFail();
        $affectation->loadMissing('ecue');

        $seances = SeanceSequence::where('affectation_id', $affectation->id)->get([
            'duree_minutes',
            'date_seance',
            'est_signee',
        ]);

        $existing = self::where('affectation_id', $affectation->id)->first();
        $vhPrevu = $existing !== null && $existing->vh_prevu_total > 0
            ? $existing->vh_prevu_total
            : $affectation->ecue->volumeHoraireTotal();

        $count = $seances->count();
        if ($count > 0) {
            $totalMinutes = (int) $seances->sum('duree_minutes');
            $vhRealise = (int) round($totalMinutes / 60);
            $allSigned = $seances->every(fn (SeanceSequence $s): bool => $s->est_signee);
            $lastDate = $seances->max('date_seance');

            $statutDepot = ($existing !== null && $existing->statut_depot === self::DEPOT_RETARD)
                ? self::DEPOT_RETARD
                : self::DEPOT_A_TEMPS;

            $couverture = ($vhPrevu > 0 && $totalMinutes >= $vhPrevu * 60)
                ? self::COUVERTURE_COMPLETE
                : self::COUVERTURE_PARTIELLE;

            return self::updateOrCreate(
                ['affectation_id' => $affectation->id],
                [
                    'statut_depot' => $statutDepot,
                    'date_depot' => $lastDate?->toDateString() ?? $existing?->date_depot?->toDateString(),
                    'qualite_remplissage' => $allSigned ? self::QUALITE_COMPLET : self::QUALITE_PARTIEL,
                    'vh_prevu_total' => $vhPrevu,
                    'vh_realise_total' => $vhRealise,
                    'couverture_notions' => $couverture,
                    'controle_par_user_id' => $actor?->id ?? $existing?->controle_par_user_id,
                    'date_controle' => now()->toDateString(),
                ],
            );
        }

        $payload = [
            'vh_prevu_total' => $vhPrevu,
            'vh_realise_total' => 0,
            'controle_par_user_id' => $actor?->id ?? $existing?->controle_par_user_id,
            'date_controle' => now()->toDateString(),
        ];

        $hasManualRecord = $existing !== null && (
            ($existing->scan_fiche_path ?? '') !== ''
            || trim((string) ($existing->observations_direction ?? '')) !== ''
        );

        if (! $hasManualRecord) {
            $payload['statut_depot'] = self::DEPOT_NON_DEPOSEE;
            $payload['date_depot'] = null;
            $payload['qualite_remplissage'] = null;
            $payload['couverture_notions'] = null;
        }

        return self::updateOrCreate(
            ['affectation_id' => $affectation->id],
            $payload,
        );
    }
}
