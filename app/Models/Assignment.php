<?php

declare(strict_types=1);

namespace App\Models;

use PDO;
use RuntimeException;
use Throwable;

class Assignment extends BaseModel
{
    public function create(int $assetId, int $userId, string $dateDebut, string $dateFinPrevue): int
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "UPDATE assets SET statut = 'attribue' WHERE id = :id AND statut = 'disponible'"
            );
            $stmt->bindValue(':id', $assetId, PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException("Ce matériel n'est pas disponible.");
            }

            $stmt = $this->db->prepare(
                "INSERT INTO assignments (asset_id, user_id, date_debut, date_fin_prevue)
                 VALUES (:asset_id, :user_id, :date_debut, :date_fin_prevue)"
            );
            $stmt->bindValue(':asset_id', $assetId, PDO::PARAM_INT);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':date_debut', $dateDebut, PDO::PARAM_STR);
            $stmt->bindValue(':date_fin_prevue', $dateFinPrevue, PDO::PARAM_STR);
            $stmt->execute();

            $id = (int) $this->db->lastInsertId();
            $this->db->commit();

            return $id;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function userExists(int $userId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM users WHERE id = :id');
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        return (bool) $stmt->fetchColumn();
    }
}
