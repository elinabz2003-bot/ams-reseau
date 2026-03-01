<?php
// aide.php – Explications réseau
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Aide & Explications – Ma Box</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="page">
  <header class="topbar">
    <div class="logo">Ma Box</div>
    <nav class="topnav">
      <a href="index.php">Accueil</a>
      <a href="staticip.php">Adresse IP</a>
      <a href="dhcp.php">DHCP</a>
      <a href="dns.php">DNS</a>
      <a href="forum.php">Contactez-nous</a>
    </nav>
  </header>

  <main class="main">
    <h1 class="page-title">Comprendre le réseau</h1>

    <!--  IP -->
    <section class="section-card">
      <div class="card">
        <h2>Adresse IP (simplement)</h2>

        <p>
          Une <b>adresse IP</b> est comme un <b>numéro de maison</b> sur le réseau.
          Chaque appareil connecté (ordinateur, téléphone, imprimante)
          possède une adresse IP unique.
        </p>

        <p>
          Sans adresse IP, un appareil <b>ne peut pas communiquer</b>
          avec la box ni avec Internet.
        </p>

        <p>
          Dans cette box, vous pouvez :
        </p>
        <ul>
          <li>laisser l’adresse IP être donnée automatiquement (DHCP)</li>
          <li>ou forcer une <b>adresse IP fixe</b> pour un appareil précis</li>
        </ul>
      </div>
    </section>

    <!-- DHCP -->
    <section class="section-card">
      <div class="card">
        <h2>DHCP (à quoi ça sert ?)</h2>

        <p>
          Le <b>DHCP</b> est le service qui <b>donne automatiquement</b>
          une adresse IP aux appareils quand ils se connectent.
        </p>

        <p>
          Exemple :
        </p>
        <ul>
          <li>vous pouvez vous connecter  au réseau</li>
          <li>la box lui donne une IP automatiquement</li>
        </ul>

        <p>
          Dans la page DHCP, vous pouvez :
        </p>
        <ul>
          <li>choisir la <b>plage d’adresses IP</b></li>
          <li>activer ou désactiver le service</li>
          <li>contrôler combien d’appareils peuvent se connecter</li>
        </ul>
      </div>
    </section>

    <!--  DNS  -->
    <section class="section-card">
      <div class="card">
        <h2>DNS (nom au lieu d’un numéro)</h2>

        <p>
          Le <b>DNS</b> permet d’utiliser un <b>nom facile à retenir</b>
          au lieu d’une adresse IP.
        </p>


        <h3 style="margin-top:12px;">Mode standard</h3>
        <p>
          vous choissisez simplement le <b>nom de domaine local</b>
          utilisé par le réseau (ex: <code>client.lan</code>).
        </p>

        <h3 style="margin-top:12px;">Mode avancé (DynDNS)</h3>
        <p>
          Le mode avancé sert uniquement si vous voulez un <b>nom de domaine public</b>
          qui fonctionne même si l’adresse IP Internet change.
        </p>

        <p>
          Il nécessite un <b>service externe</b> (comme DynDNS, No-IP, DuckDNS)
          et un logiciel spécial installé sur la box.
        </p>

        <p class="help-text">
          Si ce service n’est pas installé, le mode avancé reste désactivé
        </p>
      </div>
    </section>

  </main>
</div>

</body>
</html>
