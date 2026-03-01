<?php
// index.php – Accueil Ma Box
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Accueil – Ma Box</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="page">
  <header class="topbar">
    <div class="logo">Ma Box</div>
    <nav class="topnav">
      <a href="index.php" class="active">Accueil</a>
      <a href="staticip.php">Adresse IP</a>
      <a href="dhcp.php">DHCP</a>
      <a href="dns.php">DNS</a>
      <a href="forum.php">Contactez-nous</a>
    </nav>
  </header>

  <main class="main">
    <h1 class="page-title">Bienvenue sur Ma Box</h1>
    <p class="page-subtitle">
      Ici vous pouvez gérer les services réseau de votre box : DHCP, DNS, IP statique et messages.
    </p>

    <!-- Résumé rapide -->
    <section class="section-card">
      <div class="card">
        <h2>Tableau de bord</h2>
        <p class="help-text" style="margin: 6px 0 0;">
          Choisissez une section ci-dessous pour configurer rapidement votre box.
        </p>

        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:14px; margin-top:14px;">
          <div style="border:1px solid #e5e7eb; border-radius:14px; padding:14px;">
            <h3 style="margin:0 0 6px; font-size:18px;">Adresse IP</h3>
            <p class="help-text" style="margin:0 0 10px;">
              Réserver une IP fixe (MAC → IP) pour un appareil.
            </p>
            <a href="staticip.php" class="btn-primary" style="display:inline-block; text-decoration:none; padding:10px 14px;">
              Ouvrir
            </a>
          </div>

          <div style="border:1px solid #e5e7eb; border-radius:14px; padding:14px;">
            <h3 style="margin:0 0 6px; font-size:18px;">DHCP</h3>
            <p class="help-text" style="margin:0 0 10px;">
              Configurer la plage DHCP et l’état du service.
            </p>
            <a href="dhcp.php" class="btn-primary" style="display:inline-block; text-decoration:none; padding:10px 14px;">
              Ouvrir
            </a>
          </div>

          <div style="border:1px solid #e5e7eb; border-radius:14px; padding:14px;">
            <h3 style="margin:0 0 6px; font-size:18px;">DNS</h3>
            <p class="help-text" style="margin:0 0 10px;">
              Modifier le domaine LAN et DynDNS (si installé).
            </p>
            <a href="dns.php" class="btn-primary" style="display:inline-block; text-decoration:none; padding:10px 14px;">
              Ouvrir
            </a>
          </div>

          <div style="border:1px solid #e5e7eb; border-radius:14px; padding:14px;">
            <h3 style="margin:0 0 6px; font-size:18px;">Contact</h3>
            <p class="help-text" style="margin:0 0 10px;">
              Envoyer un message et retrouvez les réponses admin.
            </p>
            <a href="forum.php" class="btn-primary" style="display:inline-block; text-decoration:none; padding:10px 14px;">
              Ouvrir
            </a>
          </div>
        </div>
      </div>
    </section>

    <section class="section-card">
	 <div class="card">
   	<h2>Besoin d’aide ?</h2>
   	 <p class="help-text">
      		Une page d’explication simple est disponible pour comprendre
      		le fonctionnement de l’Adresse IP, du DHCP et du DNS.
   	 </p>
    	<a href="aide.php" class="btn-primary" style="display:inline-block; margin-top:10px; text-decoration:none;">
      	Voir les explications
        </a>
  </div>
   </section>

  </main>
</div>

</body>
</html>
