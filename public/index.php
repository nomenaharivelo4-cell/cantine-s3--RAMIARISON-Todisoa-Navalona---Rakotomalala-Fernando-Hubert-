<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Annulation;
use App\Database;
use App\Reserver;

Flight::set('flight.views.path', __DIR__ . '/../views');

/**
 * Réaffiche la page unique (liste à jour, message, saisie à remettre dans le formulaire).
 */
function afficher(?string $message, string $type, array $saisie = [], string $dateJour = '2026-03-02'): void
{
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,    // texte affiché en haut de page
        'type' => $type,          // 'succes' ou 'erreur'
        'saisie' => $saisie,      // valeurs à remettre dans le formulaire
        'dateJour' => $dateJour,
    ]);
}

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    afficher(null, 'succes');
});

// Niveau 1 + 2 : R1 à R4 (contrôles), R5 à R7 (prix), enregistrement.
Flight::route('POST /reserver', function () {
    $saisie = Flight::request()->data->getData();
    $dateJour = (string) ($saisie['date_jour'] ?? '2026-03-02');

    $resultat = Reserver::traiter(Database::connexion(), $saisie);

    // Après un succès on vide le formulaire ; après un refus on remet la saisie.
    afficher(
        $resultat['message'],
        $resultat['ok'] ? 'succes' : 'erreur',
        $resultat['ok'] ? [] : $saisie,
        $dateJour
    );
});

// Niveau 2 : R8, annulation avec remboursement.
Flight::route('POST /annuler/@id', function (string $id) {
    $dateJour = (string) (Flight::request()->data->date_jour ?? '2026-03-02');

    $resultat = Annulation::annuler(Database::connexion(), $id, $dateJour);

    afficher($resultat['message'], $resultat['ok'] ? 'succes' : 'erreur', [], $dateJour);
});

Flight::start();
