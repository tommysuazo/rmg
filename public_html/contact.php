<?php

use PHPMailer\PHPMailer\PHPMailer;

header('Content-Type: application/json; charset=utf-8');

ini_set('display_errors', '0');

function response(int $status, bool $success, string $message): void
{
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message,
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    response(405, false, 'Método no permitido.');
}

$fields = [
    'nombre' => 150,
    'email' => 254,
    'telefono' => 30,
    'servicio' => 150,
    'descripcion' => 5000,
];

$data = [];

foreach ($fields as $field => $maxLength) {
    $value = $_POST[$field] ?? '';

    if (!is_string($value)) {
        response(422, false, 'Datos inválidos.');
    }

    $value = trim($value);

    if ($value === '' || strlen($value) > $maxLength) {
        response(422, false, 'Verifique los campos del formulario.');
    }

    $data[$field] = $value;
}

if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    response(422, false, 'Correo electrónico inválido.');
}

try {
    require __DIR__ . '/../vendor/autoload.php';

    $config = require __DIR__ . '/../config.php';

    $mail = new PHPMailer(true);

    // Configuración SMTP
    $mail->isSMTP();
    $mail->Host = $config['smtp']['host'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['smtp']['username'];
    $mail->Password = $config['smtp']['password'];
    $mail->SMTPSecure = $config['smtp']['encryption'];
    $mail->Port = $config['smtp']['port'];
    $mail->CharSet = 'UTF-8';
    $mail->Timeout = 15;

    // Remitente y destinatario
    $mail->setFrom(
        $config['mail']['from'],
        $config['mail']['from_name']
    );

    $mail->addAddress($config['mail']['to']);

    $mail->addReplyTo(
        $data['email'],
        $data['nombre']
    );

    // Contenido del correo
    $mail->isHTML(false);
    $mail->Subject = 'Nueva solicitud de proyecto | RMG';

    $mail->Body = "
Nueva solicitud desde el sitio web de Robles Magnova Group.

Nombre: {$data['nombre']}
Correo: {$data['email']}
Teléfono: {$data['telefono']}
Servicio: {$data['servicio']}

Descripción del proyecto:

{$data['descripcion']}

----------------------------------------
Enviado desde roblesmagnova.com
";

    $mail->send();

    response(
        200,
        true,
        '¡Solicitud recibida correctamente! Nos pondremos en contacto a la brevedad.'
    );

} catch (\Throwable $e) {
    error_log('Error de contacto RMG: ' . $e->getMessage());

    response(
        500,
        false,
        'No se pudo enviar la solicitud. Intente nuevamente.'
    );
}
