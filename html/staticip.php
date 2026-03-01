<?php
$SERVICE   = 'isc-dhcp-server';
$RES_FILE  = '/etc/dhcp/reservations.conf';
$DHCP_CONF = '/etc/dhcp/dhcpd.conf';

$msg_error = '';
$msg_success = '';

$form_name = '';
$form_mac  = '';
$form_ip   = '';

function is_valid_mac($mac) {
    return (bool)preg_match('/^([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}$/', $mac);
}

function service_is_on($service) {
    $state = trim(shell_exec("systemctl is-active $service 2>&1"));
    return $state === 'active';
}

function read_reservations($file) {
    if (!is_readable($file)) return [];
    $lines = file($file, FILE_IGNORE_NEW_LINES);
    $rows = [];
    $cur = ['name'=>'', 'mac'=>'', 'ip'=>''];

    foreach ($lines as $line) {
        $line = trim($line);

        if (preg_match('/^host\s+([^\s]+)\s*\{/', $line, $m)) {
            $cur = ['name'=>$m[1], 'mac'=>'', 'ip'=>''];
        } elseif (preg_match('/hardware\s+ethernet\s+([0-9A-Fa-f:]+)\s*;/', $line, $m)) {
            $cur['mac'] = $m[1];
        } elseif (preg_match('/fixed-address\s+([0-9\.]+)\s*;/', $line, $m)) {
            $cur['ip'] = $m[1];
        } elseif ($line === '}' && ($cur['mac'] || $cur['ip'])) {
            $rows[] = $cur;
            $cur = ['name'=>'', 'mac'=>'', 'ip'=>''];
        }
    }
    return $rows;
}

function ip_to_long($ip) {
    $l = ip2long($ip);
    return ($l === false) ? null : sprintf('%u', $l);
}

function get_dhcp_range($confFile) {
    // défaut si jamais on ne trouve pas
    $default = ['first' => '192.168.10.100', 'last' => '192.168.10.200'];

    if (!is_readable($confFile)) return $default;

    $content = file_get_contents($confFile);

    if (preg_match('/range\s+([0-9\.]+)\s+([0-9\.]+)\s*;/', $content, $m)) {
        return ['first' => $m[1], 'last' => $m[2]];
    }
    return $default;
}

function ip_in_range($ip, $first, $last) {
    $a = ip_to_long($ip);
    $b = ip_to_long($first);
    $c = ip_to_long($last);
    if ($a === null || $b === null || $c === null) return false;
    return ($a >= $b && $a <= $c);
}

$service_on = service_is_on($SERVICE);
$reservations = read_reservations($RES_FILE);

$dhcp_range = get_dhcp_range($DHCP_CONF);
$range_first = $dhcp_range['first'];
$range_last  = $dhcp_range['last'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $form_name = trim($_POST['name'] ?? '');
    $form_mac  = trim($_POST['mac']  ?? '');
    $form_ip   = trim($_POST['ip']   ?? '');

    if ($form_mac === '' || $form_ip === '') {
        $msg_error = "La MAC et l’adresse IP sont obligatoires.";
    } elseif (!is_valid_mac($form_mac)) {
        $msg_error = "MAC invalide. Format : AA:BB:CC:DD:EE:FF";
    } elseif (!filter_var($form_ip, FILTER_VALIDATE_IP)) {
        $msg_error = "Adresse IP invalide.";
    } elseif (!ip_in_range($form_ip, $range_first, $range_last)) {
        $msg_error = "Cette IP doit être dans la plage DHCP : $range_first → $range_last";
    } else {

        if ($form_name === '') {
            $form_name = "client_" . substr(str_replace(':', '', strtolower($form_mac)), 0, 8);
        }

        $cmd = 'sudo /usr/local/bin/dhcp_control.sh reserve '
             . escapeshellarg($form_name) . ' '
             . escapeshellarg($form_mac)  . ' '
             . escapeshellarg($form_ip)
             . ' 2>&1';

        $output = shell_exec($cmd);

        $service_on = service_is_on($SERVICE);

        if ($service_on && str_starts_with(trim($output), "OK:")) {
            $msg_success = "✅ Réservation appliquée : $form_mac → $form_ip (nom : $form_name)";
            $form_name = $form_mac = $form_ip = '';

            $reservations = read_reservations($RES_FILE);
        } else {
            $msg_error = "❌ Erreur : " . htmlspecialchars($output);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Adresse IP – Ma Box</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="page">
  <header class="topbar">
    <div class="logo">Ma Box</div>
    <nav class="topnav">
      <a href="index.php">Accueil</a>
      <a href="staticip.php" class="active">Adress ip</a>
      <a href="dhcp.php">DHCP</a>
      <a href="dns.php">DNS</a>
      <a href="forum.php">Contactez-nous</a>

    </nav>
  </header>

  <main class="main">
    <h1 class="page-title">Changement l’adresse IP</h1>
    <p class="page-subtitle">
      L’IP doit être dans la plage DHCP actuelle.
    </p>

    <section class="section-card">
      <div class="card">
        <p class="help-text">
          Plage DHCP actuelle : <b><?php echo htmlspecialchars($range_first); ?> → <?php echo htmlspecialchars($range_last); ?></b>
        </p>

        <p class="status-line">
          Service DHCP :
          <span class="status-badge <?php echo $service_on ? 'on' : 'off'; ?>">
            <?php echo $service_on ? 'Actif' : 'Inactif'; ?>
          </span>
        </p>

        <?php if ($msg_error): ?>
          <div class="alert alert-error"><?php echo htmlspecialchars($msg_error); ?></div>
        <?php elseif ($msg_success): ?>
          <div class="alert alert-success"><?php echo htmlspecialchars($msg_success); ?></div>
        <?php endif; ?>

        <form method="post" class="form-grid">
          <div class="form-row">
            <label for="name">Nom (optionnel)</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($form_name); ?>"
                   placeholder="Ex: PC-BOB">
          </div>

          <div class="form-row">
            <label for="mac">Adresse MAC</label>
            <input type="text" id="mac" name="mac" value="<?php echo htmlspecialchars($form_mac); ?>"
                   placeholder="AA:BB:CC:DD:EE:FF" required>
          </div>

          <div class="form-row">
            <label for="ip">Adresse IP (dans la plage)</label>
            <input type="text" id="ip" name="ip" value="<?php echo htmlspecialchars($form_ip); ?>"
                   placeholder="<?php echo htmlspecialchars($range_first); ?>" required>
          </div>

          <div class="form-actions">
            <button type="submit" class="btn-primary">Appliquer</button>
          </div>
        </form>

      </div>
    </section>

    <section class="section-card">
      <div class="card">
        <h2>Réservations actuelles</h2>

        <?php if (empty($reservations)): ?>
          <p>Aucune réservation pour le moment.</p>
        <?php else: ?>
          <table style="width:100%; border-collapse:collapse;">
            <thead>
              <tr style="border-bottom:1px solid #e5e7eb;">
                <th style="padding:10px; text-align:left;">Nom</th>
                <th style="padding:10px; text-align:left;">MAC</th>
                <th style="padding:10px; text-align:left;">IP</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($reservations as $r): ?>
                <tr style="border-bottom:1px solid #f3f4f6;">
                  <td style="padding:10px;"><?php echo htmlspecialchars($r['name']); ?></td>
                  <td style="padding:10px;"><?php echo htmlspecialchars($r['mac']); ?></td>
                  <td style="padding:10px;"><?php echo htmlspecialchars($r['ip']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </section>

  </main>
</div>

</body>
</html>
