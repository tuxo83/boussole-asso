<?php
// Tâches planifiées : lancées par le cron de l'hébergeur (php bin/cli.php cron, toutes les 10 minutes),
// ou, chez un hébergeur sans cron, par les visites du site (au plus toutes les 10 minutes, après l'envoi de la page).
declare(strict_types=1);

function taches_planifiees(): array
{
    // Un seul passage à la fois, même si le cron et une visite arrivent ensemble
    if ((int) db_value("SELECT GET_LOCK('boussole_taches', 0)") !== 1) {
        return ['déjà en cours'];
    }
    try {
        setting_set('taches_derniere', (string) time());
        return [
            pluriel(evenements_cloturer_echus(), 'événement clôturé', 'événements clôturés'),
            pluriel(cotisations_relances_auto(), 'relance de cotisation', 'relances de cotisation'),
            pluriel(rappels_envoyer(), 'rappel envoyé', 'rappels envoyés'),
            pluriel(helloasso_synchroniser(), 'mise à jour HelloAsso', 'mises à jour HelloAsso'),
            pluriel(evenements_regler_tous(), 'événement à règlement vérifié', 'événements à règlement vérifiés'),
            pluriel(evenements_rappels_echeance(), "rappel d'échéance", "rappels d'échéance"),
            pluriel(journal_purger(), 'ligne de journal effacée', 'lignes de journal effacées'),
            pluriel(messages_contact_purger(), 'message de contact effacé', 'messages de contact effacés'),
            pluriel(espaces_meteo_auto_actualiser(), 'météo automatique changée', 'météos automatiques changées'),
            pluriel(evenements_publier_passes(), 'événement passé devenu public', 'événements passés devenus publics'),
            pluriel(appareils_nettoyer(), 'appareil expiré oublié', 'appareils expirés oubliés'),
            // Last: it may replace the code of the site
            pluriel(maj_taches(), 'mise à jour de Boussole installée', 'mises à jour de Boussole installées'),
        ];
    } finally {
        db_value("SELECT RELEASE_LOCK('boussole_taches')");
    }
}

// Visites : si aucun passage depuis 10 minutes (pas de cron), on lance les tâches après avoir envoyé la page
function taches_par_les_visites(): void
{
    if (PHP_SAPI === 'cli' || !installation_done() || (config()['taches_par_les_visites'] ?? true) === false
        || (int) setting('taches_derniere', '0') > time() - 600) {
        return;
    }
    register_shutdown_function(function () {
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        ignore_user_abort(true);
        try {
            taches_planifiees();
        } catch (Throwable $erreur) {
            error_log('Boussole, tâches planifiées : ' . $erreur->getMessage());
        }
    });
}
