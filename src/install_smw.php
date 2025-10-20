<?php
/**
 * Script d'installation de MediaWiki avec extensions
 * Interface web interactive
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
 */

set_time_limit(600);
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Configuration
define('MEDIAWIKI_VERSION', '1.44.2');
define('PAGEFORMS_VERSION', '6.0.1');
define('BASE_DIR', '/var/www/html');
define('TMP_DIR', '/tmp/mediawiki_install');

// Gestion de l'action AJAX
if (isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    
    $action = $_POST['action'];
    $result = ['success' => false, 'message' => '', 'logs' => []];
    
    ob_start();
    
    try {
        switch ($action) {
            case 'checkDependencies':
                checkDependencies();
                $result['success'] = true;
                break;
            case 'checkPermissions':
                checkPermissions();
                $result['success'] = true;
                break;
            case 'createTmpDir':
                createTmpDir();
                $result['success'] = true;
                break;
            case 'downloadMediaWiki':
                $file = downloadMediaWiki();
                $result['success'] = true;
                $result['data'] = $file;
                break;
            case 'extractMediaWiki':
                $tarFile = TMP_DIR . "/mediawiki.tar.gz";
                extractMediaWiki($tarFile);
                $result['success'] = true;
                break;
            case 'downloadPageForms':
                $file = downloadPageForms();
                $result['success'] = true;
                $result['data'] = $file;
                break;
            case 'installPageForms':
                $zipFile = TMP_DIR . "/pageforms.zip";
                installPageForms($zipFile);
                $result['success'] = true;
                break;
            case 'installComposer':
                installComposerDependencies();
                $result['success'] = true;
                break;
            case 'runDatabaseInstallation':
                runDatabaseInstallation();
                $result['success'] = true;
                break;
            case 'runLocalSettingsCopy':
                runLocalSettingsCopy();
                $result['success'] = true;
                break;
            case 'runMaintenanceUpdate':
                runMaintenanceUpdate();
                $result['success'] = true;
                break;
            case 'cleanup':
                cleanup();
                $result['success'] = true;
                break;
            default:
                $result['message'] = "Action inconnue: $action";
        }
    } catch (Exception $e) {
        $result['message'] = $e->getMessage();
    }
    
    $result['logs'] = ob_get_clean();
    echo json_encode($result);
    exit;
}

// Fonctions utilitaires
function logMessage($message) {
    echo "[" . date('Y-m-d H:i:s') . "] " . $message . "\n";
}

function executeCommand($command, &$output = null, &$returnCode = null) {
    logMessage("Exécution: $command");
    exec($command . " 2>&1", $output, $returnCode);
    
    if ($returnCode !== 0) {
        logMessage("ERREUR: La commande a échoué avec le code $returnCode");
        logMessage("Sortie: " . implode("\n", $output));
        throw new Exception("Commande échouée: $command");
    }
    
    return true;
}

function checkDependencies() {
    logMessage("Vérification des dépendances...");
    
    $missing = [];
    
    $phpExtensions = ['curl', 'zip', 'mbstring', 'xml'];
    foreach ($phpExtensions as $ext) {
        if (!extension_loaded($ext)) {
            $missing[] = "Extension PHP: php-$ext";
        }
    }
    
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
        throw new Exception("Dépendances manquantes");
    }
    
    logMessage("✓ Toutes les dépendances sont présentes");
}

function checkPermissions() {
    logMessage("Vérification des permissions...");
    
    if (!is_writable(BASE_DIR)) {
        throw new Exception("Le répertoire " . BASE_DIR . " n'est pas accessible en écriture");
    }
    
    if (!is_writable('/tmp')) {
        throw new Exception("Le répertoire /tmp n'est pas accessible en écriture");
    }
    
    logMessage("✓ Permissions OK");
}

function createTmpDir() {
    logMessage("Création du répertoire temporaire...");
    
    if (!file_exists(TMP_DIR)) {
        mkdir(TMP_DIR, 0755, true);
    }
    
    logMessage("✓ Répertoire temporaire créé: " . TMP_DIR);
}

function downloadMediaWiki() {
    logMessage("Téléchargement de MediaWiki " . MEDIAWIKI_VERSION . "...");
    
    $url = "https://releases.wikimedia.org/mediawiki/1.44/mediawiki-" . MEDIAWIKI_VERSION . ".tar.gz";
    $destination = TMP_DIR . "/mediawiki.tar.gz";
    
    $command = "curl -L -o " . escapeshellarg($destination) . " " . escapeshellarg($url);
    
    executeCommand($command);
    
    logMessage("✓ MediaWiki téléchargé: " . $destination);
    return $destination;
}

function extractMediaWiki($tarFile) {
    logMessage("Extraction de MediaWiki dans " . BASE_DIR . "...");
    
    $tmpExtract = TMP_DIR . "/mediawiki_extract";
    if (!file_exists($tmpExtract)) {
        mkdir($tmpExtract, 0755, true);
    }
    
    $command = "tar -xzf " . escapeshellarg($tarFile) . " -C " . escapeshellarg($tmpExtract);
    executeCommand($command);
    
    $extractedDir = $tmpExtract . "/mediawiki-" . MEDIAWIKI_VERSION;
    
    if (!is_dir($extractedDir)) {
        throw new Exception("Le répertoire $extractedDir n'existe pas après extraction");
    }
    
    $command = "cp -r " . escapeshellarg($extractedDir) . "/* " . escapeshellarg(BASE_DIR) . "/";
    executeCommand($command);
    
    logMessage("✓ MediaWiki extrait vers " . BASE_DIR);
}

function downloadPageForms() {
    logMessage("Téléchargement de PageForms " . PAGEFORMS_VERSION . "...");
    
    $url = "https://github.com/wikimedia/mediawiki-extensions-PageForms/archive/" . PAGEFORMS_VERSION . ".zip";
    $destination = TMP_DIR . "/pageforms.zip";
    
    $command = "curl -L -o " . escapeshellarg($destination) . " " . escapeshellarg($url);
    executeCommand($command);
    
    logMessage("✓ PageForms téléchargé: " . $destination);
    return $destination;
}

function installPageForms($zipFile) {
    logMessage("Installation de PageForms...");
    
    $extensionDir = BASE_DIR . "/extensions/PageForms";
    
    if (!file_exists($extensionDir)) {
        mkdir($extensionDir, 0755, true);
        logMessage("✓ Répertoire PageForms créé");
    }
    
    $tmpExtract = TMP_DIR . "/pageforms_extract";
    if (!file_exists($tmpExtract)) {
        mkdir($tmpExtract, 0755, true);
    }
    
    $command = "unzip -q " . escapeshellarg($zipFile) . " -d " . escapeshellarg($tmpExtract);
    executeCommand($command);
    
    $extractedDir = $tmpExtract . "/mediawiki-extensions-PageForms-" . PAGEFORMS_VERSION;
    $command = "cp -r " . escapeshellarg($extractedDir) . "/* " . escapeshellarg($extensionDir) . "/";
    executeCommand($command);
    
    logMessage("✓ PageForms installé dans " . $extensionDir);
}

function installComposerDependencies() {
    logMessage("Installation des dépendances Composer...");
    
    $output = [];
    exec("which composer 2>&1", $output, $returnCode);
    
    if ($returnCode !== 0) {
        logMessage("AVERTISSEMENT: Composer n'est pas installé. Étape ignorée.");
        return;
    }
    
    $composerLocalJsonCmd = 'echo \'{"require": {},"config": {"allow-plugins": {"composer/installers": true}}}\' > /var/www/html/composer.local.json';
    executeCommand($composerLocalJsonCmd);

    $composerCmd = "cd " . escapeshellarg(BASE_DIR) . " && COMPOSER=composer.local.json composer require --no-update professional-wiki/sparql:~1.0";
    executeCommand($composerCmd);

    $composerCmd = "cd " . escapeshellarg(BASE_DIR) . " && COMPOSER=composer.local.json composer require --no-update mediawiki/semantic-media-wiki";
    executeCommand($composerCmd);

    $composerCmd = "cd " . escapeshellarg(BASE_DIR) . " && COMPOSER=composer.local.json composer require --no-update mediawiki/semantic-result-formats:~5.0";
    executeCommand($composerCmd);    

    $composerCmd = "cd " . escapeshellarg(BASE_DIR) . " && composer update";
    executeCommand($composerCmd, $output);    

    logMessage("✓ Dépendances Composer installées");
}

function runDatabaseInstallation() {
    logMessage("Création de la base et de l'utilisateur admin...");
    
    $installScript = BASE_DIR . "/maintenance/install.php";
    $command = 'cd ' . escapeshellarg(BASE_DIR) . ' && php ' . escapeshellarg($installScript) . 
               ' --dbname=smw_database --dbserver="postgres" --dbuser=smw_user --dbpass=smw_password' .
               ' --dbtype=postgres --lang=en --pass=mdpAdmin12 "Wiki Local" "AdminUser"';
    
    logMessage("Cela peut prendre quelques minutes...");
    executeCommand($command);
    
    logMessage("✓ Base de données installée avec succès");
}

function runLocalSettingsCopy() {
    logMessage("Copie du fichier LocalSettings.ref.php...");

    $command = "cd " . escapeshellarg(BASE_DIR) . " && cp LocalSettings.ref.php LocalSettings.php";
    executeCommand($command);

    logMessage("✓ Fichier copié");
}

function runMaintenanceUpdate() {
    logMessage("Lancement du script de mise à jour de la base de données...");
    
    $localSettingsPath = BASE_DIR . "/LocalSettings.php";
    
    if (!file_exists($localSettingsPath)) {
        throw new Exception("LocalSettings.php n'existe pas");
    }
    
    $updateScript = BASE_DIR . "/maintenance/update.php";
    
    if (!file_exists($updateScript)) {
        throw new Exception("Le script update.php n'existe pas");
    }
    
    $command = "cd " . escapeshellarg(BASE_DIR) . " && php " . escapeshellarg($updateScript) . " --quick";
    
    logMessage("Cela peut prendre quelques minutes...");
    executeCommand($command);
    
    logMessage("✓ Base de données mise à jour avec succès");
}

function cleanup() {
    logMessage("Nettoyage des fichiers temporaires...");
    
    $command = "rm -rf " . escapeshellarg(TMP_DIR);
    executeCommand($command);
    
    logMessage("✓ Nettoyage terminé");
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation MediaWiki</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 14px;
        }
        
        .content {
            padding: 30px;
        }
        
        .step {
            margin-bottom: 20px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        
        .step:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .step-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            background: #f8f9fa;
        }
        
        .step-info {
            flex: 1;
        }
        
        .step-number {
            display: inline-block;
            width: 30px;
            height: 30px;
            background: #667eea;
            color: white;
            border-radius: 50%;
            text-align: center;
            line-height: 30px;
            font-weight: bold;
            margin-right: 12px;
            font-size: 14px;
        }
        
        .step-title {
            font-size: 16px;
            font-weight: 600;
            color: #333;
        }
        
        .step-description {
            font-size: 13px;
            color: #666;
            margin-top: 4px;
        }
        
        .step-button {
            padding: 10px 24px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .step-button:hover:not(:disabled) {
            background: #5568d3;
            transform: translateY(-1px);
        }
        
        .step-button:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        
        .step-button.success {
            background: #10b981;
        }
        
        .step-button.error {
            background: #ef4444;
        }
        
        .step-button.loading {
            background: #fbbf24;
            position: relative;
        }
        
        .step-button.loading::after {
            content: '';
            position: absolute;
            width: 16px;
            height: 16px;
            top: 50%;
            left: 50%;
            margin-left: -8px;
            margin-top: -8px;
            border: 2px solid white;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 0.6s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .step-result {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
        }
        
        .step-result.show {
            max-height: 400px;
        }
        
        .result-content {
            padding: 15px 20px;
            background: #f8f9fa;
            border-top: 1px solid #e0e0e0;
        }
        
        .result-logs {
            background: #1e1e1e;
            color: #d4d4d4;
            padding: 15px;
            border-radius: 6px;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            line-height: 1.6;
            max-height: 300px;
            overflow-y: auto;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
            margin-bottom: 10px;
        }
        
        .status-badge.success {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-badge.error {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .footer {
            padding: 20px 30px;
            background: #f8f9fa;
            border-top: 1px solid #e0e0e0;
            text-align: center;
            color: #666;
            font-size: 13px;
        }
        
        .bulk-actions {
            margin-bottom: 30px;
            padding: 20px;
            background: #f0f4ff;
            border-radius: 8px;
            text-align: center;
        }
        
        .bulk-button {
            padding: 12px 30px;
            background: #764ba2;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .bulk-button:hover {
            background: #5e3a82;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(118, 75, 162, 0.4);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚀 Installation MediaWiki</h1>
            <p>Version <?php echo MEDIAWIKI_VERSION; ?> avec PageForms <?php echo PAGEFORMS_VERSION; ?></p>
        </div>
        
        <div class="content">
            <div class="bulk-actions">
                <button class="bulk-button" onclick="runAllSteps()">▶ Exécuter toutes les étapes</button>
            </div>
            
            <div class="step" id="step-1">
                <div class="step-header">
                    <div class="step-info">
                        <span class="step-number">1</span>
                        <div style="display: inline-block; vertical-align: top;">
                            <div class="step-title">Vérifier les dépendances</div>
                            <div class="step-description">Vérifie que toutes les extensions PHP et commandes système sont installées</div>
                        </div>
                    </div>
                    <button class="step-button" onclick="executeStep('checkDependencies', 1)">Vérifier</button>
                </div>
                <div class="step-result" id="result-1"></div>
            </div>
            
            <div class="step" id="step-2">
                <div class="step-header">
                    <div class="step-info">
                        <span class="step-number">2</span>
                        <div style="display: inline-block; vertical-align: top;">
                            <div class="step-title">Vérifier les permissions</div>
                            <div class="step-description">Vérifie les permissions d'écriture sur les répertoires nécessaires</div>
                        </div>
                    </div>
                    <button class="step-button" onclick="executeStep('checkPermissions', 2)">Vérifier</button>
                </div>
                <div class="step-result" id="result-2"></div>
            </div>
            
            <div class="step" id="step-3">
                <div class="step-header">
                    <div class="step-info">
                        <span class="step-number">3</span>
                        <div style="display: inline-block; vertical-align: top;">
                            <div class="step-title">Créer le répertoire temporaire</div>
                            <div class="step-description">Crée <?php echo TMP_DIR; ?> pour les téléchargements</div>
                        </div>
                    </div>
                    <button class="step-button" onclick="executeStep('createTmpDir', 3)">Créer</button>
                </div>
                <div class="step-result" id="result-3"></div>
            </div>
            
            <div class="step" id="step-4">
                <div class="step-header">
                    <div class="step-info">
                        <span class="step-number">4</span>
                        <div style="display: inline-block; vertical-align: top;">
                            <div class="step-title">Télécharger MediaWiki</div>
                            <div class="step-description">Télécharge l'archive MediaWiki depuis wikimedia.org</div>
                        </div>
                    </div>
                    <button class="step-button" onclick="executeStep('downloadMediaWiki', 4)">Télécharger</button>
                </div>
                <div class="step-result" id="result-4"></div>
            </div>
            
            <div class="step" id="step-5">
                <div class="step-header">
                    <div class="step-info">
                        <span class="step-number">5</span>
                        <div style="display: inline-block; vertical-align: top;">
                            <div class="step-title">Extraire MediaWiki</div>
                            <div class="step-description">Extrait les fichiers MediaWiki dans <?php echo BASE_DIR; ?></div>
                        </div>
                    </div>
                    <button class="step-button" onclick="executeStep('extractMediaWiki', 5)">Extraire</button>
                </div>
                <div class="step-result" id="result-5"></div>
            </div>
            
            <div class="step" id="step-6">
                <div class="step-header">
                    <div class="step-info">
                        <span class="step-number">6</span>
                        <div style="display: inline-block; vertical-align: top;">
                            <div class="step-title">Télécharger PageForms</div>
                            <div class="step-description">Télécharge l'extension PageForms depuis GitHub</div>
                        </div>
                    </div>
                    <button class="step-button" onclick="executeStep('downloadPageForms', 6)">Télécharger</button>
                </div>
                <div class="step-result" id="result-6"></div>
            </div>
            
            <div class="step" id="step-7">
                <div class="step-header">
                    <div class="step-info">
                        <span class="step-number">7</span>
                        <div style="display: inline-block; vertical-align: top;">
                            <div class="step-title">Installer PageForms</div>
                            <div class="step-description">Extrait et installe l'extension PageForms</div>
                        </div>
                    </div>
                    <button class="step-button" onclick="executeStep('installPageForms', 7)">Installer</button>
                </div>
                <div class="step-result" id="result-7"></div>
            </div>
            
            <div class="step" id="step-8">
                <div class="step-header">
                    <div class="step-info">
                        <span class="step-number">8</span>
                        <div style="display: inline-block; vertical-align: top;">
                            <div class="step-title">Installer les dépendances Composer</div>
                            <div class="step-description">Installe les dépendances PHP via Composer (optionnel)</div>
                        </div>
                    </div>
                    <button class="step-button" onclick="executeStep('installComposer', 8)">Installer</button>
                </div>
                <div class="step-result" id="result-8"></div>
            </div>
            
            <div class="step" id="step-9">
                <div class="step-header">
                    <div class="step-info">
                        <span class="step-number">9</span>
                        <div style="display: inline-block; vertical-align: top;">
                            <div class="step-title">Installer la base de données</div>
                            <div class="step-description">Crée la base de données et l'utilisateur admin</div>
                        </div>
                    </div>
                    <button class="step-button" onclick="executeStep('runDatabaseInstallation', 9)">Installer</button>
                </div>
                <div class="step-result" id="result-9"></div>
            </div>
            
            <div class="step" id="step-10">
                <div class="step-header">
                    <div class="step-info">
                        <span class="step-number">10</span>
                        <div style="display: inline-block; vertical-align: top;">
                            <div class="step-title">Copier fichier LocalSettings.php</div>
                            <div class="step-description">Copie le fichier LocalSettings.ref.php en LocalSettings.php</div>
                        </div>
                    </div>
                    <button class="step-button" onclick="executeStep('runLocalSettingsCopy', 10)">Mettre à jour</button>
                </div>
                <div class="step-result" id="result-10"></div>
            </div>
            
            <div class="step" id="step-11">
                <div class="step-header">
                    <div class="step-info">
                        <span class="step-number">11</span>
                        <div style="display: inline-block; vertical-align: top;">
                            <div class="step-title">Mettre à jour la base de données</div>
                            <div class="step-description">Execute le script de maintenance update.php</div>
                        </div>
                    </div>
                    <button class="step-button" onclick="executeStep('runMaintenanceUpdate', 11)">Mettre à jour</button>
                </div>
                <div class="step-result" id="result-11"></div>
            </div>
            
            <div class="step" id="step-12">
                <div class="step-header">
                    <div class="step-info">
                        <span class="step-number">12</span>
                        <div style="display: inline-block; vertical-align: top;">
                            <div class="step-title">Nettoyer les fichiers temporaires</div>
                            <div class="step-description">Supprime le répertoire temporaire et les archives téléchargées</div>
                        </div>
                    </div>
                    <button class="step-button" onclick="executeStep('cleanup', 12)">Nettoyer</button>
                </div>
                <div class="step-result" id="result-12"></div>
            </div>
        </div>
        
        <div class="footer">
            MediaWiki <?php echo MEDIAWIKI_VERSION; ?> • PageForms <?php echo PAGEFORMS_VERSION; ?><br>
            Installation dans <?php echo BASE_DIR; ?>
        </div>
    </div>
    
    <script>
        async function executeStep(action, stepNumber) {
            const button = document.querySelector(`#step-${stepNumber} .step-button`);
            const resultDiv = document.getElementById(`result-${stepNumber}`);
            
            button.disabled = true;
            button.classList.add('loading');
            button.textContent = 'En cours...';
            
            resultDiv.classList.remove('show');
            resultDiv.innerHTML = '';
            
            try {
                const formData = new FormData();
                formData.append('action', action);
                
                const response = await fetch('', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                const statusClass = result.success ? 'success' : 'error';
                const statusText = result.success ? '✓ Succès' : '✗ Erreur';
                
                button.classList.remove('loading');
                button.classList.add(statusClass);
                button.textContent = statusText;
                
                resultDiv.innerHTML = `
                    <div class="result-content">
                        <div class="status-badge ${statusClass}">${statusText}</div>
                        <div class="result-logs">${escapeHtml(result.logs)}</div>
                    </div>
                `;
                resultDiv.classList.add('show');
                
            } catch (error) {
                button.classList.remove('loading');
                button.classList.add('error');
                button.textContent = '✗ Erreur';
                
                resultDiv.innerHTML = `
                    <div class="result-content">
                        <div class="status-badge error">✗ Erreur</div>
                        <div class="result-logs">Erreur: ${escapeHtml(error.message)}</div>
                    </div>
                `;
                resultDiv.classList.add('show');
            } finally {
                button.disabled = false;
            }
        }
        
        async function runAllSteps() {
            const steps = [
                'checkDependencies',
                'checkPermissions',
                'createTmpDir',
                'downloadMediaWiki',
                'extractMediaWiki',
                'downloadPageForms',
                'installPageForms',
                'installComposer',
                'runDatabaseInstallation',
                'runLocalSettingsCopy',
                'runMaintenanceUpdate',
                'cleanup'
            ];
            
            for (let i = 0; i < steps.length; i++) {
                await executeStep(steps[i], i + 1);
                await new Promise(resolve => setTimeout(resolve, 500));
            }
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>
</html>