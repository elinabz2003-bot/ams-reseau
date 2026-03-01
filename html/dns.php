<?php
// dns.php - DNS (Mode standard + Mode avancé DynDNS)

$SERVICE_BIND     = 'bind9';
$SERVICE_DDCLIENT = 'ddclient';
$DHCP_CONF        = '/etc/dhcp/dhcpd.conf';

//  utilitaires simples 
function read_domain_from_dhcp($file) {
    if (!is_readable($file)) return 'client.lan';
    $c = file_get_contents($file);
    if (preg_match('/option\s+domain-name\s+"([^"]+)"/', $c, $m)) {
        return trim($m[1]);
    }
    return 'client.lan';
}

function service_active($service) {
    $state = trim(shell_exec("systemctl is-active $service 2>&1"));
    return ($state === 'active');
}

//  état actuel 
$current_domain = read_domain_from_dhcp($DHCP_CONF);
$bind_on        = service_active($SERVICE_BIND);
$dyndns_on      = service_active($SERVICE_DDCLIENT);

//  messages 
$msg_success = '';
$msg_error   = '';

//  valeurs formulaire (avant remplissage) 
$form_domain     = $current_domain;
$form_activation = $dyndns_on ? 'on' : 'off';
$form_service    = 'members.dyndns.org'; // valeur par défaut
$form_username   = '';
$form_password   = '';
$form_host       = '';

// Liste des services autorisés 
$SERVICES = [
    'members.dyndns.org'   => 'DynDNS',
    'dynupdate.no-ip.com'  => 'No-IP',
    'www.duckdns.org'      => 'DuckDNS',
];

//  traitement POST 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_type = $_POST['form_type'] ?? '';

    //  MODE STANDARD 
    if ($form_type === 'dns_standard') {
        $domain = trim($_POST['domain_lan'] ?? '');
        $form_domain = $domain;

        if ($domain === '') {
            $msg_error = "Le nom de domaine est obligatoire.";
        } elseif (!preg_match('/^[a-zA-Z0-9-]+\.[a-zA-Z0-9-]+$/', $domain)) {
            $msg_error = "Domaine invalide. Exemple : client.lan";
        } else {
            $cmd = 'sudo /usr/local/bin/dns_control.sh standard '
                 . escapeshellarg($domain)
                 . ' 2>&1';

            $output = shell_exec($cmd);

            if ($output !== null && strpos($output, 'OK:') !== false) {
                $msg_success   = "Domaine LAN appliqué : $domain";
                $msg_error     = '';
                $current_domain = $domain;
                $form_domain    = $domain;
                $bind_on         = service_active($SERVICE_BIND);
            } else {
                $msg_error = "Erreur lors de l'application : " . htmlspecialchars($output);
            }
        }
    }

    //  MODE AVANCÉ (DynDNS) 
    if ($form_type === 'dns_advanced') {
        $activation = $_POST['activation'] ?? 'off';
        $service    = trim($_POST['service'] ?? '');
        $username   = trim($_POST['username'] ?? '');
        $password   = trim($_POST['password'] ?? '');
        $host       = trim($_POST['host'] ?? '');

        // garder les valeurs dans le formulaire
        $form_activation = $activation;
        $form_service    = $service;
        $form_username   = $username;
        $form_password   = $password;
        $form_host       = $host;

        // Validation
        if ($activation === 'on') {
            if ($service === '' || $username === '' || $password === '' || $host === '') {
                $msg_error = "Pour activer DynDNS, tous les champs sont obligatoires.";
            } elseif (!isset($SERVICES[$service])) {
                $msg_error = "Service DynDNS invalide.";
            } elseif (!preg_match('/^[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $host)) {
                $msg_error = "Nom de domaine DynDNS invalide (ex: monnom.ddns.net).";
            }
        }

        if ($msg_error === '') {
            $cmd = 'sudo /usr/local/bin/dns_control.sh dyndns '
                 . escapeshellarg($activation) . ' '
                 . escapeshellarg($service)    . ' '
                 . escapeshellarg($username)   . ' '
                 . escapeshellarg($password)   . ' '
                 . escapeshellarg($host)
                 . ' 2>&1';

            $output = shell_exec($cmd);

            if ($output !== null && strpos($output, 'OK:') !== false) {
                $msg_success = "Configuration DynDNS appliquée.";
                $msg_error   = '';
                $dyndns_on   = service_active($SERVICE_DDCLIENT);
            } else {
                $msg_error = "Erreur DynDNS : " . htmlspecialchars($output);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>DNS – Ma Box</title>
    <link rel="stylesheet" href="style.css">
    <script>
    function toggleSection(id, btnId) {
        const section = document.getElementById(id);
        const btn = document.getElementById(btnId);
        if (!section || !btn) return;
        section.classList.toggle('hidden');
        btn.classList.toggle('collapsed');
    }
    </script>
</head>
<body>
<div class="page">
    <header class="topbar">
        <div class="logo">Ma Box</div>
        <nav class="topnav">
            <a href="index.php">Accueil</a>
            <a href="staticip.php">Adresse IP</a>
            <a href="dhcp.php">DHCP</a>
            <a href="dns.php" class="active">DNS</a>
            <a href="forum.php">Contactez-nous</a>
        </nav>
    </header>

    <main class="main">
        <h1 class="page-title">Configuration DNS</h1>

        <?php if ($msg_error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($msg_error); ?></div>
        <?php elseif ($msg_success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($msg_success); ?></div>
        <?php endif; ?>

        <!--  MODE STANDARD  -->
        <section class="section-card">
            <button type="button"
                    id="btn-standard"
                    class="section-toggle"
                    onclick="toggleSection('section-standard', 'btn-standard')">
                <div class="section-toggle-text">
                    <span class="section-title">DNS – Mode Standard</span>
                </div>
                <span class="section-arrow">▼</span>
            </button>

            <div id="section-standard" class="section-content">
                <div class="card">
                    <p class="status-line">
                        Service BIND :
                        <span class="status-badge <?php echo $bind_on ? 'on' : 'off'; ?>">
                            <?php echo $bind_on ? 'Actif' : 'Inactif'; ?>
                        </span>
                    </p>

                    <form method="post" class="form-grid">
                        <input type="hidden" name="form_type" value="dns_standard">

                        <div class="form-row">
                            <label for="domain_lan">Nom de domaine (LAN)</label>
                            <input type="text" id="domain_lan" name="domain_lan"
                                   value="<?php echo htmlspecialchars($form_domain); ?>"
                                   placeholder="client.lan" required>
                            <p class="help-text">Exemple : <code>client.lan</code></p>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn-primary">Appliquer</button>
                        </div>
                    </form>
                </div>
            </div>
        </section>

        <!--  MODE AVANCÉ  -->
        <section class="section-card">
            <button type="button"
                    id="btn-advanced"
                    class="section-toggle"
                    onclick="toggleSection('section-advanced', 'btn-advanced')">
                <div class="section-toggle-text">
                    <span class="section-title">DNS – Mode Avancé (DynDNS)</span>
                </div>
                <span class="section-arrow">▼</span>
            </button>

            <div id="section-advanced" class="section-content">
                <div class="card">
                    <h2>DynDNS</h2>
                    <p class="help-text">
                        Le DynDNS sert à garder un nom de domaine public même si l'IP publique change.
                        (Nécessite un service DynDNS + un client Linux comme ddclient.)
                    </p>

                    <p class="status-line">
                        État du service :
                        <span class="status-badge <?php echo $dyndns_on ? 'on' : 'off'; ?>">
                            <?php echo $dyndns_on ? 'Activé' : 'Désactivé'; ?>
                        </span>
                    </p>

                    <form method="post" class="form-grid">
                        <input type="hidden" name="form_type" value="dns_advanced">

                        <div class="form-row">
                            <label>Activation DynDNS</label>
                            <div class="radio-group">
                                <label>
                                    <input type="radio" name="activation" value="on" <?php echo ($form_activation === 'on') ? 'checked' : ''; ?>>
                                    Activé
                                </label>
                                <label>
                                    <input type="radio" name="activation" value="off" <?php echo ($form_activation !== 'on') ? 'checked' : ''; ?>>
                                    Désactivé
                                </label>
                            </div>
                        </div>


			<div class="form-row">
			 <label for="service">Service DynDNS</label>
 		<select id="service" name="service" required>
      			<option value="members.dyndns.org" <?php echo ($form_service==='members.dyndns.org')?'selected':''; ?>>
          			DynDNS
     			 </option>
      			<option value="dynupdate.no-ip.com" <?php echo ($form_service==='dynupdate.no-ip.com')?'selected':''; ?>>
          			No-IP
      			</option>
     			 <option value="www.duckdns.org" <?php echo ($form_service==='www.duckdns.org')?'selected':''; ?>>
        			  DuckDNS
     		 	</option>
 	 	</select>
  		<p class="help-text">Choisis un service dans la liste.</p>
			</div>
                        <div class="form-row">
                            <label for="username">Nom d'utilisateur</label>
                            <input type="text" id="username" name="username"
                                   value="<?php echo htmlspecialchars($form_username); ?>">
                        </div>

                        <div class="form-row">
                            <label for="password">Mot de passe</label>
                            <input type="password" id="password" name="password"
                                   value="<?php echo htmlspecialchars($form_password); ?>">
                        </div>

                        <div class="form-row">
                            <label for="host">Nom de domaine DynDNS</label>
                            <input type="text" id="host" name="host"
                                   value="<?php echo htmlspecialchars($form_host); ?>"
                                   placeholder="monnom.ddns.net">
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn-primary">Appliquer</button>
                        </div>
                    </form>
                </div>
            </div>
        </section>

    </main>
</div>
</body>
</html>
