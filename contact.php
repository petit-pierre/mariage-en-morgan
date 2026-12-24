<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: https://mariage-en-morgan.fr');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Réponse préflight CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Fonction pour valider une adresse email sans saut de ligne
function valider_email(string $email): bool
{
    if (preg_match('/[\r\n]/', $email)) {
        return false;
    }
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function valider_telephone(string $telephone): bool
{
    $numeroNormalise = preg_replace('/[\s().-]+/u', '', $telephone);
    return is_string($numeroNormalise)
        && preg_match('/^(?:0|\+33|0033)[1-9][0-9]{8}$/', $numeroNormalise) === 1;
}

// Nettoyage basique contre les injections d'en-têtes
function nettoyer_header(string $valeur): string
{
    return trim(str_replace(["\r", "\n"], '', $valeur));
}

// Vérifier la méthode HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'erreur' => 'Méthode HTTP non autorisée'
    ]);
    exit;
}

// Récupérer le JSON
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Vérifier que le JSON est valide
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'erreur' => 'JSON invalide'
    ]);
    exit;
}

$erreurs = [];

// Valider l'email
$email = $data['email'] ?? '';
if (!is_string($email)) {
    $erreurs['email'] = 'L\'email n\'est pas valide';
    $email = '';
} else {
    $email = trim($email);
    if ($email !== '' && !valider_email($email)) {
        $erreurs['email'] = 'L\'email n\'est pas valide';
    }
    $email = nettoyer_header($email);
}

// Le téléphone est facultatif
$telephone = '';
if (array_key_exists('telephone', $data)) {
    if (!is_string($data['telephone'])) {
        $erreurs['telephone'] = 'Le numéro de téléphone est invalide';
    } else {
        $telephone = nettoyer_header($data['telephone']);
    }
}

if ($telephone !== '' && !valider_telephone($telephone)) {
    $erreurs['telephone'] = 'Le numéro de téléphone n\'est pas valide';
}

if ($email === '' && $telephone === '') {
    $contactError = 'Renseignez au moins une adresse e-mail ou un numéro de téléphone.';
    $erreurs['email'] = $contactError;
    $erreurs['telephone'] = $contactError;
}

// Valider le message
$messageUtilisateur = $data['message'] ?? null;
if (!is_string($messageUtilisateur) || trim($messageUtilisateur) === '') {
    $erreurs['message'] = 'Le message ne peut pas être vide';
} else {
    $messageUtilisateur = trim($messageUtilisateur);
    if (mb_strlen($messageUtilisateur, 'UTF-8') < 10) {
        $erreurs['message'] = 'Le message doit contenir au moins 10 caractères';
    }
}

// Si des erreurs, retourner les erreurs
if (!empty($erreurs)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'erreurs' => array_values($erreurs),
        'field_errors' => $erreurs
    ]);
    exit;
}

// Configuration de l'envoi
$from = 'contact@mariage-en-morgan.fr';
$to = 'antoineaubree@gmail.com';
$subject = 'Site mariage en morgane';

$message = '';
if ($email !== '') {
    $message .= "Email de l'expéditeur : " . $email . "\n";
}
if ($telephone !== '') {
    $message .= "Téléphone de l'expéditeur : " . $telephone . "\n";
}
$message .= "\n" . $messageUtilisateur;

$domain = substr(strrchr($from, '@'), 1) ?: 'mariage-en-morgan.fr';
$messageId = sprintf('<%s.%s@%s>', time(), bin2hex(random_bytes(8)), $domain);

$headers = [
    'From: ' . $from,
    'Date: ' . date(DATE_RFC2822),
    'Message-ID: ' . $messageId,
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
];
if ($email !== '') {
    $headers[] = 'Reply-To: ' . $email;
}

$headersStr = implode("\r\n", $headers) . "\r\n";

// Alignement du Return-Path (enveloppe SMTP) sur le domaine du From
$additionalParams = '-f' . $from;
$email_sent = mail($to, $subject, $message, $headersStr, $additionalParams);

if ($email_sent) {
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Votre message a été envoyé avec succès'
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'erreur' => 'Erreur lors de l\'envoi de l\'email. Veuillez réessayer.'
    ]);
}
