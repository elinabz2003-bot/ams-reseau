<?php

$CONF_FILE  = '/etc/dhcp/dhcpd.conf';
$SERVICE    = 'isc-dhcp-server';
//  LIRE CONFIG ACTUELLE DEPUIS dhcpd.conf

function get_current_config(string $confFile): array {
    $first = '';
    $last  = '';
    $lease = 600;

    if (is_readable($confFile)) {
        $content = file_get_contents($confFile);

        if (preg_match('/range\s+([0-9\.]+)\s+([0-9\.]+)\s*;/', $content, $m)) {
            $first = $m[1];
            $last  = $m[2];
        }
        if (preg_match('/default-lease-time\s+(\d+)\s*;/', $content, $m2)) {
            $lease = (int)$m2[1];
        }
    }

    // fallback si fichier vide
    if ($first === '' || $last === '') {
        $first = '192.168.10.100';
        $last  = '192.168.10.200';
    }

    return [$first, $last, $lease];
}

function service_is_on(string $service): bool {
    $state = trim(shell_exec("systemctl is-active $service 2>&1"));
    return $state === 'active';
}

list($current_first, $current_last, $current_lease) = get_current_config($CONF_FILE);
$service_on = service_is_on($SERVICE);

//  VARIABLES MESSAGES

$client_errors  = [];
$client_success = false;
$client_msg     = '';

$dhcp_error   = '';
$dhcp_message = '';

//  TRAITEMENT FORMULAIRES

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $form_type = $_POST['form_type'] ?? '';

   
    // MODE DÉBUTANT : client tape nombre d'adresses
    // on prend le debut déjà existant dans dhcpd.conf
    // fin = début + N (
    if ($form_type === 'client_request') {

        $count_raw = trim($_POST['count'] ?? '');

        // Re-lire la config au moment de l'action 
        list($current_first, $current_last, $current_lease) = get_current_config($CONF_FILE);

        // extraire le dernier octet du début
        $first_parts = explode('.', $current_first);
        if (count($first_parts) !== 4) {
            $client_errors[] = "Impossible de lire l'adresse de début actuelle dans dhcpd.conf.";
        }

        if ($count_raw === '' || !ctype_digit($count_raw)) {
            $client_errors[] = "Le nombre d’adresses doit être un nombre (ex: 22).";
        }

        if (empty($client_errors)) {
            $count = (int)$count_raw;
            if ($count < 1) {
                $client_errors[] = "Le nombre d’adresses doit être au moins 1.";
            } else {
                $start_octet = (int)$first_parts[3];
                $end_octet = $start_octet + $count;

                if ($start_octet < 2 || $start_octet > 254) {
                    $client_errors[] = "Adresse de début actuelle invalide : $current_first";
                } elseif ($end_octet > 254) {
                    $max = 254 - $start_octet;
                    $client_errors[] = "Trop grand. Avec un début à .$start_octet, max = $max adresses.";
                } else {
                    // Appel script : beginner on COUNT LEASE
                    $cmd = 'sudo /usr/local/bin/dhcp_control.sh beginner on '
                         . escapeshellarg((string)$count) . ' '
                         . escapeshellarg((string)$current_lease)
                         . ' 2>&1';

                    $output = shell_exec($cmd);

                    $service_on = service_is_on($SERVICE);

                    if ($service_on && str_starts_with(trim($output), "OK:")) {
                        // Re-lire la config après application pour afficher la vraie plage
                        list($current_first, $current_last, $current_lease) = get_current_config($CONF_FILE);

                        $client_success = true;
                        $client_msg = " Plage DHCP appliquée : $current_first → $current_last (soit $count adresses)";
                    } else {
                        $client_errors[] = "❌ Erreur lors de l'application : " . htmlspecialchars($output);
                    }
                }
            }
        }
    }


    // MODE AVANCÉ : applique exactement ce que l'utilisateur met
   
    if ($form_type === 'dhcp_config') {

        $etat  = $_POST['etat'] ?? 'off';
        $first = trim($_POST['ip_first'] ?? '');
        $last  = trim($_POST['ip_last']  ?? '');
        $lease = trim($_POST['lease']    ?? '');

        if (!filter_var($first, FILTER_VALIDATE_IP) || !filter_var($last, FILTER_VALIDATE_IP)) {
            $dhcp_error = "Adresse IP invalide.";
        } elseif (!ctype_digit($lease) || (int)$lease <= 0) {
            $dhcp_error = "Le bail doit être un nombre positif.";
        } else {
            $cmd = 'sudo /usr/local/bin/dhcp_control.sh apply '
                 . escapeshellarg($etat)  . ' '
                 . escapeshellarg($first) . ' '
                 . escapeshellarg($last)  . ' '
                 . escapeshellarg($lease)
                 . ' 2>&1';

            $output = shell_exec($cmd);
            $service_on = service_is_on($SERVICE);

            // Re-lire config après
            list($current_first, $current_last, $current_lease) = get_current_config($CONF_FILE);

            if ($etat === 'off' || $service_on) {
                $dhcp_message = "Configuration DHCP enregistrée.";
            } else {
                $dhcp_error = "Erreur DHCP : " . htmlspecialchars($output);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>DHCP – Ma Box</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="page">
    <header class="topbar">
        <div class="logo">Ma Box</div>
        <nav class="topnav">
            <a href="index.php">Accueil</a>
	   <a href="staticip.php">Adress ip</a>
            <a href="dhcp.php" class="active">DHCP</a>
            <a href="dns.php">DNS</a>
	   <a href="forum.php">Contactez-nous</a>

        </nav>
    </header>

    <main class="main">
        <h1 class="page-title">Gestion DHCP</h1>

        <!-- INFO ACTUELLE (réelle) -->
        <section class="section-card">
            <div class="card">
                <h2>État actuel</h2>
                <p class="status-line">
                    Service :
                    <span class="status-badge <?php echo $service_on ? 'on' : 'off'; ?>">
                        <?php echo $service_on ? 'Actif' : 'Inactif'; ?>
                    </span>
                </p>
                <p>
                    Plage actuelle : <strong><?php echo htmlspecialchars($current_first); ?></strong>
                    → <strong><?php echo htmlspecialchars($current_last); ?></strong><br>
                    Bail : <strong><?php echo htmlspecialchars((string)$current_lease); ?></strong> secondes
                </p>
            </div>
        </section>

        <!--  MODE DÉBUTANT  -->
        <section class="section-card">
            <div class="card">
                <h2>Mode débutant</h2>

                <?php if (!empty($client_errors)): ?>
                    <div class="alert alert-error">
                        <ul>
                            <?php foreach ($client_errors as $e): ?>
                                <li><?php echo htmlspecialchars($e); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php elseif ($client_success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($client_msg); ?></div>
                <?php endif; ?>

                <form method="post" class="form-grid">
                    <input type="hidden" name="form_type" value="client_request">

                    <div class="form-row">
                        <label for="count">Nombre d’adresses IP à attribuer</label>
                        <input type="number" id="count" name="count" placeholder="Ex: 22" min="1" required>
                        <p class="help-text">
                            Début pris depuis la configuration actuelle :
                            <code><?php echo htmlspecialchars($current_first); ?></code>
                            (la fin sera calculée automatiquement)
                        </p>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-primary">Appliquer</button>
                    </div>
                </form>
            </div>
        </section>

        <!--  MODE AVANCÉ  -->
        <section class="section-card">
            <div class="card">
                <h2>Mode avancé</h2>

                <?php if ($dhcp_error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($dhcp_error); ?></div>
                <?php elseif ($dhcp_message): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($dhcp_message); ?></div>
                <?php endif; ?>

                <form method="post" class="form-grid">
                    <input type="hidden" name="form_type" value="dhcp_config">

                    <div class="form-row">
                        <label>Activation</label>
                        <label>
                            <input type="radio" name="etat" value="on" <?php echo $service_on ? 'checked' : ''; ?>>
                            Activé
                        </label>
                        <label>
                            <input type="radio" name="etat" value="off" <?php echo !$service_on ? 'checked' : ''; ?>>
                            Désactivé
                        </label>
                    </div>

                    <div class="form-row">
                        <label for="ip_first">Première IP</label>
                        <input type="text" id="ip_first" name="ip_first"
                               value="<?php echo htmlspecialchars($current_first); ?>" required>
                    </div>

                    <div class="form-row">
                        <label for="ip_last">Dernière IP</label>
                        <input type="text" id="ip_last" name="ip_last"
                               value="<?php echo htmlspecialchars($current_last); ?>" required>
                    </div>

                    <div class="form-row">
                        <label for="lease">Bail (secondes)</label>
                        <input type="number" id="lease" name="lease"
                               value="<?php echo htmlspecialchars((string)$current_lease); ?>" min="1" required>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-primary">Enregistrer</button>
                    </div>
                </form>

            </div>
        </section>

    </main>
</div>

</body>
</html>
