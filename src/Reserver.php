<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Enchaîne R1 -> R2 -> R3 -> R4, calcule le montant (R5 à R7) et enregistre.
 */
final class Reserver
{
    /** @param array<string,mixed> $saisie champs du formulaire. Retourne ['ok' => bool, 'message' => string]. */
    public static function traiter(PDO $pdo, array $saisie): array
    {
        $client = (string) ($saisie['client'] ?? '');
        $menu = (string) ($saisie['menu'] ?? '');
        $couvertsTexte = (string) ($saisie['couverts'] ?? '');
        $debut = (string) ($saisie['date_debut'] ?? '');
        $fin = (string) ($saisie['date_fin'] ?? '');
        $dateJour = (string) ($saisie['date_jour'] ?? '');

        // Ordre fixe : le premier refus s'affiche seul.
        $erreur = Validation::saisies($pdo, $client, $couvertsTexte, $menu)
            ?? Validation::dates($dateJour, $debut, $fin)
            ?? Validation::delai($dateJour, $debut);
        if ($erreur !== null) {
            return ['ok' => false, 'message' => $erreur];
        }

        $couverts = (int) trim($couvertsTexte);
        $erreur = Disponibilite::verifier($pdo, $debut, $fin, $couverts);
        if ($erreur !== null) {
            return ['ok' => false, 'message' => $erreur];
        }

        $stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
        $stmt->execute([':code' => $menu]);
        $prix = (int) $stmt->fetchColumn();

        $jours = Dates::ecart($debut, $fin) + 1;
        $ecart = Dates::ecart($dateJour, $debut);
        $montant = Tarif::montant($prix, $couverts, $jours, $ecart);

        $stmt = $pdo->prepare(
            "INSERT INTO reservations
                (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
             VALUES (:client, :menu, :couverts, :debut, :fin, :montant, 'confirmee', :date_reservation)"
        );
        $stmt->execute([
            ':client' => trim($client),
            ':menu' => $menu,
            ':couverts' => $couverts,
            ':debut' => $debut,
            ':fin' => $fin,
            ':montant' => $montant,
            ':date_reservation' => $dateJour,
        ]);

        return [
            'ok' => true,
            'message' => 'Réservation n° ' . $pdo->lastInsertId() . ' enregistrée. Montant : '
                . number_format($montant, 0, '', ' ') . ' Ar.',
        ];
    }
}
