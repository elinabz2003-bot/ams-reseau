<?php
// Afficher les erreurs PHP
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'config.php'; //  définir $db (PDO)

$message = '';

//  vérifier que le formulaire envoie  quelque chose

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1) Récupération des champs
    $ip_old   = isset($_POST['ip_old'])    ? trim($_POST['ip_old'])    : '';
    $ip_new   = isset($_POST['ip_new'])    ? trim($_POST['ip_new'])    : '';
    $hostname = isset($_POST['hostname'])  ? trim($_POST['hostname'])  : '';

    // 2) Vérif simple
    if ($ip_old === '' || $ip_new === '' || $hostname === '') {
        $message = "Tous les champs sont obligatoires.";
    } else {
        try {
            // 3) Insertion dans la table changement_ip
            $sql = "INSERT INTO changement_ip (client_ip_old, client_ip_new, hostname)
                    VALUES (:ip_old, :ip_new, :hostname)";

            $stmt = $db->prepare($sql);
            $ok = $stmt->execute([
                ':ip_old'    => $ip_old,
                ':ip_new'    => $ip_new,
                ':hostname'  => $hostname,
            ]);

            if ($ok) {
                $message = "Changement enregistré avec succès.";
            } else {
                $info = $stmt->errorInfo();
                $message = "Erreur SQL (execute false) : " . implode(' | ', $info);
            }
        } catch (PDOException $e) {
            $message = "Erreur SQL (exception) : " . $e->getMessage();
        }
    }

} else {
    $message = "Méthode non autorisée.";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Résultat changement IP</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="header">Ma petite Box - Administration</div>

<div class="navbar">
    <a href="index.php">Accueil</a>
    <a href="dhcp.php" class="active">DHCP</a>
    <a href="dns.php">DNS</a>
    <a href="admin_ips.php">Historique IP</a>
</div>

<div class="container">
    <div class="card">
        <h1>Résultat</h1>
        <p><?php echo htmlspecialchars($message); ?></p>

        <p>
            <a class="link" href="dhcp.php">→ Retour au formulaire DHCP</a><br>
            <a class="link" href="admin_ips.php">Voir l'historique</a>
        </p>
    </div>
</div>

</body>
</html>
