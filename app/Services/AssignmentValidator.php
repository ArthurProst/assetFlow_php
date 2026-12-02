<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;

final class AssignmentValidator
{
    /**
     * @param array<string, mixed> $input Typiquement $_POST
     * @return list<string> Liste des messages d'erreur
     */
    public function validate(array $input): array
    {
        $errors = [];

        if (self::toPositiveInt($input['selectUser'] ?? null) === null) {
            $errors[] = 'Collaborateur invalide.';
        }
        if (self::toPositiveInt($input['selectAsset'] ?? null) === null) {
            $errors[] = 'Équipement invalide.';
        }

        $debut = self::toDate($input['dateAjout'] ?? null);
        $fin = self::toDate($input['dateFinPrevue'] ?? null);

        if ($debut === null) {
            $errors[] = 'Date de début invalide.';
        }
        if ($fin === null) {
            $errors[] = 'Date de fin invalide.';
        }
        if ($debut !== null && $fin !== null && $fin < $debut) {
            $errors[] = 'La date de fin doit être postérieure ou égale à la date de début.';
        }

        return $errors;
    }

    public static function toPositiveInt(mixed $value): ?int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $int === false ? null : $int;
    }

    private static function toDate(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return ($date !== false && $date->format('Y-m-d') === $value) ? $date : null;
    }
}
