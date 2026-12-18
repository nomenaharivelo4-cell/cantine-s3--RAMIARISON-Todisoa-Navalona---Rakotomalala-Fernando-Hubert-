<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;

/**
 * Outils sur les dates AAAA-MM-JJ.
 * Aucune lecture de l'horloge : toutes les dates sont reçues en paramètre.
 */
final class Dates
{
    /**
     * Retourne la date si le texte est au format AAAA-MM-JJ ET existe vraiment, sinon null.
     * Le "!" remet l'heure à 00:00 ; la comparaison avec le texte d'origine refuse "2026-02-30".
     */
    public static function lire(string $texte): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $texte);

        if ($date === false || $date->format('Y-m-d') !== $texte) {
            return null;
        }

        return $date;
    }

    /** Nombre de jours de $a à $b (négatif si $b est avant $a). Les deux dates sont déjà valides. */
    public static function ecart(string $a, string $b): int
    {
        $da = new DateTimeImmutable($a);
        $db = new DateTimeImmutable($b);

        return (int) $da->diff($db)->format('%r%a');
    }

    /** Liste des jours de $debut à $fin compris, au format AAAA-MM-JJ. */
    public static function jours(string $debut, string $fin): array
    {
        $jours = [];
        $jour = new DateTimeImmutable($debut);
        $dernier = new DateTimeImmutable($fin);

        while ($jour <= $dernier) {
            $jours[] = $jour->format('Y-m-d');
            $jour = $jour->modify('+1 day');
        }

        return $jours;
    }
}
