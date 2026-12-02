<?php

declare(strict_types=1);

require_once __DIR__ . '/../TestRunner.php';
require_once __DIR__ . '/../../app/Services/AssignmentValidator.php';

use App\Services\AssignmentValidator;


/** @return array<string, string> */
function validInput(array $override = []): array
{
    return array_merge([
        'selectUser' => '4',
        'selectAsset' => '3',
        'dateAjout' => '2026-12-02',
        'dateFinPrevue' => '2026-12-31',
    ], $override);
}

T::test('données valides : aucune erreur', function () {

    $validator = new AssignmentValidator();
    $errors = $validator->validate(validInput());
    T::assertSame([], $errors);
});

T::test('collaborateur manquant : rejeté', function () {
    $validator = new AssignmentValidator();
    $input = validInput();
    unset($input['selectUser']);

    $errors = $validator->validate($input);

    T::assertTrue(in_array('Collaborateur invalide.', $errors, true));
});

T::test('identifiant équipement non numérique : rejeté', function () {
    $validator = new AssignmentValidator();

    $errors = $validator->validate(validInput(['selectAsset' => 'abc']));

    T::assertTrue(in_array('Équipement invalide.', $errors, true));
});

T::test("tentative d'injection SQL dans un identifiant : rejetée", function () {
    $validator = new AssignmentValidator();

    $errors = $validator->validate(validInput(['selectUser' => '1 OR 1=1']));

    T::assertTrue(in_array('Collaborateur invalide.', $errors, true));
});

T::test('identifiant nul ou négatif : rejeté', function () {
    $validator = new AssignmentValidator();

    $errors = $validator->validate(validInput(['selectUser' => '0', 'selectAsset' => '-5']));

    T::assertSame(2, count($errors));
});

T::test('date de fin antérieure au début : rejetée', function () {
    $validator = new AssignmentValidator();

    $errors = $validator->validate(validInput(['dateAjout' => '2026-12-10', 'dateFinPrevue' => '2026-12-01']));

    T::assertSame(['La date de fin doit être postérieure ou égale à la date de début.'], $errors);
});

T::test('date de fin égale au début : acceptée', function () {
    $validator = new AssignmentValidator();

    $errors = $validator->validate(validInput(['dateAjout' => '2026-12-10', 'dateFinPrevue' => '2026-12-10']));

    T::assertSame([], $errors);
});

T::test('date impossible (30 février) : rejetée', function () {
    $validator = new AssignmentValidator();

    $errors = $validator->validate(validInput(['dateAjout' => '2026-02-30']));

    T::assertTrue(in_array('Date de début invalide.', $errors, true));
});

T::test('date de fin vide : rejetée', function () {
    $validator = new AssignmentValidator();

    $errors = $validator->validate(validInput(['dateFinPrevue' => '']));

    T::assertTrue(in_array('Date de fin invalide.', $errors, true));
});

T::finish();
