<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use PDOException;
use App\Models\Assignment;
use App\Models\Asset;
use RuntimeException;
use DateTimeImmutable;

class FormController extends BaseController
{
    public function formAddAssignment(): void
    {
        $dbConnected = false;
        $users = [];
        $assets = [];

        try {
            if (Database::isConnected()) {
                $dbConnected = true;
                $assetModel = new Asset();
                $users = $assetModel->findAllUsers();
                $assets = $assetModel->findAllAssets();
            }
        } catch (PDOException $e) {
            $dbConnected = false;
        }

        $this->render('formAddAssignment/index', [
            'pageTitle' => 'AssetFlow — Assignation d\'outil',
            'dbConnected' => $dbConnected,
            'users' => $users,
            'assets' => $assets
        ]);
    }

    public function addAssignment(): void
    {

        $userId  = filter_input(INPUT_POST, 'selectUser', FILTER_VALIDATE_INT);
        $assetId = filter_input(INPUT_POST, 'selectAsset', FILTER_VALIDATE_INT);
        $debut   = (string) ($_POST['dateAjout'] ?? '');
        $fin     = (string) ($_POST['dateFinPrevue'] ?? '');

        $errors = [];
        $d1 = DateTimeImmutable::createFromFormat('!Y-m-d', $debut);
        $d2 = DateTimeImmutable::createFromFormat('!Y-m-d', $fin);

        if (!$userId) {
            $errors[] = 'Collaborateur invalide.';
        }
        if (!$assetId) {
            $errors[] = 'Équipement invalide.';
        }
        if (!$d1 || $d1->format('Y-m-d') !== $debut) {
            $errors[] = 'Date de début invalide.';
        }
        if (!$d2 || $d2->format('Y-m-d') !== $fin) {
            $errors[] = 'Date de fin invalide.';
        }
        if ($d1 && $d2 && $d2 < $d1) {
            $errors[] = 'La date de fin doit être postérieure à la date de début.';
        }

        if (!$errors) {
            try {
                $model = new Assignment();
                if (!$model->userExists($userId)) {
                    $errors[] = 'Collaborateur introuvable.';
                } else {
                    $model->create($assetId, $userId, $debut, $fin);
                    $_SESSION['flash_success'] = 'Équipement attribué avec succès.';
                    $this->redirect('index.php?route=assets');
                }
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }

        $assetModel = new Asset();
        $this->render('formAddAssignment/index', [
            'pageTitle' => "AssetFlow — Assignation d'outil",
            'dbConnected' => true,
            'users' => $assetModel->findAllUsers(),
            'assets' => $assetModel->findAllAssets(),
            'errors' => $errors,
            'old' => $_POST,
        ]);
    }
}
