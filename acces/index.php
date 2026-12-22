<?php
require __DIR__ . '/../includes/session.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = null;
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        http_response_code(400);
        $error = 'Le formulaire a expiré. Recharge la page et réessaie.';
    } else {
        $submittedLogin = $_POST['login'] ?? '';
        $submittedPassword = $_POST['password'] ?? '';
        $login = is_string($submittedLogin) ? trim($submittedLogin) : '';
        $password = is_string($submittedPassword) ? $submittedPassword : '';

        if ($login === '' || $password === '') {
            $error = 'Identifiant ou mot de passe incorrect.';
        } else {
            $pdo = require __DIR__ . '/../includes/database.php';

            try {
                $statement = $pdo->prepare(
                    'SELECT id, login, password_hash FROM users WHERE login = :login LIMIT 1'
                );
                $statement->execute(['login' => $login]);
                $user = $statement->fetch();
            } catch (PDOException $exception) {
                error_log('User authentication query failed: ' . $exception->getMessage());
                http_response_code(500);
                $error = 'Une erreur est survenue. Réessaie plus tard.';
            }

            if (isset($user) && $user !== false && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['user_login'] = $user['login'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: ../index.php');
                exit;
            }

            if ($error === null) {
                $error = 'Identifiant ou mot de passe incorrect.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <title>Connexion</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="theme-color" content="#000000" />


	<meta name="language" content="fr-FR">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Raleway:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
    <link rel="icon" type="image/png" href="../logos/car.png">
  </head>

  <body>
    <h2>Connexion Mariage en morgan</h2>
    <form class="connexion" method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <label for="login">Identifiant :</label>
        <input type="text" id="login" name="login" autocomplete="username" required value="<?= htmlspecialchars($login, ENT_QUOTES, 'UTF-8') ?>">
        <label for="password">mot de passe:</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>
        <button class="enter" type="submit">entrer</button>
        <?php if ($error !== null): ?>
          <p class="logError" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
    </form>

  </body>
</html>
