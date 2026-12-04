<?php
/**
 * ABAppointments - Mise à jour depuis le dépôt git (onglet "Mise à jour" de
 * Paramètres) — exécute uniquement des commandes fixes, jamais une valeur venant de la
 * requête HTTP dans la commande elle-même. Protégé en amont par Auth::requireAdmin().
 */
class GitUpdater {
    private static function rootPath(): string {
        return dirname(__DIR__);
    }

    /** @return array{code:int, output:string} */
    private static function run(string $command): array {
        if (!function_exists('proc_open')) {
            return ['code' => 1, 'output' => "proc_open() est désactivé sur ce serveur (disable_functions) — impossible d'exécuter git."];
        }
        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $process = proc_open($command, $descriptors, $pipes, self::rootPath());
        if (!is_resource($process)) {
            return ['code' => 1, 'output' => 'Impossible de lancer la commande.'];
        }
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($process);
        // Les sorties de migrate.php (et potentiellement de git) peuvent contenir des codes
        // couleur ANSI destinés à un terminal : illisibles dans un <pre> HTML, on les retire.
        $output = preg_replace('/\x1b\[[0-9;]*m/', '', trim($stdout . $stderr));
        return ['code' => $code, 'output' => $output];
    }

    /**
     * État actuel (branche, dernier commit, modifications locales non commitées) et retard sur
     * origin après un `git fetch` — pour afficher "une mise à jour est disponible" avant de
     * l'appliquer, sans rien modifier sur le disque.
     */
    public static function status(): array {
        $branch = trim(self::run('git rev-parse --abbrev-ref HEAD')['output']);
        $commit = trim(self::run("git log -1 --format='%h %s (%cr)'")['output']);
        // --untracked-files=no : un fichier non suivi (cache runtime, config locale...) ne sera
        // jamais écrasé par un `git pull --ff-only` — seules les modifications sur des fichiers
        // DÉJÀ suivis par git représentent un risque de perte et doivent bloquer la mise à jour.
        $dirty = trim(self::run('git status --porcelain --untracked-files=no')['output']) !== '';

        $behind = null;
        $fetchError = null;
        if ($branch !== '') {
            $fetch = self::run('git fetch origin ' . escapeshellarg($branch) . ' 2>&1');
            if ($fetch['code'] !== 0) {
                $fetchError = $fetch['output'];
            } else {
                $behind = (int) trim(self::run('git rev-list --count HEAD..origin/' . escapeshellarg($branch))['output']);
            }
        }

        return [
            'branch'      => $branch ?: null,
            'commit'      => $commit ?: null,
            'dirty'       => $dirty,
            'behind'      => $behind,
            'fetch_error' => $fetchError,
        ];
    }

    /**
     * Applique la mise à jour : `git pull --ff-only` (jamais de merge ni de force — échoue
     * proprement plutôt que de créer un commit de fusion ou d'écraser quoi que ce soit), puis
     * `php migrate.php` si de nouveaux fichiers de migration SQL sont arrivés avec le pull.
     * @return array{success:bool, output:string}
     */
    public static function pull(): array {
        $status = self::status();
        if ($status['dirty']) {
            return ['success' => false, 'output' => "Des modifications non commitées existent sur le serveur (git status --porcelain) — mise à jour refusée pour ne rien perdre. Résolvez-les manuellement avant de réessayer."];
        }

        $migrationsBefore = glob(self::rootPath() . '/install/migrate_*.sql') ?: [];

        $pull = self::run('git pull --ff-only 2>&1');
        $output = "\$ git pull --ff-only\n" . $pull['output'] . "\n";
        if ($pull['code'] !== 0) {
            return ['success' => false, 'output' => $output];
        }

        $migrationsAfter = glob(self::rootPath() . '/install/migrate_*.sql') ?: [];
        if (array_diff($migrationsAfter, $migrationsBefore)) {
            // PHP_BINARY, sous un serveur web (php-fpm...), pointe souvent vers le binaire du
            // SAPI web et non vers le php-cli nécessaire pour exécuter un script en ligne de
            // commande — on cherche plutôt un `php` dans le PATH du shell.
            if (self::commandExists('php')) {
                $migrate = self::run('php migrate.php 2>&1');
                $output .= "\n\$ php migrate.php\n" . $migrate['output'] . "\n";
                if ($migrate['code'] !== 0) {
                    return ['success' => false, 'output' => $output];
                }
            } else {
                $output .= "\nDe nouveaux fichiers de migration SQL sont arrivés mais la commande `php` (CLI) est introuvable sur ce serveur — exécutez `php migrate.php` manuellement.\n";
            }
        }

        return ['success' => true, 'output' => $output];
    }
}
