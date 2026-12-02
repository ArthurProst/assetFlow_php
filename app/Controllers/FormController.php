<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use PDOException;
use App\Models\Assignment;
use App\Models\Asset;
use RuntimeException;
use App\Services\AssignmentValidator;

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

        $errors = (new AssignmentValidator())->validate($_POST);

        if (!$errors) {
            $userId  = (int) $_POST['selectUser'];
            $assetId = (int) $_POST['selectAsset'];
            $debut   = (string) $_POST['dateAjout'];
            $fin     = (string) $_POST['dateFinPrevue'];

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
