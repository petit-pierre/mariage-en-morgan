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

$error = null;
$uploadedImage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        http_response_code(403);
        exit('Requête invalide.');
    }

    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'create') {
            $altText = is_string($_POST['alt_text'] ?? null) ? trim($_POST['alt_text']) : '';
            $characterCount = preg_match_all('/./us', $altText);
            if ($altText === '' || $characterCount === false || $characterCount > 255) {
                throw new RuntimeException('Le texte alternatif doit contenir entre 1 et 255 caractères.');
            }

            $uploadedImage = storeUploadedImage($_FILES['image'] ?? [], 'images/slider');
            $pdo->beginTransaction();
            $slideRows = $pdo->query('SELECT id, position FROM slider ORDER BY position FOR UPDATE')->fetchAll();
            if (count($slideRows) >= 9) {
                throw new RuntimeException('Le slider ne peut pas contenir plus de 9 images.');
            }

            $lastSlide = $slideRows === [] ? null : $slideRows[count($slideRows) - 1];
            $position = $lastSlide === null ? 1 : (int) $lastSlide['position'] + 1;
            if ($position > 9) {
                throw new RuntimeException('Aucun emplacement libre dans le slider.');
            }

            $statement = $pdo->prepare(
                'INSERT INTO slider (image_path, alt_text, position) VALUES (:image_path, :alt_text, :position)'
            );
            $statement->execute([
                'image_path' => $uploadedImage['database_path'],
                'alt_text' => $altText,
                'position' => $position,
            ]);
            $pdo->commit();
        } elseif ($action === 'delete') {
            $slideId = filter_var($_POST['slide_id'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);
            if ($slideId === false) {
                throw new RuntimeException('Image de slider introuvable.');
            }

            $pdo->beginTransaction();
            $slideRows = $pdo->query('SELECT id, image_path, position FROM slider ORDER BY position FOR UPDATE')->fetchAll();
            if (count($slideRows) <= 3) {
                throw new RuntimeException('Le slider doit conserver au moins 3 images.');
            }

            $position = null;
            $deletedImagePath = null;
            foreach ($slideRows as $slideRow) {
                if ((int) $slideRow['id'] === $slideId) {
                    $position = (int) $slideRow['position'];
                    $deletedImagePath = $slideRow['image_path'];
                    break;
                }
            }
            if ($position === null) {
                throw new RuntimeException('Image de slider introuvable.');
            }

            $statement = $pdo->prepare('DELETE FROM slider WHERE id = :id');
            $statement->execute(['id' => $slideId]);
            $statement = $pdo->prepare('UPDATE slider SET position = position + 1000 WHERE position > :position');
            $statement->execute(['position' => $position]);
            $pdo->exec('UPDATE slider SET position = position - 1001 WHERE position > 1000');
            $pdo->commit();

            if (!is_string($deletedImagePath) || $deletedImagePath === '') {
                throw new RuntimeException('L’image a été supprimée de la base, mais son chemin de fichier est invalide.');
            }

            $statement = $pdo->prepare('SELECT 1 FROM slider WHERE image_path = :image_path LIMIT 1');
            $statement->execute(['image_path' => $deletedImagePath]);
            if ($statement->fetchColumn() !== false) {
                throw new RuntimeException('L’image a été supprimée de la base, mais son fichier est encore utilisé par une autre image du slider.');
            }

            $relativeImagePath = preg_replace(
                '#^(?:\./|/)+#',
                '',
                str_replace('\\', '/', $deletedImagePath)
            );
            if (strpos($relativeImagePath, 'images/slider/') !== 0) {
                throw new RuntimeException('L’image a été supprimée de la base, mais son fichier n’est pas dans le dossier images/slider.');
            }

            $projectRoot = realpath(dirname(__DIR__));
            $sliderDirectory = $projectRoot === false
                ? false
                : realpath($projectRoot . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'slider');
            if ($projectRoot === false || $sliderDirectory === false) {
                throw new RuntimeException('Impossible de localiser le dossier des images du slider.');
            }

            $imagePath = $projectRoot . DIRECTORY_SEPARATOR
                . str_replace('/', DIRECTORY_SEPARATOR, $relativeImagePath);
            $resolvedImagePath = realpath($imagePath);
            $sliderDirectoryPrefix = rtrim($sliderDirectory, '\\/') . DIRECTORY_SEPARATOR;
            if (
                $resolvedImagePath === false
                || strpos($resolvedImagePath, $sliderDirectoryPrefix) !== 0
                || !is_file($resolvedImagePath)
            ) {
                throw new RuntimeException('L’image a été supprimée de la base, mais son fichier est introuvable dans images/slider.');
            }
            if (!unlink($imagePath)) {
                throw new RuntimeException('L’image a été supprimée de la base, mais son fichier n’a pas pu être supprimé.');
            }
        } elseif ($action === 'move') {
            $slideId = filter_var($_POST['slide_id'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);
            $direction = $_POST['direction'] ?? '';
            if ($slideId === false || !in_array($direction, ['left', 'right'], true)) {
                throw new RuntimeException('Déplacement invalide.');
            }

            $pdo->beginTransaction();
            $slideRows = $pdo->query('SELECT id, position FROM slider ORDER BY position FOR UPDATE')->fetchAll();
            $currentIndex = null;
            foreach ($slideRows as $index => $slideRow) {
                if ((int) $slideRow['id'] === $slideId) {
                    $currentIndex = $index;
                    break;
                }
            }
            if ($currentIndex === null) {
                throw new RuntimeException('Image de slider introuvable.');
            }

            $neighborIndex = $direction === 'left' ? $currentIndex - 1 : $currentIndex + 1;
            if (!isset($slideRows[$neighborIndex])) {
                throw new RuntimeException('Déplacement hors des limites du slider.');
            }

            $currentPosition = (int) $slideRows[$currentIndex]['position'];
            $neighborPosition = (int) $slideRows[$neighborIndex]['position'];
            $temporaryPosition = (int) $pdo->query('SELECT COALESCE(MAX(position), 0) + 1 FROM slider')->fetchColumn();

            $statement = $pdo->prepare('UPDATE slider SET position = :position WHERE id = :id');
            $statement->execute(['position' => $temporaryPosition, 'id' => $slideId]);
            $statement->execute([
                'position' => $currentPosition,
                'id' => (int) $slideRows[$neighborIndex]['id'],
            ]);
            $statement->execute(['position' => $neighborPosition, 'id' => $slideId]);
            $pdo->commit();
        } else {
            throw new RuntimeException('Action inconnue.');
        }

        header('Location: index.php');
        exit;
    } catch (RuntimeException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($uploadedImage !== null && is_file($uploadedImage['absolute_path']) && !unlink($uploadedImage['absolute_path'])) {
            error_log('Unable to remove an unreferenced uploaded slider image.');
        }
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($uploadedImage !== null && is_file($uploadedImage['absolute_path']) && !unlink($uploadedImage['absolute_path'])) {
            error_log('Unable to remove an unreferenced uploaded slider image.');
        }
        error_log('Slider update failed: ' . $exception->getMessage());
        http_response_code(500);
        $error = 'Impossible de mettre à jour le slider.';
    }
}

try {
    $slideImages = $pdo->query(
        'SELECT id, image_path, alt_text, position FROM slider ORDER BY position'
    )->fetchAll();
} catch (PDOException $exception) {
    error_log('Slider lookup failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Impossible de charger le slider.');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <title>Édition du slider</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Raleway:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="./style.css">
</head>
<body class="sliderEdit">
    <div class="headerSlide">
        <a href="../index.php"><img src="../logos/home.png" alt="Accueil"></a>
        <h2>Édition du slider</h2>
        <span></span>
    </div>

    <?php if ($error !== null): ?>
        <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if (count($slideImages) < 9): ?>
        <form class="uploadForm" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="create">
            <label for="image">Ajouter une image au slider (JPEG, PNG ou WebP, 8 Mo maximum)</label>
            <input id="image" class="upload" type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
            <label for="alt_text">Texte alternatif</label>
            <input id="alt_text" type="text" name="alt_text" maxlength="255" required>
            <button type="submit">Ajouter</button>
        </form>
    <?php endif; ?>

    <div class="collection">
        <?php foreach ($slideImages as $index => $slide): ?>
            <div class="item">
                <img class="slidePreview" src="<?= htmlspecialchars(publicImageUrl($slide['image_path']), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($slide['alt_text'], ENT_QUOTES, 'UTF-8') ?>">

                <?php if ($index > 0): ?>
                    <form class="slideAction" method="post">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="move">
                        <input type="hidden" name="slide_id" value="<?= (int) $slide['id'] ?>">
                        <input type="hidden" name="direction" value="left">
                        <button class="iconButton" type="submit" aria-label="Déplacer vers la gauche">
                            <img class="arrow_left" src="../logos/arrow_left.png" alt="">
                        </button>
                    </form>
                <?php endif; ?>

                <?php if ($index < count($slideImages) - 1): ?>
                    <form class="slideAction" method="post">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="move">
                        <input type="hidden" name="slide_id" value="<?= (int) $slide['id'] ?>">
                        <input type="hidden" name="direction" value="right">
                        <button class="iconButton" type="submit" aria-label="Déplacer vers la droite">
                            <img class="arrow_right" src="../logos/arrow_right.png" alt="">
                        </button>
                    </form>
                <?php endif; ?>

                <?php if (count($slideImages) > 3): ?>
                    <form class="slideAction" method="post">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="slide_id" value="<?= (int) $slide['id'] ?>">
                        <button class="iconButton" type="submit" aria-label="Supprimer cette image">
                            <img class="trash" src="../logos/trash.png" alt="">
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
