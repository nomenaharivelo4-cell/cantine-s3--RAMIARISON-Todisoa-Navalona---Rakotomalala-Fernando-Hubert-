<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * R4 : la cuisine sert au plus 120 couverts par jour.
 */
final class Disponibilite
{
    public const CAPACITE = 120;

    /** Couverts déjà réservés un jour donné (réservations CONFIRMÉES seulement). */
    public static function dejaReserves(PDO $pdo, string $jour): int
    {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0) FROM reservations
             WHERE statut = 'confirmee' AND date_debut <= :jour AND date_fin >= :jour2"
        );
        $stmt->execute([':jour' => $jour, ':jour2' => $jour]);

        return (int) $stmt->fetchColumn();
    }

    /** Retourne null si chaque jour a assez de places, sinon un message d'erreur. */
    public static function verifier(PDO $pdo, string $debut, string $fin, int $couverts): ?string
    {
        foreach (Dates::jours($debut, $fin) as $jour) {
            $deja = self::dejaReserves($pdo, $jour);
            if ($deja + $couverts > self::CAPACITE) {
                return "R4 : le $jour, $deja couverts sont déjà réservés ; "
                    . "avec $couverts de plus on dépasse " . self::CAPACITE . '.';
            }
        }

        return null;
    }
}
