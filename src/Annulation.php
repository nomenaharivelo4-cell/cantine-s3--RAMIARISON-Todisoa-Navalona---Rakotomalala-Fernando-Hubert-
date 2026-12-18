<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * R8 : annulation avec remboursement selon le temps restant avant le premier repas.
 */
final class Annulation
{
    /** Pourcentage remboursé selon l'écart (≥ 0). */
    public static function pourcentage(int $ecart): int
    {
        if ($ecart >= 7) {
            return 100;
        }
        if ($ecart >= 3) {
            return 50;
        }

        return 0;
    }

    /**
     * Annule la réservation. Retourne ['ok' => bool, 'message' => string].
     * Un refus ne modifie rien.
     */
    public static function annuler(PDO $pdo, string $id, string $dateJour): array
    {
        if (Dates::lire($dateJour) === null) {
            return ['ok' => false, 'message' => 'R8 : la date du jour doit être au format AAAA-MM-JJ et exister.'];
        }

        $reservation = null;
        if (preg_match('/^[0-9]{1,9}$/', $id)) {
            $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
            $stmt->execute([':id' => (int) $id]);
            $reservation = $stmt->fetch();
        }
        if (!$reservation) {
            return ['ok' => false, 'message' => "R8 : la réservation n° $id n'existe pas."];
        }
        if ($reservation['statut'] === 'annulee') {
            return ['ok' => false, 'message' => "R8 : la réservation n° $id est déjà annulée."];
        }

        $ecart = Dates::ecart($dateJour, $reservation['date_debut']);
        if ($ecart < 0) {
            return ['ok' => false, 'message' => "R8 : la réservation n° $id a déjà commencé, on ne peut plus l'annuler."];
        }

        $pourcent = self::pourcentage($ecart);
        $remboursement = intdiv((int) $reservation['montant'] * $pourcent, 100);

        // Le statut change, la ligne reste ; le montant d'origine n'est pas touché.
        $stmt = $pdo->prepare(
            "UPDATE reservations
             SET statut = 'annulee', date_annulation = :date, remboursement = :remb
             WHERE id = :id AND statut = 'confirmee'"
        );
        $stmt->execute([':date' => $dateJour, ':remb' => $remboursement, ':id' => (int) $id]);

        return [
            'ok' => true,
            'message' => "Réservation n° $id annulée : remboursement de "
                . number_format($remboursement, 0, '', ' ') . " Ar ($pourcent %).",
        ];
    }
}
