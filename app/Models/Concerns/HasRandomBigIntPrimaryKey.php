<?php

declare(strict_types=1);

namespace App\Models\Concerns;

trait HasRandomBigIntPrimaryKey
{
    private const MIN_RANDOM_ID = 1_000_000_000_000;

    private const MAX_RANDOM_ID = 9_007_199_254_740_991;

    public function initializeHasRandomBigIntPrimaryKey(): void
    {
        $this->incrementing = false;
        $this->keyType = 'int';
    }

    public static function bootHasRandomBigIntPrimaryKey(): void
    {
        static::creating(function (self $model): void {
            $keyName = $model->getKeyName();
            if ($model->getAttribute($keyName) === null) {
                $model->setAttribute($keyName, static::generateRandomId());
            }
        });
    }

    public static function generateRandomId(): int
    {
        do {
            $id = random_int(self::MIN_RANDOM_ID, self::MAX_RANDOM_ID);
        } while (static::query()->whereKey($id)->exists());

        return $id;
    }

    /**
     * Génère N identifiants entiers aléatoires 53 bits distincts en vérifiant les collisions en une seule requête.
     *
     * @return list<int>
     */
    public static function generateUniqueRandomIds(int $count): array
    {
        if ($count <= 0) {
            return [];
        }

        $keyName = (new static)->getKeyName();
        $ids = [];

        while (count($ids) < $count) {
            $needed = $count - count($ids);
            $candidates = [];

            for ($i = 0; $i < $needed; $i++) {
                $candidate = random_int(self::MIN_RANDOM_ID, self::MAX_RANDOM_ID);
                if (! isset($ids[$candidate]) && ! isset($candidates[$candidate])) {
                    $candidates[$candidate] = $candidate;
                }
            }

            if ($candidates === []) {
                continue;
            }

            $existing = static::query()
                ->whereIn($keyName, array_values($candidates))
                ->pluck($keyName)
                ->map(fn (mixed $v): int => (int) $v)
                ->all();

            foreach ($existing as $taken) {
                unset($candidates[$taken]);
            }

            foreach ($candidates as $free) {
                $ids[$free] = $free;
            }
        }

        return array_values($ids);
    }
}
