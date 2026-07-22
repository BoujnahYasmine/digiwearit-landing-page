<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/db.php';

function respond(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['success' => false, 'error' => 'Method not allowed']);
}

$allowedTypes = ['fournisseur', 'revendeur', 'client', 'autre'];
$allowedCategories = ['mode', 'lunettes', 'beaute', 'plusieurs'];

$fullName = trim($_POST['fname'] ?? '');
$email = trim($_POST['femail'] ?? '');
$profileType = trim($_POST['ftype'] ?? '');
$category = trim($_POST['fcat'] ?? '');
$message = trim($_POST['fmsg'] ?? '');

$errors = [];

if ($fullName === '' || mb_strlen($fullName) > 150) {
    $errors[] = 'Nom invalide.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
    $errors[] = 'Email invalide.';
}
if (!in_array($profileType, $allowedTypes, true)) {
    $errors[] = 'Profil invalide.';
}
if (!in_array($category, $allowedCategories, true)) {
    $errors[] = 'Catégorie invalide.';
}
if ($message === '' || mb_strlen($message) > 5000) {
    $errors[] = 'Message invalide.';
}

if ($errors) {
    respond(422, ['success' => false, 'error' => implode(' ', $errors)]);
}

try {
    $pdo = get_db();
    $stmt = $pdo->prepare(
        'INSERT INTO contact_submissions (full_name, email, profile_type, category, message)
         VALUES (:full_name, :email, :profile_type, :category, :message)'
    );
    $stmt->execute([
        'full_name'    => $fullName,
        'email'        => $email,
        'profile_type' => $profileType,
        'category'     => $category,
        'message'      => $message,
    ]);
} catch (Throwable $e) {
    respond(500, ['success' => false, 'error' => 'Erreur serveur, veuillez réessayer plus tard.']);
}

respond(200, ['success' => true]);
