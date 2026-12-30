<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

/**
 * Pass de campagne jetable (1 par étudiant, zéro nom, zéro matricule, zéro FK vers l'urne).
 * Stocké en HMAC-SHA256 poivré (secret hors base dérivé via HKDF).
 */
class JetonEvaluation extends Model
{
    protected $table = 'jetons_evaluation';

    public $timestamps = false;

    protected $fillable = [
        'token_hash',
        'is_hmac_peppered',
        'campagne_id',
        'classe_id',
        'lot_reference',
        'is_epuise',
        'epuise_date',
        'created_date',
    ];

    protected function casts(): array
    {
        return [
            'is_hmac_peppered' => 'boolean',
            'is_epuise' => 'boolean',
            'epuise_date' => 'date',
            'created_date' => 'date',
        ];
    }

    public function campagne(): BelongsTo
    {
        return $this->belongsTo(Campagne::class);
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function emargements(): HasMany
    {
        return $this->hasMany(EmargementJeton::class, 'jeton_id');
    }

    public static function resolveTokenPepper(): string
    {
        $configured = (string) (config('services.evaluation.token_pepper') ?? '');
        if ($configured === '' && app()->environment('production')) {
            throw new RuntimeException('UTT_TOKEN_HMAC_PEPPER est obligatoire en environnement de production.');
        }

        $fallback = (string) (config('app.key') ?? '');
        $raw = $configured !== '' ? $configured : $fallback;

        if ($raw === '') {
            throw new RuntimeException('Aucun secret serveur configuré (UTT_TOKEN_HMAC_PEPPER ou APP_KEY requis).');
        }

        if (str_starts_with($raw, 'base64:')) {
            $decoded = base64_decode(substr($raw, 7), true);
            $raw = $decoded !== false && $decoded !== '' ? $decoded : $raw;
        }

        return hash_hkdf('sha256', $raw, 32, 'utt-loko-iter-eval-token-hmac-v1');
    }

    public static function hashCode(string $rawCode): string
    {
        $normalized = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $rawCode));

        return hash_hmac('sha256', $normalized, self::resolveTokenPepper());
    }

    public static function legacyUnsaltedHash(string $rawCode): string
    {
        $normalized = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $rawCode));

        return hash('sha256', $normalized);
    }

    /**
     * Recherche un coupon par HMAC-SHA256 poivré, avec migration transparente unique
     * des coupons hérités (is_hmac_peppered = false) imprimés avant le durcissement.
     *
     * @param  list<string>  $with
     */
    public static function findByRawCode(string $rawCode, array $with = [], bool $lockForUpdate = false): ?self
    {
        $hmac = self::hashCode($rawCode);

        $jeton = self::query()
            ->when($with !== [], fn ($q) => $q->with($with))
            ->when($lockForUpdate, fn ($q) => $q->lockForUpdate())
            ->where('token_hash', $hmac)
            ->where('is_hmac_peppered', true)
            ->first();

        if ($jeton !== null) {
            return $jeton;
        }

        $legacyHash = self::legacyUnsaltedHash($rawCode);

        $legacy = self::query()
            ->when($with !== [], fn ($q) => $q->with($with))
            ->when($lockForUpdate, fn ($q) => $q->lockForUpdate())
            ->where('token_hash', $legacyHash)
            ->where('is_hmac_peppered', false)
            ->where('is_epuise', false)
            ->first();

        if ($legacy !== null) {
            $legacy->update([
                'token_hash' => $hmac,
                'is_hmac_peppered' => true,
            ]);
        }

        return $legacy;
    }
}
