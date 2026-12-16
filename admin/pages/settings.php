<?php
Auth::requireAdmin();
$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'generate_ics_token') {
    Settings::set('ics_feed_token', bin2hex(random_bytes(16)));
    ab_flash('success', 'Lien du calendrier régénéré. Les anciens liens ne fonctionneront plus.');
    ab_redirect(ab_url('admin/index.php?page=settings&tab=calendar_feed'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'revoke_ics_token') {
    Settings::set('ics_feed_token', '');
    ab_flash('success', 'Lien du calendrier désactivé.');
    ab_redirect(ab_url('admin/index.php?page=settings&tab=calendar_feed'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    // Only save fields that belong to the tab that was submitted, so that
    // editing one tab never wipes checkbox fields that live on another tab.
    $submittedTab = $_POST['_tab'] ?? 'general';

    $tabFields = [
        'general' => [
            'text' => [
                'business_name', 'business_email', 'business_phone', 'business_address',
                'timezone', 'date_format', 'time_format',
                'currency', 'currency_symbol',
                'booking_announcement', 'admin_announcement',
                'modal_message', 'modal_max_views',
            ],
            'checkbox' => ['modal_enabled'],
        ],
        'booking' => [
            'text' => [
                'slot_interval', 'booking_advance_min', 'booking_advance_max',
                'cancellation_limit', 'block_new_customers_message',
            ],
            'checkbox' => ['require_phone', 'allow_customer_cancel', 'auto_confirm', 'block_new_customers_enabled'],
        ],
        'deposit' => [
            'text' => ['deposit_instructions'],
            'checkbox' => [],
        ],
        'smtp' => [
            'text' => [
                'smtp_host', 'smtp_port', 'smtp_encryption',
                'smtp_username', 'smtp_password',
                'smtp_from_email', 'smtp_from_name',
            ],
            'checkbox' => [],
        ],
        'google' => [
            'text' => ['google_client_id', 'google_client_secret', 'google_redirect_uri'],
            'checkbox' => [],
        ],
        'appearance' => [
            'text' => ['primary_color', 'secondary_color'],
            'checkbox' => ['embed_enabled'],
        ],
        'age_check' => [
            'text' => ['age_min_booking', 'age_min_solo'],
            'checkbox' => ['age_check_enabled'],
        ],
        'cgv_cgs' => [
            'text' => ['cgv_label', 'cgv_url', 'cgs_label', 'cgs_url'],
            'checkbox' => ['cgv_enabled', 'cgs_enabled'],
        ],
        'reviews' => [
            'text' => ['google_review_url', 'google_review_threshold'],
            'checkbox' => ['google_review_prompt_enabled'],
        ],
        'features' => [
            'text' => [],
            'checkbox' => ['feature_waitlist_enabled', 'feature_reviews_enabled', 'feature_tickets_enabled', 'feature_deposits_enabled', 'feature_google_calendar_enabled', 'feature_loyalty_enabled'],
        ],
        'urssaf' => [
            'text' => ['urssaf_declaration_day', 'urssaf_recipient_email'],
            'checkbox' => ['urssaf_enabled'],
        ],
        'roles' => [
            'text' => [],
            'checkbox' => array_map(fn($m) => $m['setting'], AB_ROLE_RESTRICTABLE_MODULES),
        ],
    ];

    if (!isset($tabFields[$submittedTab])) {
        $submittedTab = 'general';
    }

    foreach ($tabFields[$submittedTab]['text'] as $key) {
        if (isset($_POST[$key])) {
            Settings::set($key, $_POST[$key]);
        }
    }
    foreach ($tabFields[$submittedTab]['checkbox'] as $key) {
        Settings::set($key, isset($_POST[$key]) ? '1' : '0');
    }

    ab_flash('success', 'Paramètres enregistrés.');
    ab_redirect(ab_url('admin/index.php?page=settings&tab=' . urlencode($submittedTab)));
}

Settings::loadAll();
$tab = $_GET['tab'] ?? 'general';
?>

<h4 class="mb-3"><i class="bi bi-gear"></i> Paramètres</h4>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link <?= $tab === 'general' ? 'active' : '' ?>" href="?page=settings&tab=general">Général</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'booking' ? 'active' : '' ?>" href="?page=settings&tab=booking">Réservation</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'deposit' ? 'active' : '' ?>" href="?page=settings&tab=deposit">Acomptes</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'smtp' ? 'active' : '' ?>" href="?page=settings&tab=smtp">Email SMTP</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'google' ? 'active' : '' ?>" href="?page=settings&tab=google">Google Calendar</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'calendar_feed' ? 'active' : '' ?>" href="?page=settings&tab=calendar_feed">Lien calendrier</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'appearance' ? 'active' : '' ?>" href="?page=settings&tab=appearance">Apparence</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'age_check' ? 'active' : '' ?>" href="?page=settings&tab=age_check">Âge minimum</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'cgv_cgs' ? 'active' : '' ?>" href="?page=settings&tab=cgv_cgs">CGV / CGS</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'reviews' ? 'active' : '' ?>" href="?page=settings&tab=reviews">Avis clients</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'features' ? 'active' : '' ?>" href="?page=settings&tab=features">Fonctionnalités</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'urssaf' ? 'active' : '' ?>" href="?page=settings&tab=urssaf">URSSAF</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'roles' ? 'active' : '' ?>" href="?page=settings&tab=roles">Rôles</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'update' ? 'active' : '' ?>" href="?page=settings&tab=update">Mise à jour</a></li>
</ul>

<div class="card">
    <div class="card-body">
        <?php if (!in_array($tab, ['calendar_feed', 'update'], true)): ?>
        <form method="POST">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="_tab" value="<?= ab_escape($tab) ?>">
        <?php endif; ?>

            <?php if ($tab === 'general'): ?>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Nom de l'entreprise</label><input type="text" name="business_name" class="form-control" value="<?= ab_escape(ab_setting('business_name')) ?>"></div>
                <div class="col-md-6"><label class="form-label">Email professionnel</label><input type="email" name="business_email" class="form-control" value="<?= ab_escape(ab_setting('business_email')) ?>"></div>
                <div class="col-md-6"><label class="form-label">Téléphone</label><input type="tel" name="business_phone" class="form-control" value="<?= ab_escape(ab_setting('business_phone')) ?>"></div>
                <div class="col-md-6"><label class="form-label">Fuseau horaire</label>
                    <select name="timezone" class="form-select">
                        <?php foreach (['Europe/Paris', 'Europe/Brussels', 'Europe/Zurich', 'America/Guadeloupe', 'America/Martinique', 'Indian/Reunion', 'Pacific/Tahiti'] as $tz): ?>
                        <option value="<?= $tz ?>" <?= ab_setting('timezone') === $tz ? 'selected' : '' ?>><?= $tz ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12"><label class="form-label">Adresse</label><textarea name="business_address" class="form-control" rows="2"><?= ab_escape(ab_setting('business_address')) ?></textarea></div>
                <div class="col-12"><hr></div>
                <div class="col-12">
                    <label class="form-label"><i class="bi bi-megaphone"></i> Annonce pour les clients (page de réservation)</label>
                    <textarea name="booking_announcement" class="form-control" rows="2" placeholder="Ce message sera affiché en haut de la page de réservation"><?= ab_escape(ab_setting('booking_announcement')) ?></textarea>
                    <small class="text-muted">Laissez vide pour ne rien afficher. Idéal pour informer d'une fermeture, promotion, etc.</small>
                </div>
                <div class="col-12">
                    <label class="form-label"><i class="bi bi-info-circle"></i> Annonce interne (panneau d'administration)</label>
                    <textarea name="admin_announcement" class="form-control" rows="2" placeholder="Ce message sera visible par les prestataires et administrateurs sur le tableau de bord"><?= ab_escape(ab_setting('admin_announcement')) ?></textarea>
                    <small class="text-muted">Visible sur le tableau de bord par tous les prestataires et administrateurs.</small>
                </div>
                <div class="col-12"><hr></div>
                <div class="col-12">
                    <label class="form-label"><i class="bi bi-exclamation-triangle"></i> Message important (fenêtre modale)</label>
                    <textarea name="modal_message" class="form-control" rows="3" placeholder="Ce message s'affichera dans une fenêtre modale à l'ouverture de la page de réservation"><?= ab_escape(ab_setting('modal_message')) ?></textarea>
                    <small class="text-muted">Laissez vide pour désactiver. Le HTML simple est autorisé (gras, liens, etc.)</small>
                </div>
                <div class="col-md-6">
                    <div class="form-check form-switch mt-2">
                        <input type="checkbox" name="modal_enabled" class="form-check-input" <?= ab_setting('modal_enabled', '0') === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label">Activer la fenêtre modale</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Nombre de visites avant masquage</label>
                    <input type="number" name="modal_max_views" class="form-control" min="1" max="100" value="<?= ab_escape(ab_setting('modal_max_views', '3')) ?>">
                    <small class="text-muted">La modale ne s'affichera plus après ce nombre de visites du même client</small>
                </div>
                <div class="col-12"><hr></div>
                <div class="col-md-3"><label class="form-label">Format date</label><input type="text" name="date_format" class="form-control" value="<?= ab_escape(ab_setting('date_format', 'd/m/Y')) ?>"></div>
                <div class="col-md-3"><label class="form-label">Format heure</label><input type="text" name="time_format" class="form-control" value="<?= ab_escape(ab_setting('time_format', 'H:i')) ?>"></div>
                <div class="col-md-3"><label class="form-label">Devise</label><input type="text" name="currency" class="form-control" value="<?= ab_escape(ab_setting('currency', 'EUR')) ?>"></div>
                <div class="col-md-3"><label class="form-label">Symbole</label><input type="text" name="currency_symbol" class="form-control" value="<?= ab_escape(ab_setting('currency_symbol', '€')) ?>"></div>
            </div>

            <?php elseif ($tab === 'booking'): ?>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Intervalle créneaux (minutes)</label><input type="number" name="slot_interval" class="form-control" value="<?= ab_escape(ab_setting('slot_interval', '15')) ?>" min="5" step="5"></div>
                <div class="col-md-6"><label class="form-label">Délai min. avant RDV (minutes)</label><input type="number" name="booking_advance_min" class="form-control" value="<?= ab_escape(ab_setting('booking_advance_min', '60')) ?>"><small class="text-muted">Ex: 60 = 1h minimum avant le RDV</small></div>
                <div class="col-md-6"><label class="form-label">Délai max. réservation (minutes)</label><input type="number" name="booking_advance_max" class="form-control" value="<?= ab_escape(ab_setting('booking_advance_max', '43200')) ?>"><small class="text-muted">Ex: 43200 = 30 jours</small></div>
                <div class="col-md-6"><label class="form-label">Délai annulation (minutes)</label><input type="number" name="cancellation_limit" class="form-control" value="<?= ab_escape(ab_setting('cancellation_limit', '1440')) ?>"><small class="text-muted">Ex: 1440 = 24h avant le RDV</small></div>
                <div class="col-12">
                    <div class="form-check form-switch mb-2"><input type="checkbox" name="require_phone" class="form-check-input" <?= ab_setting('require_phone', '1') === '1' ? 'checked' : '' ?>><label class="form-check-label">Téléphone obligatoire</label></div>
                    <div class="form-check form-switch mb-2"><input type="checkbox" name="allow_customer_cancel" class="form-check-input" <?= ab_setting('allow_customer_cancel', '1') === '1' ? 'checked' : '' ?>><label class="form-check-label">Permettre au client d'annuler</label></div>
                    <div class="form-check form-switch"><input type="checkbox" name="auto_confirm" class="form-check-input" <?= ab_setting('auto_confirm', '0') === '1' ? 'checked' : '' ?>><label class="form-check-label">Confirmation automatique (sans acompte)</label></div>
                </div>
                <div class="col-12"><hr></div>
                <div class="col-12">
                    <div class="form-check form-switch mb-2">
                        <input type="checkbox" name="block_new_customers_enabled" class="form-check-input" id="blockNewCustomersEnabled" <?= ab_setting('block_new_customers_enabled', '0') === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="blockNewCustomersEnabled"><strong><i class="bi bi-person-x"></i> Bloquer les nouveaux clients</strong></label>
                    </div>
                    <small class="text-muted">
                        Si activé, un client qui n'a encore jamais pris de rendez-vous ne pourra pas réserver en ligne : le message
                        ci-dessous s'affichera à la place lors de la tentative de réservation. Un client qui a déjà eu au moins un
                        rendez-vous (même annulé) n'est pas concerné. Un prestataire/admin peut toujours créer un rendez-vous pour un
                        nouveau client depuis l'administration.
                    </small>
                </div>
                <div class="col-12">
                    <label class="form-label">Message affiché au nouveau client</label>
                    <textarea name="block_new_customers_message" class="form-control" rows="3" placeholder="Les nouvelles prises de rendez-vous en ligne sont actuellement fermées. Merci de nous contacter directement pour votre première visite."><?= ab_escape(ab_setting('block_new_customers_message')) ?></textarea>
                </div>
            </div>

            <?php elseif ($tab === 'deposit'): ?>
            <div class="row g-3">
                <div class="col-12">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> Les acomptes se configurent prestation par prestation dans <a href="<?= ab_url('admin/index.php?page=services') ?>">Prestations</a>.
                        Ici vous pouvez configurer les instructions de paiement globales.
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label">Instructions de paiement pour les acomptes</label>
                    <textarea name="deposit_instructions" class="form-control" rows="6"><?= ab_escape(ab_setting('deposit_instructions')) ?></textarea>
                    <small class="text-muted">Ces instructions seront envoyées par email au client lorsqu'un acompte est requis.</small>
                </div>
            </div>

            <?php elseif ($tab === 'smtp'): ?>
            <div class="row g-3">
                <div class="col-12"><div class="alert alert-info"><i class="bi bi-info-circle"></i> Configurez votre serveur SMTP pour l'envoi d'emails (confirmations, rappels, etc.)</div></div>
                <div class="col-md-8"><label class="form-label">Serveur SMTP</label><input type="text" name="smtp_host" class="form-control" value="<?= ab_escape(ab_setting('smtp_host')) ?>" placeholder="smtp.gmail.com"></div>
                <div class="col-md-4"><label class="form-label">Port</label><input type="number" name="smtp_port" class="form-control" value="<?= ab_escape(ab_setting('smtp_port', '587')) ?>"></div>
                <div class="col-md-4"><label class="form-label">Chiffrement</label>
                    <select name="smtp_encryption" class="form-select">
                        <option value="tls" <?= ab_setting('smtp_encryption') === 'tls' ? 'selected' : '' ?>>TLS</option>
                        <option value="ssl" <?= ab_setting('smtp_encryption') === 'ssl' ? 'selected' : '' ?>>SSL</option>
                        <option value="none" <?= ab_setting('smtp_encryption') === 'none' ? 'selected' : '' ?>>Aucun</option>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label">Utilisateur SMTP</label><input type="text" name="smtp_username" class="form-control" value="<?= ab_escape(ab_setting('smtp_username')) ?>"></div>
                <div class="col-md-4"><label class="form-label">Mot de passe SMTP</label><input type="password" name="smtp_password" class="form-control" value="<?= ab_escape(ab_setting('smtp_password')) ?>"></div>
                <div class="col-md-6"><label class="form-label">Email expéditeur</label><input type="email" name="smtp_from_email" class="form-control" value="<?= ab_escape(ab_setting('smtp_from_email')) ?>"></div>
                <div class="col-md-6"><label class="form-label">Nom expéditeur</label><input type="text" name="smtp_from_name" class="form-control" value="<?= ab_escape(ab_setting('smtp_from_name')) ?>"></div>
                <div class="col-12">
                    <button type="button" class="btn btn-outline-info" onclick="testSmtp()"><i class="bi bi-envelope-check"></i> Envoyer un email de test</button>
                </div>
            </div>
            <script>
            function testSmtp() {
                fetch('<?= ab_url('api/index.php?route=test-smtp') ?>', {method:'POST', headers:{'Content-Type':'application/json'}})
                .then(r => r.json())
                .then(d => alert(d.success ? 'Email de test envoyé !' : 'Erreur: ' + d.error))
                .catch(() => alert('Erreur de connexion'));
            }
            </script>

            <?php elseif ($tab === 'google'): ?>
            <div class="row g-3">
                <div class="col-12"><div class="alert alert-info"><i class="bi bi-info-circle"></i> Configurez la synchronisation Google Calendar. Créez un projet sur <a href="https://console.developers.google.com" target="_blank">Google Cloud Console</a> et activez l'API Google Calendar.</div></div>
                <div class="col-md-6"><label class="form-label">Client ID</label><input type="text" name="google_client_id" class="form-control" value="<?= ab_escape(ab_setting('google_client_id')) ?>"></div>
                <div class="col-md-6"><label class="form-label">Client Secret</label><input type="text" name="google_client_secret" class="form-control" value="<?= ab_escape(ab_setting('google_client_secret')) ?>"></div>
                <div class="col-12"><label class="form-label">URI de redirection</label><input type="text" name="google_redirect_uri" class="form-control" value="<?= ab_escape(ab_setting('google_redirect_uri', ab_url('admin/index.php?page=google-callback'))) ?>"><small class="text-muted">Ajoutez cette URL dans les URI de redirection autorisés de votre projet Google.</small></div>
                <?php
                $gcal = new GoogleCalendar();
                if ($gcal->isConfigured()):
                    $syncStatus = $db->fetchOne("SELECT * FROM ab_google_sync WHERE provider_id = ?", [Auth::userId()]);
                ?>
                <div class="col-12">
                    <hr>
                    <?php if ($syncStatus && $syncStatus['sync_enabled']): ?>
                    <div class="alert alert-success"><i class="bi bi-check-circle"></i> Google Calendar connecté. Dernière sync: <?= $syncStatus['last_sync'] ? ab_format_date($syncStatus['last_sync']) : 'jamais' ?></div>
                    <?php else: ?>
                    <a href="<?= $gcal->getAuthUrl(Auth::userId()) ?>" class="btn btn-outline-primary"><i class="bi bi-google"></i> Connecter Google Calendar</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <?php elseif ($tab === 'calendar_feed'):
                $icsToken = ab_setting('ics_feed_token');
                $providers = $db->fetchAll("SELECT id, first_name, last_name FROM ab_users WHERE is_active = 1 ORDER BY first_name");
            ?>
            <div class="row g-3">
                <div class="col-12">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> Ce lien expose vos rendez-vous (hors annulés) au format iCal.
                        Collez-le dans FamilyBoard ("Ajouter un calendrier CalDAV"), DAVdroid, Google Calendar, ou tout
                        autre client qui accepte un abonnement iCal/webcal. Il ne nécessite aucun serveur CalDAV externe.
                    </div>
                </div>
                <?php if ($icsToken): ?>
                <div class="col-12">
                    <label class="form-label">Lien du calendrier (tous les prestataires)</label>
                    <div class="input-group">
                        <input type="text" class="form-control" readonly value="<?= ab_escape(ab_url('calendar.ics') . '?token=' . $icsToken) ?>" id="icsFeedUrl">
                        <button type="button" class="btn btn-outline-secondary" onclick="navigator.clipboard.writeText(document.getElementById('icsFeedUrl').value);this.innerHTML='<i class=\'bi bi-check\'></i> Copié'"><i class="bi bi-clipboard"></i></button>
                    </div>
                </div>
                <?php if ($providers): ?>
                <div class="col-12">
                    <label class="form-label">Liens par prestataire</label>
                    <ul class="list-group">
                        <?php foreach ($providers as $p): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                            <span><?= ab_escape($p['first_name'] . ' ' . $p['last_name']) ?></span>
                            <div class="input-group" style="max-width:480px;">
                                <input type="text" class="form-control form-control-sm" readonly
                                       value="<?= ab_escape(ab_url('calendar.ics') . '?token=' . $icsToken . '&provider_id=' . $p['id']) ?>"
                                       id="icsFeedUrl<?= $p['id'] ?>">
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="navigator.clipboard.writeText(document.getElementById('icsFeedUrl<?= $p['id'] ?>').value);this.innerHTML='<i class=\'bi bi-check\'></i>'"><i class="bi bi-clipboard"></i></button>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                <div class="col-12">
                    <form method="POST" onsubmit="return confirm('Régénérer le lien ? Les abonnements existants (FamilyBoard, DAVdroid...) cesseront de se mettre à jour jusqu\'à ce que vous les remettiez à jour avec le nouveau lien.')">
                        <?= Auth::csrfField() ?>
                        <input type="hidden" name="action" value="generate_ics_token">
                        <button type="submit" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-repeat"></i> Régénérer le lien</button>
                    </form>
                </div>
                <div class="col-12">
                    <form method="POST" onsubmit="return confirm('Désactiver le lien du calendrier ? Il ne sera plus accessible jusqu\'à ce que vous en régénériez un nouveau.')">
                        <?= Auth::csrfField() ?>
                        <input type="hidden" name="action" value="revoke_ics_token">
                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle"></i> Désactiver le lien</button>
                    </form>
                </div>
                <?php else: ?>
                <div class="col-12">
                    <form method="POST">
                        <?= Auth::csrfField() ?>
                        <input type="hidden" name="action" value="generate_ics_token">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-link-45deg"></i> Générer le lien du calendrier</button>
                    </form>
                </div>
                <?php endif; ?>
            </div>

            <?php elseif ($tab === 'appearance'): ?>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Couleur principale</label><input type="color" name="primary_color" class="form-control form-control-color w-100" value="<?= ab_escape(ab_setting('primary_color', '#e91e63')) ?>"></div>
                <div class="col-md-4"><label class="form-label">Couleur secondaire</label><input type="color" name="secondary_color" class="form-control form-control-color w-100" value="<?= ab_escape(ab_setting('secondary_color', '#9c27b0')) ?>"></div>
                <div class="col-md-4">
                    <label class="form-label">Widget intégrable</label>
                    <div class="form-check form-switch mt-2"><input type="checkbox" name="embed_enabled" class="form-check-input" <?= ab_setting('embed_enabled', '1') === '1' ? 'checked' : '' ?>><label class="form-check-label">Activer</label></div>
                </div>
                <div class="col-12">
                    <label class="form-label">Code d'intégration (WordPress / HTML)</label>
                    <div class="input-group">
                        <input type="text" class="form-control" readonly value='<iframe src="<?= ab_url('public/embed.php') ?>" width="100%" height="700" frameborder="0"></iframe>' id="embedCode">
                        <button class="btn btn-outline-secondary" onclick="navigator.clipboard.writeText(document.getElementById('embedCode').value);this.innerHTML='<i class=\'bi bi-check\'></i> Copié'"><i class="bi bi-clipboard"></i></button>
                    </div>
                </div>
            </div>
            <?php elseif ($tab === 'age_check'): ?>
<div class="row g-3">
    <div class="col-12">
        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i>
            Configurez les restrictions d'âge pour la prise de rendez-vous en ligne.
            Les âges sont calculés automatiquement à partir de la date de naissance renseignée par le client.
        </div>
    </div>
    <div class="col-12">
        <div class="form-check form-switch">
            <input type="checkbox" name="age_check_enabled" class="form-check-input" id="ageCheckEnabled" <?= ab_setting('age_check_enabled', '0') === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="ageCheckEnabled"><strong>Activer la vérification d'âge</strong></label>
        </div>
        <small class="text-muted">Si désactivé, aucune restriction d'âge n'est appliquée lors de la réservation.</small>
    </div>
    <div class="col-md-6">
        <label class="form-label"><i class="bi bi-x-circle text-danger"></i> Âge minimum pour réserver (accompagné)</label>
        <input type="number" name="age_min_booking" class="form-control" min="0" max="100" value="<?= ab_escape(ab_setting('age_min_booking', '10')) ?>">
        <small class="text-muted">En dessous de cet âge, la réservation en ligne est impossible. Mettre 0 pour désactiver cette limite.</small>
    </div>
    <div class="col-md-6">
        <label class="form-label"><i class="bi bi-person-check text-success"></i> Âge pour réserver seul(e)</label>
        <input type="number" name="age_min_solo" class="form-control" min="0" max="100" value="<?= ab_escape(ab_setting('age_min_solo', '18')) ?>">
        <small class="text-muted">À partir de cet âge, le client peut réserver sans accompagnateur.</small>
    </div>
    <div class="col-12">
        <div class="alert alert-secondary mt-2">
            <strong>Exemple :</strong> Âge minimum 10 ans, réservation seul à 18 ans.<br>
            → Un client de 8 ans : réservation impossible.<br>
            → Un client de 14 ans : réservation possible avec un accompagnateur adulte (prénom, nom, téléphone, email requis).<br>
            → Un client de 20 ans : réservation normale.
        </div>
    </div>
</div>
            <?php elseif ($tab === 'cgv_cgs'): ?>
<div class="row g-3">
    <div class="col-12">
        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i>
            Configurez les conditions générales à accepter lors de la réservation en ligne. Chaque case à cocher est indépendante et peut être activée séparément.
        </div>
    </div>
    <div class="col-12"><hr class="mt-0"><h6 class="text-muted text-uppercase small">Conditions générales de vente (CGV)</h6></div>
    <div class="col-12">
        <div class="form-check form-switch">
            <input type="checkbox" name="cgv_enabled" class="form-check-input" id="cgvEnabled" <?= ab_setting('cgv_enabled', '0') === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="cgvEnabled"><strong>Activer la case CGV</strong></label>
        </div>
        <small class="text-muted">Le client devra cocher cette case avant de valider son rendez-vous.</small>
    </div>
    <div class="col-md-6">
        <label class="form-label">Texte du lien</label>
        <input type="text" name="cgv_label" class="form-control" value="<?= ab_escape(ab_setting('cgv_label', 'les conditions générales de vente')) ?>" placeholder="les conditions générales de vente">
    </div>
    <div class="col-md-6">
        <label class="form-label">URL des CGV</label>
        <input type="url" name="cgv_url" class="form-control" value="<?= ab_escape(ab_setting('cgv_url')) ?>" placeholder="https://exemple.fr/cgv">
        <small class="text-muted">Laissez vide pour afficher le texte sans lien cliquable.</small>
    </div>
    <div class="col-12"><hr class="mb-0"><h6 class="text-muted text-uppercase small mt-3">Conditions générales de services (CGS)</h6></div>
    <div class="col-12">
        <div class="form-check form-switch">
            <input type="checkbox" name="cgs_enabled" class="form-check-input" id="cgsEnabled" <?= ab_setting('cgs_enabled', '0') === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="cgsEnabled"><strong>Activer la case CGS</strong></label>
        </div>
        <small class="text-muted">Le client devra cocher cette case avant de valider son rendez-vous.</small>
    </div>
    <div class="col-md-6">
        <label class="form-label">Texte du lien</label>
        <input type="text" name="cgs_label" class="form-control" value="<?= ab_escape(ab_setting('cgs_label', 'les conditions générales de services')) ?>" placeholder="les conditions générales de services">
    </div>
    <div class="col-md-6">
        <label class="form-label">URL des CGS</label>
        <input type="url" name="cgs_url" class="form-control" value="<?= ab_escape(ab_setting('cgs_url')) ?>" placeholder="https://exemple.fr/cgs">
        <small class="text-muted">Laissez vide pour afficher le texte sans lien cliquable.</small>
    </div>
</div>
            <?php elseif ($tab === 'reviews'): ?>
<div class="row g-3">
    <div class="col-12">
        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i>
            Après un avis interne positif, proposez au client de le partager aussi sur votre fiche Google Business (Google ne permet pas de publier automatiquement des avis clients via une API).
        </div>
    </div>
    <div class="col-12">
        <div class="form-check form-switch">
            <input type="checkbox" name="google_review_prompt_enabled" class="form-check-input" id="googleReviewPromptEnabled" <?= ab_setting('google_review_prompt_enabled', '0') === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="googleReviewPromptEnabled"><strong>Proposer de noter aussi sur Google</strong></label>
        </div>
    </div>
    <div class="col-md-8">
        <label class="form-label">Lien "Laisser un avis Google"</label>
        <input type="url" name="google_review_url" class="form-control" value="<?= ab_escape(ab_setting('google_review_url')) ?>" placeholder="https://g.page/r/xxxxxxxx/review">
        <small class="text-muted">Trouvez ce lien dans votre fiche Google Business Profile ("Obtenir plus d'avis").</small>
    </div>
    <div class="col-md-4">
        <label class="form-label">Note minimale requise</label>
        <input type="number" name="google_review_threshold" class="form-control" min="1" max="5" value="<?= ab_escape(ab_setting('google_review_threshold', '4')) ?>">
        <small class="text-muted">Le lien Google n'est proposé qu'à partir de cette note (sur 5).</small>
    </div>
    <div class="col-12"><hr><h6 class="text-muted text-uppercase small">Widget d'avis intégrable</h6></div>
    <div class="col-12">
        <label class="form-label">Code à intégrer sur votre site (iframe)</label>
        <textarea class="form-control" rows="3" readonly onclick="this.select()"><iframe src="<?= ab_escape(ab_url('public/reviews-widget.php')) ?>" style="width:100%;max-width:900px;border:0;height:420px;" loading="lazy"></iframe></textarea>
        <small class="text-muted">Copiez ce code dans une page HTML pour afficher vos avis (note moyenne + derniers avis approuvés) sur votre site.</small>
    </div>
</div>
            <?php elseif ($tab === 'features'): ?>
<div class="row g-3">
    <div class="col-12">
        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i>
            Activez ou désactivez des modules entiers de l'application. Un module désactivé disparaît du menu et de la réservation en ligne pour vos clients.
        </div>
    </div>
    <div class="col-12">
        <div class="form-check form-switch mb-3">
            <input type="checkbox" name="feature_waitlist_enabled" class="form-check-input" id="featWaitlist" <?= ab_setting('feature_waitlist_enabled', '1') === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="featWaitlist"><strong><i class="bi bi-bell"></i> Liste d'attente</strong></label>
            <div class="text-muted small">Permet aux clients de s'inscrire pour être prévenus si un créneau se libère.</div>
        </div>
        <div class="form-check form-switch mb-3">
            <input type="checkbox" name="feature_reviews_enabled" class="form-check-input" id="featReviews" <?= ab_setting('feature_reviews_enabled', '1') === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="featReviews"><strong><i class="bi bi-star"></i> Avis clients</strong></label>
            <div class="text-muted small">Demande d'avis après rendez-vous, page d'avis publics et widget intégrable.</div>
        </div>
        <div class="form-check form-switch mb-3">
            <input type="checkbox" name="feature_tickets_enabled" class="form-check-input" id="featTickets" <?= ab_setting('feature_tickets_enabled', '1') === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="featTickets"><strong><i class="bi bi-life-preserver"></i> Support (tickets)</strong></label>
            <div class="text-muted small">Bulle d'aide sur la page de réservation et gestion des tickets côté admin.</div>
        </div>
        <div class="form-check form-switch mb-3">
            <input type="checkbox" name="feature_deposits_enabled" class="form-check-input" id="featDeposits" <?= ab_setting('feature_deposits_enabled', '1') === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="featDeposits"><strong><i class="bi bi-cash-coin"></i> Acomptes</strong></label>
            <div class="text-muted small">Page de gestion des acomptes côté admin.</div>
        </div>
        <div class="form-check form-switch">
            <input type="checkbox" name="feature_google_calendar_enabled" class="form-check-input" id="featGoogle" <?= ab_setting('feature_google_calendar_enabled', '1') === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="featGoogle"><strong><i class="bi bi-google"></i> Synchronisation Google Calendar</strong></label>
            <div class="text-muted small">Synchronisation automatique des rendez-vous avec Google Calendar.</div>
        </div>
        <div class="form-check form-switch mt-3">
            <input type="checkbox" name="feature_loyalty_enabled" class="form-check-input" id="featLoyalty" <?= ab_setting('feature_loyalty_enabled', '0') === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="featLoyalty"><strong><i class="bi bi-gift"></i> Fidélité</strong></label>
            <div class="text-muted small">Détecte automatiquement les clients fidèles et prévient le prestataire (le client n'est jamais notifié). Se configure dans "Fidélité" dans le menu.</div>
        </div>
    </div>
</div>
            <?php elseif ($tab === 'urssaf'): ?>
<div class="row g-3">
    <div class="col-12">
        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i>
            Pour les auto-entrepreneurs : chaque mois, à la date choisie ci-dessous, un PDF récapitulant le détail des
            rendez-vous confirmés/terminés du mois précédent et le chiffre d'affaires correspondant est généré et envoyé
            par email, avec un rappel pour effectuer la déclaration sur autoentrepreneur.urssaf.fr.
            Le chiffre d'affaires est calculé de la même façon que sur le tableau de bord (rendez-vous "confirmé" ou "terminé").
        </div>
    </div>
    <div class="col-12">
        <div class="form-check form-switch">
            <input type="checkbox" name="urssaf_enabled" class="form-check-input" id="urssafEnabled" <?= ab_setting('urssaf_enabled', '0') === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="urssafEnabled"><strong>Activer l'envoi automatique de la déclaration mensuelle</strong></label>
        </div>
    </div>
    <div class="col-md-6">
        <label class="form-label">Jour du mois d'envoi</label>
        <input type="number" name="urssaf_declaration_day" class="form-control" min="1" max="28" value="<?= ab_escape(ab_setting('urssaf_declaration_day', '5')) ?>">
        <small class="text-muted">Le PDF est envoyé pour le mois précédent, ce jour-là (ou le jour suivant en cas d'échec, jusqu'à envoi réussi).</small>
    </div>
    <div class="col-md-6">
        <label class="form-label">Email destinataire</label>
        <input type="email" name="urssaf_recipient_email" class="form-control" value="<?= ab_escape(ab_setting('urssaf_recipient_email')) ?>" placeholder="<?= ab_escape(ab_setting('business_email', 'admin@exemple.fr')) ?>">
        <small class="text-muted">Laissez vide pour utiliser l'email professionnel (Général &gt; Email professionnel).</small>
    </div>
    <div class="col-12">
        <a href="<?= ab_url('admin/index.php?page=urssaf') ?>" class="btn btn-outline-primary"><i class="bi bi-file-earmark-pdf"></i> Voir l'historique et générer un rapport manuellement</a>
    </div>
</div>
            <?php elseif ($tab === 'roles'): ?>
<div class="row g-3">
    <div class="col-12">
        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i>
            Les administrateurs ont toujours accès à tous les modules. Décochez un module ci-dessous pour le masquer
            et en bloquer l'accès aux comptes <strong>prestataires</strong> (ils ne verront que leurs rendez-vous).
            Certains modules sensibles (Paramètres, Emails, Prestataires, Déclaration URSSAF) restent toujours réservés aux administrateurs.
        </div>
    </div>
    <div class="col-12">
        <?php foreach (AB_ROLE_RESTRICTABLE_MODULES as $moduleKey => $module): ?>
        <div class="form-check form-switch mb-2">
            <input type="checkbox" name="<?= ab_escape($module['setting']) ?>" class="form-check-input" id="role_<?= ab_escape($moduleKey) ?>" <?= ab_setting($module['setting'], '1') === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="role_<?= ab_escape($moduleKey) ?>"><?= ab_escape($module['label']) ?></label>
        </div>
        <?php endforeach; ?>
    </div>
</div>
            <?php elseif ($tab === 'update'): ?>
            <div class="row g-3">
                <div class="col-12">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> Applique les derniers commits poussés sur le dépôt
                        (<code>git pull --ff-only</code>) et exécute <code>php migrate.php</code> si de nouveaux fichiers
                        de migration SQL sont arrivés avec la mise à jour. Refusé automatiquement si des modifications
                        non commitées existent sur le serveur, pour ne rien écraser. N'inclut pas de rechargement
                        d'OPcache — à faire manuellement si le serveur en a besoin.
                    </div>
                </div>
                <div class="col-12 d-flex gap-2 flex-wrap">
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="checkPlatformUpdate()">
                        <i class="bi bi-arrow-repeat"></i> Vérifier les mises à jour
                    </button>
                    <button type="button" class="btn btn-primary btn-sm" id="platform-update-btn" onclick="applyPlatformUpdate()" style="display:none">
                        <i class="bi bi-cloud-download"></i> Mettre à jour
                    </button>
                </div>
                <div class="col-12"><div id="platform-update-result"></div></div>
            </div>
            <script>
            function escapeHtmlPU(s) {
                const d = document.createElement('div');
                d.textContent = s;
                return d.innerHTML;
            }
            async function checkPlatformUpdate() {
                const box = document.getElementById('platform-update-result');
                const btn = document.getElementById('platform-update-btn');
                btn.style.display = 'none';
                box.innerHTML = '<p class="text-muted">⏳ Vérification en cours…</p>';
                try {
                    const res = await fetch('<?= ab_url('api/index.php?route=platform-update-status') ?>', { method: 'POST' });
                    const data = await res.json();
                    if (data.fetch_error) {
                        box.innerHTML = '<p class="text-danger">❌ Impossible de contacter le dépôt distant : ' + escapeHtmlPU(data.fetch_error) + '</p>';
                        return;
                    }
                    let html = '<p class="text-muted small">Branche <code>' + escapeHtmlPU(data.branch || '?') + '</code> — ' + escapeHtmlPU(data.commit || '?') + '</p>';
                    if (data.dirty) {
                        html += '<p class="text-danger">⚠️ Des modifications non commitées existent sur le serveur — la mise à jour sera refusée tant qu\'elles ne sont pas résolues.</p>';
                    } else if (data.behind > 0) {
                        html += '<p class="text-warning">🔄 ' + data.behind + ' commit(s) en attente.</p>';
                        btn.style.display = '';
                    } else {
                        html += '<p class="text-success">✅ À jour.</p>';
                    }
                    box.innerHTML = html;
                } catch (e) {
                    box.innerHTML = '<p class="text-danger">Erreur réseau.</p>';
                }
            }
            async function applyPlatformUpdate() {
                if (!confirm('Mettre à jour le serveur maintenant (git pull) ? Relancez une vérification après coup.')) return;
                const box = document.getElementById('platform-update-result');
                const btn = document.getElementById('platform-update-btn');
                btn.disabled = true;
                box.innerHTML = '<p class="text-muted">⏳ Mise à jour en cours…</p>';
                try {
                    const res = await fetch('<?= ab_url('api/index.php?route=platform-update') ?>', { method: 'POST' });
                    const data = await res.json();
                    box.innerHTML = (data.success
                        ? '<p class="text-success">✅ Mise à jour appliquée.</p>'
                        : '<p class="text-danger">❌ Échec de la mise à jour.</p>')
                        + '<pre style="white-space:pre-wrap;background:#1e1e1e;color:#ddd;padding:.75rem;border-radius:6px;font-size:.78rem;max-height:300px;overflow:auto">' + escapeHtmlPU(data.output || '') + '</pre>';
                } catch (e) {
                    box.innerHTML = '<p class="text-danger">Erreur réseau.</p>';
                } finally {
                    btn.disabled = false;
                }
            }
            </script>
            <?php endif; ?>

            <?php if (!in_array($tab, ['calendar_feed', 'update'], true)): ?>
            <hr>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check"></i> Enregistrer</button>
        </form>
            <?php endif; ?>
    </div>
</div>
