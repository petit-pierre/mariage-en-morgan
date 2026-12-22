<?php
function publicImageUrl($storedPath)
{
    if (!is_string($storedPath) || $storedPath === '') {
        return '';
    }

    if (preg_match('/^https?:\/\//i', $storedPath) === 1) {
        return $storedPath;
    }

    $projectRoot = realpath(dirname(__DIR__));
    $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $basePath = '';

    if ($projectRoot !== false && $documentRoot !== false) {
        $projectRoot = rtrim(str_replace('\\', '/', $projectRoot), '/');
        $documentRoot = rtrim(str_replace('\\', '/', $documentRoot), '/');
        $prefix = $documentRoot . '/';

        if (stripos($projectRoot, $prefix) === 0) {
            $basePath = '/' . substr($projectRoot, strlen($prefix));
        } elseif (strcasecmp($projectRoot, $documentRoot) !== 0) {
            $basePath = '';
        }
    }

    return $basePath . '/' . ltrim(str_replace('\\', '/', $storedPath), '/');
}

function storeUploadedImage($file, $relativeDirectory)
{
    $allowedDirectories = ['images/slider', 'images/images_voiture'];
    if (!in_array($relativeDirectory, $allowedDirectories, true)) {
        throw new RuntimeException('Dossier de destination invalide.');
    }

    if (!is_array($file) || !isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        $uploadError = is_array($file) && isset($file['error']) ? $file['error'] : UPLOAD_ERR_NO_FILE;
        if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
            throw new RuntimeException('Le fichier dépasse la taille autorisée.');
        }
        throw new RuntimeException('Sélectionne une image valide.');
    }

    $temporaryPath = $file['tmp_name'] ?? '';
    if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
        throw new RuntimeException('Le fichier envoyé est invalide.');
    }

    $fileSize = filesize($temporaryPath);
    if ($fileSize === false || $fileSize > 8 * 1024 * 1024) {
        throw new RuntimeException('L’image ne doit pas dépasser 8 Mo.');
    }

    if (!class_exists('finfo')) {
        throw new RuntimeException('La validation des images est indisponible sur ce serveur.');
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($temporaryPath);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($extensions[$mimeType]) || getimagesize($temporaryPath) === false) {
        throw new RuntimeException('Formats acceptés : JPEG, PNG ou WebP.');
    }

    $projectRoot = realpath(dirname(__DIR__));
    if ($projectRoot === false) {
        throw new RuntimeException('Le dossier du site est indisponible.');
    }

    $directoryPath = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDirectory);
    $destinationDirectory = realpath($directoryPath);
    if ($destinationDirectory === false || !is_writable($destinationDirectory)) {
        throw new RuntimeException('Le dossier de destination des images est indisponible.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
    $destinationPath = $destinationDirectory . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($temporaryPath, $destinationPath)) {
        throw new RuntimeException('Impossible d’enregistrer l’image sur le serveur.');
    }

    return [
        'database_path' => $relativeDirectory . '/' . $filename,
        'absolute_path' => $destinationPath,
    ];
}
