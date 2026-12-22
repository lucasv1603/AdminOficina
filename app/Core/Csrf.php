<?php
declare(strict_types=1);
class Csrf { public static function token(): string {if(empty($_SESSION['_csrf'])) $_SESSION['_csrf']=bin2hex(random_bytes(32)); return $_SESSION['_csrf'];} public static function validate(): void {$t=$_POST['_csrf']??''; if(!is_string($t)||!hash_equals($_SESSION['_csrf']??'',$t)){http_response_code(419);exit('Formulario expirado. Recarga e inténtalo nuevamente.');}}}
