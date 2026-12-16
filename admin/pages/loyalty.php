<?php
$loyalty = new Loyalty();
$isAdmin = Auth::isAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && Auth::isAdmin() && ($_POST['action'] ?? '') === 'save_rule') {
    Settings::set('loyalty_appointments_threshold', (string) max(1, (int) $_POST['loyalty_appointments_threshold']));
    Settings::set('loyalty_period_months', (string) max(1, (int) $_POST['loyalty_period_months']));
    Settings::set('loyalty_discount_percent', (string) max(0, (float) $_POST['loyalty_discount_percent']));
    ab_flash('success', 'Règle de fidélité enregistrée.');
    ab_redirect(ab_url('admin/index.php?page=loyalty'));
}

// Mark everything this account can see as "seen" once they open the page
$loyalty->markSeen($isAdmin, Auth::userId());

$threshold = (int) ab_setting('loyalty_appointments_threshold', '6');
$periodMonths = (int) ab_setting('loyalty_period_months', '12');
$discountPercent = ab_setting('loyalty_discount_percent', '10');

$history = $loyalty->getHistory($isAdmin ? null : Auth::userId());
?>

<h4 class="mb-3"><i class="bi bi-gift"></i> Fidélité</h4>

<?php if ($isAdmin): ?>
<div class="card mb-4">
    <div class="card-header bg-white"><h6 class="mb-0">Règle de remise fidélité</h6></div>
    <div class="card-body">
        <p class="text-muted small">
            Quand un client cumule le nombre de rendez-vous ci-dessous sur la période choisie, le prestataire
            (et l'administrateur) reçoivent un email pour appliquer la remise lors du prochain passage du client.
            <strong>Le client n'est jamais notifié automatiquement.</strong>
        </p>
        <form method="POST" class="row g-3">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="action" value="save_rule">
            <div class="col-md-4">
                <label class="form-label">Nombre de rendez-vous</label>
                <input type="number" name="loyalty_appointments_threshold" class="form-control" min="1" value="<?= $threshold ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Période (en mois)</label>
                <input type="number" name="loyalty_period_months" class="form-control" min="1" value="<?= $periodMonths ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Remise accordée (%)</label>
                <input type="number" name="loyalty_discount_percent" class="form-control" min="0" max="100" step="0.01" value="<?= ab_escape($discountPercent) ?>" required>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check"></i> Enregistrer</button>
            </div>
        </form>
        <?php if (ab_setting('feature_loyalty_enabled', '0') !== '1'): ?>
        <div class="alert alert-warning mt-3 mb-0">
            <i class="bi bi-exclamation-triangle"></i> Le module Fidélité est désactivé — activez-le dans
            <a href="<?= ab_url('admin/index.php?page=settings&tab=features') ?>">Paramètres &gt; Fonctionnalités</a> pour que la règle s'applique.
        </div>
        <?php endif; ?>
    </div>
</div>
<?php else: ?>
<div class="alert alert-info">
    <i class="bi bi-info-circle"></i> Remise actuelle : <strong><?= $threshold ?></strong> rendez-vous sur
    <strong><?= $periodMonths ?></strong> mois donnent droit à <strong><?= ab_escape($discountPercent) ?>%</strong> de remise.
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0">Historique des remises accordées</h6>
        <span class="badge bg-secondary"><?= count($history) ?></span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Date d'octroi</th>
                    <th>Client</th>
                    <?php if ($isAdmin): ?><th>Prestataire</th><?php endif; ?>
                    <th>RDV déclencheur</th>
                    <th>Rendez-vous / période</th>
                    <th>Remise</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($history as $h): ?>
            <tr>
                <td><?= ab_format_date($h['granted_at']) ?></td>
                <td>
                    <strong><?= ab_escape($h['customer_first_name'] . ' ' . $h['customer_last_name']) ?></strong>
                    <br><small class="text-muted"><?= ab_escape($h['customer_email']) ?></small>
                </td>
                <?php if ($isAdmin): ?><td><?= ab_escape($h['provider_first_name'] . ' ' . $h['provider_last_name']) ?></td><?php endif; ?>
                <td><?= ab_format_date($h['appointment_start_datetime']) ?></td>
                <td><?= $h['appointments_count'] ?> / <?= $h['period_months'] ?> mois</td>
                <td><strong><?= ab_escape(rtrim(rtrim(number_format((float)$h['discount_percent'], 2, ',', ' '), '0'), ',')) ?>%</strong></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($history)): ?>
            <tr><td colspan="<?= $isAdmin ? 6 : 5 ?>" class="text-center text-muted py-4">Aucune remise accordée pour le moment</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
