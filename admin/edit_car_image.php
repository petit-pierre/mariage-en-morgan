<?php
require __DIR__ . '/../includes/session.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../acces/index.php');
    exit;
}

header('Cache-Control: no-store, private');
require __DIR__ . '/../includes/media.php';
$pdo = require __DIR__ . '/../includes/database.php';

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$positionInput = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['position'] ?? null)
    : ($_GET['position'] ?? null);
$position = filter_var($positionInput, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 14],
]);

if ($position === false) {
    http_response_code(404);
    exit('Image introuvable.');
}

$error = null;
$uploadedImage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        http_response_code(403);
        exit('Requête invalide.');
    }

    try {
        $pdo->beginTransaction();
        $statement = $pdo->prepare(
            'SELECT image_path FROM images_voiture WHERE position = :position FOR UPDATE'
        );
        $statement->execute(['position' => $position]);
        $image = $statement->fetch();
        if ($image === false) {
            throw new RuntimeException('L’image sélectionnée n’existe plus.');
        }
        $oldImagePath = $image['image_path'];

        $uploadedImage = storeUploadedImage($_FILES['image'] ?? [], 'images/images_voiture');
        $statement = $pdo->prepare(
            'UPDATE images_voiture SET image_path = :image_path WHERE position = :position'
        );
        $statement->execute([
            'image_path' => $uploadedImage['database_path'],
            'position' => $position,
        ]);

        if ($statement->rowCount() !== 1) {
            throw new RuntimeException('L’image sélectionnée n’existe plus.');
        }

        $removeOldImage = false;
        if (is_string($oldImagePath) && $oldImagePath !== $uploadedImage['database_path']) {
            $statement = $pdo->prepare(
                'SELECT 1 FROM images_voiture WHERE image_path = :image_path LIMIT 1'
            );
            $statement->execute(['image_path' => $oldImagePath]);
            $removeOldImage = $statement->fetchColumn() === false;
        }

        $pdo->commit();
        $uploadedImage = null;

        if ($removeOldImage) {
            $relativeImagePath = preg_replace(
                '#^(?:\./|/)+#',
                '',
                str_replace('\\', '/', $oldImagePath)
            );
            if (strpos($relativeImagePath, 'images/images_voiture/') === 0) {
                $projectRoot = realpath(dirname(__DIR__));
                $imageDirectory = $projectRoot === false
                    ? false
                    : realpath($projectRoot . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'images_voiture');
                if ($projectRoot === false || $imageDirectory === false) {
                    throw new RuntimeException('Impossible de localiser le dossier des images de la voiture.');
                }

                $oldImageFile = $projectRoot . DIRECTORY_SEPARATOR
                    . str_replace('/', DIRECTORY_SEPARATOR, $relativeImagePath);
                $resolvedOldImageFile = realpath($oldImageFile);
                $imageDirectoryPrefix = rtrim($imageDirectory, '\\/') . DIRECTORY_SEPARATOR;
                if (
                    $resolvedOldImageFile !== false
                    && strpos($resolvedOldImageFile, $imageDirectoryPrefix) === 0
                    && is_file($resolvedOldImageFile)
                    && !unlink($oldImageFile)
                ) {
                    throw new RuntimeException('La nouvelle image est enregistrée, mais l’ancienne n’a pas pu être supprimée.');
                }
            }
        }

        header('Location: ../index.php');
        exit;
    } catch (RuntimeException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($uploadedImage !== null && is_file($uploadedImage['absolute_path']) && !unlink($uploadedImage['absolute_path'])) {
            error_log('Unable to remove an unreferenced uploaded car image.');
        }
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($uploadedImage !== null && is_file($uploadedImage['absolute_path']) && !unlink($uploadedImage['absolute_path'])) {
            error_log('Unable to remove an unreferenced uploaded image.');
        }

        error_log('Car image update failed: ' . $exception->getMessage());
        http_response_code(500);
        $error = 'Impossible de mettre à jour l’image.';
    }
}

try {
    $statement = $pdo->prepare(
        'SELECT image_path, alt_text FROM images_voiture WHERE position = :position'
    );
    $statement->execute(['position' => $position]);
    $image = $statement->fetch();
} catch (PDOException $exception) {
    error_log('Car image lookup failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Impossible de charger l’image.');
}

if ($image === false) {
    http_response_code(404);
    exit('Image introuvable.');
}

$imageUrl = publicImageUrl($image['image_path']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Modifier une photo</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <main class="imageEditor">
        <h1>Modifier la photo <?= (int) $position ?></h1>
        <img class="imageEditorPreview" src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($image['alt_text'], ENT_QUOTES, 'UTF-8') ?>">
        <?php if ($error !== null): ?>
            <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="position" value="<?= (int) $position ?>">
            <label for="image">Nouvelle image (JPEG, PNG ou WebP, 8 Mo maximum)</label>
            <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
            <button type="submit">Enregistrer</button>
        </form>
        <a href="../index.php">Retour au site</a>
    </main>
</body>
</html>
