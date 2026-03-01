<?php
require 'config.php';

$msg_success = '';
$msg_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $reply = trim($_POST['reply'] ?? '');

    if ($id <= 0) {
        $msg_error = "ID invalide.";
    } elseif ($reply === '') {
        $msg_error = "La réponse ne peut pas être vide.";
    } else {
        try {
            $sql = "UPDATE forum_messages
                    SET admin_reply = :r, replied_at = NOW()
                    WHERE id = :id";
            $st = $db->prepare($sql);
            $st->execute([':r' => $reply, ':id' => $id]);
            $msg_success = "Réponse envoyée ";
        } catch (PDOException $e) {
            $msg_error = "Erreur SQL : " . $e->getMessage();
        }
    }
}

// Charger tous les messages
$messages = [];
try {
    $sql = "SELECT id, client_name, client_email, subject, message, created_at, admin_reply, replied_at
            FROM forum_messages
            ORDER BY created_at DESC";
    $messages = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erreur SQL : " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Admin – Messages</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="page">
  <header class="topbar">
    <div class="logo">Ma Box</div>
    <nav class="topnav">
      <a href="index.php">Accueil</a>
      <a href="forum.php">Contactez-nous</a>
      <a href="admin_ips.php" class="active">Admin</a>
    </nav>
  </header>

  <main class="main">
    <h1 class="page-title">Admin – Messages reçus</h1>

    <?php if ($msg_error): ?>
      <div class="alert alert-error"><?php echo htmlspecialchars($msg_error); ?></div>
    <?php elseif ($msg_success): ?>
      <div class="alert alert-success"><?php echo htmlspecialchars($msg_success); ?></div>
    <?php endif; ?>

    <?php if (empty($messages)): ?>
      <div class="card"><p>Aucun message.</p></div>
    <?php else: ?>
      <?php foreach ($messages as $m): ?>
        <section class="section-card">
          <div class="card">
            <h2><?php echo htmlspecialchars($m['subject']); ?></h2>
            <p class="help-text">Reçu le : <b><?php echo htmlspecialchars($m['created_at']); ?></b></p>

            <p>
              <b>Client :</b> <?php echo htmlspecialchars($m['client_name']); ?><br>
              <b>Email :</b> <?php echo htmlspecialchars($m['client_email']); ?>
            </p>

            <p style="white-space: pre-wrap;"><b>Message :</b><br><?php echo htmlspecialchars($m['message']); ?></p>

            <?php if (!empty($m['admin_reply'])): ?>
              <p style="white-space: pre-wrap;"><b>Réponse déjà envoyée :</b><br><?php echo htmlspecialchars($m['admin_reply']); ?></p>
              <p class="help-text">Répondu le : <b><?php echo htmlspecialchars($m['replied_at']); ?></b></p>
            <?php endif; ?>

            <hr style="border:0; border-top:1px solid #e5e7eb; margin:12px 0;">

            <form method="post" class="form-grid">
              <input type="hidden" name="id" value="<?php echo (int)$m['id']; ?>">

              <div class="form-row">
                <label for="reply_<?php echo (int)$m['id']; ?>">Réponse admin</label>
                <textarea id="reply_<?php echo (int)$m['id']; ?>" name="reply" rows="4"
                          placeholder="Écrivez la réponse"></textarea>
              </div>

              <div class="form-actions">
                <button class="btn-primary" type="submit">Envoyer la réponse</button>
              </div>
            </form>

          </div>
        </section>
      <?php endforeach; ?>
    <?php endif; ?>

  </main>
</div>

</body>
</html>
