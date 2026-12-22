<?php
return [
    'host' => 'smtp.gmail.com',                 // Ej. 'smtp.gmail.com'. Vacío = correo sin configurar.
    'port' => 587,
    'encryption' => 'tls',        // 'tls' (STARTTLS, puerto 587), 'ssl' (puerto 465) o 'none'.
    'username' => 'activosti3@gmail.com',             // Normalmente tu correo completo.
    'password' => 'gohjoqvnmzuofddl',
    'from_email' => 'activosti3@gmail.com',           // Remitente. Ej. 'tareas@tuempresa.cl'
    'from_name' => 'Reporte de Tareas',
    'app_url' => 'http://localhost', // Dirección base para los enlaces del correo (sin la ruta /AdminOficina/public).
    'verify_peer' => true,        // Verifica el certificado del servidor. Pon false solo si tu servidor usa un certificado propio.
    'timeout' => 20,
];
