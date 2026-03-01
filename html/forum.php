<?php
require 'config.php'; // $db PDO

$msg_success = '';
$msg_error   = '';

// Form fields
$name = '';
$email = '';
$subject = '';
$message = '';

// Pour “Mes messages”
$lookup_email = '';
$my_messages = [];

function load_messages_by_email(PDO $db, string $email): array {
    $sql = "SELECT id, client_name, client_email, subject, message, created_at, admin_reply, replied_at
            FROM forum_messages
            WHERE client_email = :email
            ORDER BY created_at DESC";
    $st = $db->prepare($sql);
    $st->execute([':email' => $email]);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_type = $_POST['form_type'] ?? '';

    //  ENVOI MESSAGE 
    if ($form_type === 'send_message') {
        $name    = trim($_POST['name'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if ($name === '' || $email === '' || $subject === '' || $message === '') {
            $msg_error = "Tous les champs sont obligatoires.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $msg_error = "Adresse email invalide.";
        } else {
            try {
                $sql = "INSERT INTO forum_messages (client_name, client_email, subject, message)
                        VALUES (:n, :e, :s, :m)";
                $st = $db->prepare($sql);
                $st->execute([
                    ':n' => $name,
                    ':e' => $email,
                    ':s' => $subject,
                    ':m' => $message
                ]);

                $msg_success = "Message envoyé ";
                $msg_error = '';

                // on affiche direct “Mes messages” pour cet email
                $lookup_email = $email;
                $my_messages = load_messages_by_email($db, $lookup_email);

                // reset form
                $name = $subject = $message = '';
                // on garde email pour confort
            } catch (PDOException $ex) {
                $msg_error = "Erreur SQL : " . $ex->getMessage();
            }
        }
    }

    //  CONSULTER “MES MESSAGES” 
    if ($form_type === 'lookup') {
        $lookup_email = trim($_POST['lookup_email'] ?? '');
        if ($lookup_email === '') {
            $msg_error = "Entre ton email pour afficher tes messages.";
        } elseif (!filter_var($lookup_email, FILTER_VALIDATE_EMAIL)) {
            $msg_error = "Email invalide.";
        } else {
            $msg_error = '';
            $my_messages = load_messages_by_email($db, $lookup_email);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Contactez-nous – Ma Box</title>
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
      <a href="forum.php" class="active">Contactez-nous</a>
    </nav>
  </header>

  <main class="main">
    <h1 class="page-title">Contactez-nous</h1>
    <p class="page-subtitle">
      Envoyer un message à l’administrateur de la box.
    </p>

    <?php if ($msg_error): ?>
      <div class="alert alert-error"><?php echo htmlspecialchars($msg_error); ?></div>
    <?php elseif ($msg_success): ?>
      <div class="alert alert-success"><?php echo htmlspecialchars($msg_success); ?></div>
    <?php endif; ?>

    <!--  FORMULAIRE ENVOI -->
    <section class="section-card">
      <div class="card">
        <h2>Nouveau message</h2>

        <form method="post" class="form-grid">
          <input type="hidden" name="form_type" value="send_message">

          <div class="form-row">
            <label for="name">Nom</label>
            <input id="name" name="name" type="text" required
                   value="<?php echo htmlspecialchars($name); ?>">
          </div>

          <div class="form-row">
            <label for="email">Adresse mail</label>
            <input id="email" name="email" type="text" required
                   value="<?php echo htmlspecialchars($email); ?>"
                   placeholder="ex: client@mail.com">
          </div>

          <div class="form-row">
            <label for="subject">Sujet</label>
            <input id="subject" name="subject" type="text" required
                   value="<?php echo htmlspecialchars($subject); ?>">
          </div>

          <div class="form-row">
            <label for="message">Message</label>
            <textarea id="message" name="message" rows="6" required><?php echo htmlspecialchars($message); ?></textarea>
          </div>

          <div class="form-actions">
            <button type="submit" class="btn-primary">Envoyer</button>
          </div>
        </form>
      </div>
    </section>

    <!--  MES MESSAGES  -->
    <section class="section-card">
      <div class="card">
        <h2>Mes messages & réponses</h2>
        <p class="help-text">
          Entre ton email pour afficher uniquement tes messages (et les réponses admin).
        </p>

        <form method="post" class="form-grid" style="margin-bottom: 10px;">
          <input type="hidden" name="form_type" value="lookup">

          <div class="form-row">
            <label for="lookup_email">Ton email</label>
            <input id="lookup_email" name="lookup_email" type="text" required
                   value="<?php echo htmlspecialchars($lookup_email); ?>"
                   placeholder="ex: client@mail.com">
          </div>

          <div class="form-actions">
            <button type="submit" class="btn-primary">Afficher</button>
          </div>
        </form>

        <?php if ($lookup_email !== ''): ?>
          <?php if (empty($my_messages)): ?>
            <p>Aucun message trouvé pour <b><?php echo htmlspecialchars($lookup_email); ?></b>.</p>
          <?php else: ?>
            <?php foreach ($my_messages as $m): ?>
              <div style="border:1px solid #e5e7eb; border-radius:12px; padding:12px; margin:10px 0;">
                <p class="help-text">
                  Envoyé le : <b><?php echo htmlspecialchars($m['created_at']); ?></b>
                </p>
                <p><b>Sujet :</b> <?php echo htmlspecialchars($m['subject']); ?></p>
                <p><b>Ton message :</b><br><?php echo htmlspecialchars($m['message']); ?></p>

                <?php if (!empty($m['admin_reply'])): ?>
                  <p style=" margin-top:10px;">
                    <b>Réponse admin :</b><br><?php echo htmlspecialchars($m['admin_reply']); ?>
                  </p>
                  <p class="help-text">Répondu le : <b><?php echo htmlspecialchars($m['replied_at']); ?></b></p>
                <?php else: ?>
                  <p class="help-text"><i>Pas encore de réponse admin.</i></p>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        <?php endif; ?>

      </div>
    </section>

  </main>
</div>

</body>
</html>
