<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * R1, R2, R3 : contrôles des saisies.
 * Chaque méthode retourne null si tout va bien, ou le message d'erreur (qui commence par le numéro de la règle).
 */
final class Validation
{
    public const COUVERTS_MAX = 50;
    public const NOM_MAX = 40;
    public const DUREE_MAX = 5;
    public const DELAI_MIN = 2;

    /** R1 : nom, couverts, menu. */
    public static function saisies(PDO $pdo, string $client, string $couverts, string $menu): ?string
    {
        $client = trim($client);
        $longueur = mb_strlen($client);
        if ($longueur < 1 || $longueur > self::NOM_MAX) {
            return 'R1 : le nom du client doit contenir de 1 à ' . self::NOM_MAX . ' caractères.';
        }

        // Entier strict : seulement des chiffres ("abc", "12,5", "-3" sont refusés).
        $couverts = trim($couverts);
        if (!preg_match('/^[0-9]{1,4}$/', $couverts)
            || (int) $couverts < 1
            || (int) $couverts > self::COUVERTS_MAX) {
            return 'R1 : le nombre de couverts par jour doit être un entier de 1 à ' . self::COUVERTS_MAX . '.';
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $stmt->execute([':code' => $menu]);
        if ((int) $stmt->fetchColumn() === 0) {
            return "R1 : le menu « $menu » n'existe pas.";
        }

        return null;
    }

    /** R2 : formats, existence, ordre et durée des dates. */
    public static function dates(string $dateJour, string $debut, string $fin): ?string
    {
        if (Dates::lire($dateJour) === null) {
            return 'R2 : la date du jour doit être au format AAAA-MM-JJ et exister.';
        }
        if (Dates::lire($debut) === null || Dates::lire($fin) === null) {
            return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister.';
        }
        if ($fin < $debut) {   // comparaison de texte : valable pour AAAA-MM-JJ
            return 'R2 : la date de fin ne peut pas être avant la date de début.';
        }

        $duree = Dates::ecart($debut, $fin) + 1;   // premier et dernier jour compris
        if ($duree > self::DUREE_MAX) {
            return 'R2 : la durée est de ' . $duree . ' jours, le maximum est ' . self::DUREE_MAX . '.';
        }

        return null;
    }

    /** R3 : le premier jour tombe au moins 2 jours après la date du jour. */
    public static function delai(string $dateJour, string $debut): ?string
    {
        if (Dates::ecart($dateJour, $debut) < self::DELAI_MIN) {
            return 'R3 : le premier jour doit être au moins ' . self::DELAI_MIN . ' jours après la date du jour.';
        }

        return null;
    }
}
