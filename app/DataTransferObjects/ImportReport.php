<?php

declare(strict_types=1);

namespace App\DataTransferObjects;

final readonly class ImportReport
{
    /**
     * @param  list<string>  $warnings
     * @param  list<string>  $errors
     */
    public function __construct(
        public string $type,
        public int $created,
        public int $updated,
        public array $warnings = [],
        public array $errors = [],
    ) {}

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    public function totalProcessed(): int
    {
        return $this->created + $this->updated;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'created' => $this->created,
            'updated' => $this->updated,
            'warnings' => $this->warnings,
            'errors' => $this->errors,
        ];
    }
}
