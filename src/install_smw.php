<?php
/**
 * Script d'installation de MediaWiki avec extensions
 * Accessible via nginx/php-fpm
 * 
 * BIBLIOTHÈQUES PHP REQUISES:
 * - php-curl (pour télécharger les fichiers)
 * - php-zip (pour extraire les archives .zip)
 * - php-mbstring (pour MediaWiki)
 * - php-xml (pour MediaWiki)
 * 
 * OUTILS SYSTÈME REQUIS:
 * - tar (pour extraire .tar.gz)
 * - unzip (pour extraire .zip)
 * - curl (commande système)
 * - composer (optionnel, pour les dépendances)
 * 
 * Installation sur Debian/Ubuntu:
 * apt-get install php-curl php-zip php-mbstring php-xml unzip curl composer
 */

set_time_limit(600); // 10 minutes max
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Configuration
define('MEDIAWIKI_VERSION', '1.44.2');
define('PAGEFORMS_VERSION', '6.0.1');
define('BASE_DIR', '/var/www/html');
define('TMP_DIR', '/tmp/mediawiki_install');

header('Content-Type: text/plain; charset=utf-8');

/**
 * Affiche un message avec horodatage
 */
function logMessage($message) {
    echo "[" . date('Y-m-d H:i:s') . "] " . $message . "\n";
    flush();
    ob_flush();
}

/**
 * Exécute une commande shell et retourne le résultat
 */
function executeCommand($command, &$output = null, &$returnCode = null) {
    logMessage("Exécution: $command");
    exec($command . " 2>&1", $output, $returnCode);
    
    if ($returnCode !== 0) {
        logMessage("ERREUR: La commande a échoué avec le code $returnCode");
        logMessage("Sortie: " . implode("\n", $output));
        return false;
    }
    
    return true;
}

/**
 * Vérifie les dépendances système
 */
function checkDependencies() {
    logMessage("Vérification des dépendances...");
    
    $missing = [];
    
    // Vérification des extensions PHP
    $phpExtensions = ['curl', 'zip', 'mbstring', 'xml'];
    foreach ($phpExtensions as $ext) {
        if (!extension_loaded($ext)) {
            $missing[] = "Extension PHP: php-$ext";
        }
    }
    
    // Vérification des commandes système
    $commands = ['tar', 'unzip', 'curl'];
    foreach ($commands as $cmd) {
        $output = [];
        exec("which $cmd 2>&1", $output, $returnCode);
        if ($returnCode !== 0) {
            $missing[] = "Commande système: $cmd";
        }
    }
    
    if (!empty($missing)) {
        logMessage("ERREUR: Dépendances manquantes:");
        foreach ($missing as $dep) {
            logMessage("  - $dep");
        }
        logMessage("");
        logMessage("Pour installer sur Debian/Ubuntu:");
        logMessage("  apt-get install php-curl php-zip php-mbstring php-xml unzip curl");
        die("\nInstallation interrompue.\n");
    }
    
    logMessage("✓ Toutes les dépendances sont présentes");
}

/**
 * Vérifie les permissions d'écriture
 */
function checkPermissions() {
    logMessage("Vérification des permissions...");
    
    if (!is_writable(BASE_DIR)) {
        die("ERREUR: Le répertoire " . BASE_DIR . " n'est pas accessible en écriture.\n");
    }
    
    if (!is_writable('/tmp')) {
        die("ERREUR: Le répertoire /tmp n'est pas accessible en écriture.\n");
    }
    
    logMessage("✓ Permissions OK");
}

/**
 * Crée le répertoire temporaire
 */
function createTmpDir() {
    logMessage("Création du répertoire temporaire...");
    
    if (!file_exists(TMP_DIR)) {
        mkdir(TMP_DIR, 0755, true);
    }
    
    logMessage("✓ Répertoire temporaire créé");
}

/**
 * Télécharge MediaWiki
 */
function downloadMediaWiki() {
    logMessage("Téléchargement de MediaWiki " . MEDIAWIKI_VERSION . "...");
    
    $url = "https://releases.wikimedia.org/mediawiki/1.44/mediawiki-" . MEDIAWIKI_VERSION . ".tar.gz";
    $destination = TMP_DIR . "/mediawiki.tar.gz";
    
    $command = "curl -L -o " . escapeshellarg($destination) . " " . escapeshellarg($url);
    
    if (!executeCommand($command)) {
        die("ERREUR: Échec du téléchargement de MediaWiki\n");
    }
    
    logMessage("✓ MediaWiki téléchargé");
    return $destination;
}

/**
 * Extrait MediaWiki
 */
function extractMediaWiki($tarFile) {
    logMessage("Extraction de MediaWiki dans " . BASE_DIR . "...");
    
    // Extraction dans un répertoire temporaire d'abord
    $tmpExtract = TMP_DIR . "/mediawiki_extract";
    mkdir($tmpExtract, 0755, true);
    
    $command = "tar -xzf " . escapeshellarg($tarFile) . " -C " . escapeshellarg($tmpExtract);
    
    if (!executeCommand($command)) {
        die("ERREUR: Échec de l'extraction de MediaWiki\n");
    }
    
    // Copie du contenu depuis le sous-répertoire mediawiki-1.44.2
    $extractedDir = $tmpExtract . "/mediawiki-" . MEDIAWIKI_VERSION;
    
    if (!is_dir($extractedDir)) {
        die("ERREUR: Le répertoire $extractedDir n'existe pas après extraction\n");
    }
    
    $command = "cp -r " . escapeshellarg($extractedDir) . "/* " . escapeshellarg(BASE_DIR) . "/";
    
    if (!executeCommand($command)) {
        die("ERREUR: Échec de la copie de MediaWiki vers " . BASE_DIR . "\n");
    }
    
    logMessage("✓ MediaWiki extrait");
}

/**
 * Télécharge PageForms
 */
function downloadPageForms() {
    logMessage("Téléchargement de PageForms " . PAGEFORMS_VERSION . "...");
    
    $url = "https://github.com/wikimedia/mediawiki-extensions-PageForms/archive/" . PAGEFORMS_VERSION . ".zip";
    $destination = TMP_DIR . "/pageforms.zip";
    
    $command = "curl -L -o " . escapeshellarg($destination) . " " . escapeshellarg($url);
    
    if (!executeCommand($command)) {
        die("ERREUR: Échec du téléchargement de PageForms\n");
    }
    
    logMessage("✓ PageForms téléchargé");
    return $destination;
}

function installPageForms($zipFile) {
    logMessage("Installation de PageForms...");
    
    $extensionDir = BASE_DIR . "/extensions/PageForms";
    
    // Création du répertoire
    if (!file_exists($extensionDir)) {
        mkdir($extensionDir, 0755, true);
        logMessage("✓ Répertoire PageForms créé");
    }
    
    // Extraction du zip
    $tmpExtract = TMP_DIR . "/pageforms_extract";
    mkdir($tmpExtract, 0755, true);
    
    $command = "unzip -q " . escapeshellarg($zipFile) . " -d " . escapeshellarg($tmpExtract);
    
    if (!executeCommand($command)) {
        die("ERREUR: Échec de l'extraction de PageForms\n");
    }
    
    // Copie du contenu (le zip contient un sous-répertoire)
    $extractedDir = $tmpExtract . "/mediawiki-extensions-PageForms-" . PAGEFORMS_VERSION;
    $command = "cp -r " . escapeshellarg($extractedDir) . "/* " . escapeshellarg($extensionDir) . "/";
    
    if (!executeCommand($command)) {
        die("ERREUR: Échec de la copie de PageForms\n");
    }
    
    logMessage("✓ PageForms installé");
}

/**
 * Installe les dépendances Composer
 */
function installComposerDependencies() {
    logMessage("Installation des dépendances Composer...");
    
    // Vérification de Composer
    $output = [];
    exec("which composer 2>&1", $output, $returnCode);
    
    if ($returnCode !== 0) {
        logMessage("AVERTISSEMENT: Composer n'est pas installé. Étape ignorée.");
        return;
    }
    
    $composerCmd = "cd " . escapeshellarg(BASE_DIR) . " && COMPOSER=composer.local.json composer require --no-update professional-wiki/sparql:~1.0";
    
    if (!executeCommand($composerCmd)) {
        logMessage("AVERTISSEMENT: Échec de l'installation des dépendances Composer");
    } else {
        logMessage("✓ Dépendances Composer installées");
    }
}

/**
 * Nettoyage des fichiers temporaires
 */
function cleanup() {
    logMessage("Nettoyage des fichiers temporaires...");
    
    $command = "rm -rf " . escapeshellarg(TMP_DIR);
    executeCommand($command);
    
    logMessage("✓ Nettoyage terminé");
}

function runDatabaseInstallation() {
    logMessage("Création de la base et de l'utilisateur admin...");
    $updateScript = 'php maintenance/install.php --dbname=smw_database --dbserver="postgres" --dbuser=smw_user --dbpass=smw_password --dbtype=postgres --lang=en --pass=mdpAdmin "Wiki Local" "AdminUser"';

    // Exécution du script de mise à jour
    $command = "php " . escapeshellarg($updateScript) . " --quick";
    
    logMessage("Cela peut prendre quelques minutes...");
    
    if (!executeCommand($command)) {
        logMessage("ERREUR: Échec de l'exécution du script d'installation de la base");
        return false;
    }
    
    logMessage("✓ Base de données installée avec succès");
    return true;
}

function runMaintenanceUpdate() {
    logMessage("Lancement du script de mise à jour de la base de données...");
    
    $localSettingsPath = BASE_DIR . "/LocalSettings.php";
    
    if (!file_exists($localSettingsPath)) {
        logMessage("AVERTISSEMENT: LocalSettings.php n'existe pas. Le script update.php ne peut pas être exécuté.");
        logMessage("Vous devrez exécuter manuellement: php /var/www/html/maintenance/update.php");
        return false;
    }
    
    $updateScript = BASE_DIR . "/maintenance/update.php";
    
    if (!file_exists($updateScript)) {
        logMessage("ERREUR: Le script update.php n'existe pas à " . $updateScript);
        return false;
    }
    
    // Vérification de PHP CLI
    $output = [];
    exec("which php 2>&1", $output, $returnCode);
    
    if ($returnCode !== 0) {
        logMessage("ERREUR: PHP CLI n'est pas disponible");
        return false;
    }
    
    // Exécution du script de mise à jour
    $command = "php " . escapeshellarg($updateScript) . " --quick";
    
    logMessage("Cela peut prendre quelques minutes...");
    
    if (!executeCommand($command)) {
        logMessage("ERREUR: Échec de l'exécution du script de mise à jour");
        return false;
    }
    
    logMessage("✓ Base de données mise à jour avec succès");
    return true;
}

// === EXÉCUTION PRINCIPALE ===

try {
    logMessage("=== DÉBUT DE L'INSTALLATION ===");
    
    checkDependencies();
    checkPermissions();
    createTmpDir();
    
    $mediawikiTar = downloadMediaWiki();
    extractMediaWiki($mediawikiTar);
    
    $pageformsZip = downloadPageForms();
    installPageForms($pageformsZip);
    
    installComposerDependencies();
    
    runDatabaseInstallation();

    runMaintenanceUpdate();

    cleanup();
    
    logMessage("=== INSTALLATION TERMINÉE AVEC SUCCÈS ===");
    
} catch (Exception $e) {
    logMessage("ERREUR FATALE: " . $e->getMessage());
    cleanup();
    exit(1);
}