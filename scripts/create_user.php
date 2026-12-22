<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function readPrompt($label)
{
    fwrite(STDOUT, $label);
    $input = fgets(STDIN);

    if ($input === false) {
        fwrite(STDERR, 'Lecture interrompue.' . PHP_EOL);
        exit(1);
    }

    return rtrim($input, "\r\n");
}

$login = trim(readPrompt('Identifiant : '));
$password = readPrompt('Mot de passe : ');
$confirmation = readPrompt('Confirme le mot de passe : ');

if ($login === '' || $password === '') {
    fwrite(STDERR, 'L’identifiant et le mot de passe sont obligatoires.' . PHP_EOL);
    exit(1);
}

if ($password !== $confirmation) {
    fwrite(STDERR, 'Les mots de passe ne correspondent pas.' . PHP_EOL);
    exit(1);
}

$pdo = require __DIR__ . '/../includes/database.php';
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

try {
    $statement = $pdo->prepare(
        'INSERT INTO users (login, password_hash) VALUES (:login, :password_hash)'
    );
    $statement->execute([
        'login' => $login,
        'password_hash' => $passwordHash,
    ]);
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        fwrite(STDERR, 'Cet identifiant existe déjà.' . PHP_EOL);
        exit(1);
    }

    error_log('User creation failed: ' . $exception->getMessage());
    fwrite(STDERR, 'Impossible de créer le compte.' . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, 'Compte créé avec succès.' . PHP_EOL);
