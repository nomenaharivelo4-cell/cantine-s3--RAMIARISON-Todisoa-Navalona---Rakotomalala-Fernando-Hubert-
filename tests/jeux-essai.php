<?php

declare(strict_types=1);

// Rejoue les jeux d'essai de l'énoncé (N1-01 à N2-19). Chaque cas part d'une base neuve en mémoire.
// Usage : php tests/jeux-essai.php

require __DIR__ . '/../vendor/autoload.php';

use App\Annulation;
use App\Database;
use App\Reserver;

const J = '2026-03-02';

/** Cas de réservation : [numéro, client, menu, couverts, début, fin, attendu ('OK' ou 'R1'...), montant attendu|null] */
$reservations = [
    ['N1-01', '', 'classique', '20', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-02', '   ', 'classique', '20', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-03', str_repeat('a', 41), 'classique', '20', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-04', 'Rakoto', 'classique', '0', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-05', 'Rakoto', 'classique', '51', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-06', 'Rakoto', 'classique', 'abc', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-07', 'Rakoto', 'classique', '12,5', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-08', 'Rakoto', 'poulet', '20', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-09', 'Rakoto', 'classique', '50', '2026-04-20', '2026-04-20', 'OK'],
    ['N1-10', 'Rakoto', 'classique', '20', '2026-04-12', '2026-04-11', 'R2'],
    ['N1-11', 'Rakoto', 'classique', '20', '2026-02-30', '2026-02-30', 'R2'],
    ['N1-12', 'Rakoto', 'classique', '20', '10/04/2026', '10/04/2026', 'R2'],
    ['N1-13', 'Rakoto', 'classique', '20', '2026-04-10', '2026-04-15', 'R2'],
    ['N1-14', 'Rakoto', 'classique', '20', '2026-04-27', '2026-05-01', 'OK'],
    ['N1-15', 'Rakoto', 'classique', '20', '2026-03-02', '2026-03-02', 'R3'],
    ['N1-16', 'Rakoto', 'classique', '20', '2026-03-03', '2026-03-03', 'R3'],
    ['N1-17', 'Rakoto', 'classique', '20', '2026-03-04', '2026-03-04', 'OK'],
    ['N1-18', 'Rakoto', 'classique', '10', '2026-03-11', '2026-03-11', 'OK'],
    ['N1-19', 'Rakoto', 'classique', '11', '2026-03-11', '2026-03-11', 'R4'],
    ['N1-20', 'Rakoto', 'classique', '10', '2026-03-12', '2026-03-14', 'OK'],
    ['N1-21', 'Rakoto', 'classique', '11', '2026-03-12', '2026-03-14', 'R4'],
    ['N1-22', 'Rakoto', 'classique', '40', '2026-03-10', '2026-03-10', 'OK'],
    ['N1-23', 'Rakoto', 'classique', '11', '2026-03-08', '2026-03-12', 'R4'],
    ['N1-24', 'Rakoto', 'classique', '50', '2026-03-20', '2026-03-22', 'OK'],
    ['N2-01', 'Rakoto', 'classique', '20', '2026-04-10', '2026-04-10', 'OK', 60000],
    ['N2-02', 'Rakoto', 'zebu', '10', '2026-04-13', '2026-04-14', 'OK', 90000],
    ['N2-03', 'Rakoto', 'classique', '10', '2026-03-07', '2026-03-07', 'OK', 30000],
    ['N2-04', 'Rakoto', 'classique', '10', '2026-03-06', '2026-03-06', 'OK', 33000],
    ['N2-05', 'Rakoto', 'zebu', '1', '2026-03-05', '2026-03-05', 'OK', 5000],
    ['N2-06', 'Rakoto', 'classique', '33', '2026-05-05', '2026-05-07', 'OK', 297000],
    ['N2-07', 'Rakoto', 'classique', '25', '2026-05-12', '2026-05-15', 'OK', 270000],
    ['N2-08', 'Rakoto', 'zebu', '21', '2026-05-18', '2026-05-22', 'OK', 425300],
    ['N2-09', 'Rakoto', 'zebu', '21', '2026-03-04', '2026-03-08', 'OK', 467800],
];

/** Cas d'annulation : [numéro, id, date du jour, attendu ('OK' ou 'R8'), remboursement attendu|null] */
$annulations = [
    ['N2-10', '1', '2026-03-02', 'OK', 648000],
    ['N2-11', '6', '2026-03-02', 'OK', 120000],
    ['N2-12', '7', '2026-03-02', 'OK', 30000],
    ['N2-13', '8', '2026-03-02', 'OK', 27000],
    ['N2-14', '2', '2026-03-06', 'OK', 202500],
    ['N2-15', '3', '2026-03-02', 'OK', 0],
    ['N2-16', '9', '2026-03-02', 'OK', 0],
    ['N2-17', '5', '2026-03-02', 'R8'],
    ['N2-18', '4', '2026-03-02', 'R8'],
    ['N2-19', '99', '2026-03-02', 'R8'],
];

$echecs = 0;
$total = 0;

function verdict(string $num, bool $bon, string $detail): void
{
    global $echecs, $total;
    $total++;
    if (!$bon) {
        $echecs++;
    }
    echo ($bon ? 'OK    ' : 'ECHEC ') . $num . ($bon ? '' : '  → ' . $detail) . "\n";
}

foreach ($reservations as $c) {
    [$num, $client, $menu, $couverts, $debut, $fin, $attendu] = $c;
    $pdo = Database::creer(':memory:');
    $r = Reserver::traiter($pdo, [
        'client' => $client, 'menu' => $menu, 'couverts' => $couverts,
        'date_debut' => $debut, 'date_fin' => $fin, 'date_jour' => J,
    ]);
    $nbAvant = 10;
    $nbApres = (int) $pdo->query('SELECT COUNT(*) FROM reservations')->fetchColumn();

    if ($attendu === 'OK') {
        $bon = $r['ok'] && $nbApres === $nbAvant + 1;
        if ($bon && isset($c[7])) {
            $montant = (int) $pdo->query('SELECT montant FROM reservations ORDER BY id DESC LIMIT 1')->fetchColumn();
            $bon = $montant === $c[7];
            verdict($num, $bon, "montant $montant au lieu de {$c[7]}");
            continue;
        }
        verdict($num, $bon, $r['message']);
    } else {
        $bon = !$r['ok'] && str_starts_with($r['message'], $attendu . ' :') && $nbApres === $nbAvant;
        verdict($num, $bon, $r['message']);
    }
}

foreach ($annulations as $c) {
    [$num, $id, $jour, $attendu] = $c;
    $pdo = Database::creer(':memory:');
    $avant = $pdo->query('SELECT * FROM reservations ORDER BY id')->fetchAll();
    $r = Annulation::annuler($pdo, $id, $jour);

    if ($attendu === 'OK') {
        $ligne = $pdo->query('SELECT * FROM reservations WHERE id = ' . (int) $id)->fetch();
        $bon = $r['ok'] && $ligne['statut'] === 'annulee' && (int) $ligne['remboursement'] === $c[4]
            && $ligne['date_annulation'] === $jour;
        verdict($num, $bon, $r['message'] . ' / remboursement=' . ($ligne['remboursement'] ?? '?'));
    } else {
        $apres = $pdo->query('SELECT * FROM reservations ORDER BY id')->fetchAll();
        $bon = !$r['ok'] && str_starts_with($r['message'], 'R8 :') && $apres === $avant;
        verdict($num, $bon, $r['message']);
    }
}

echo "\n" . ($total - $echecs) . " / $total cas validés\n";
exit($echecs === 0 ? 0 : 1);
