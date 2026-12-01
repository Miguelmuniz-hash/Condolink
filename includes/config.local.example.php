<?php
// Copie este arquivo para includes/config.local.php e preencha. O config.local.php NÃO deve ser versionado.

// URL base do site, sem barra final (ex.: http://localhost/condolink). Vazio = detectar automaticamente.
define('APP_URL', 'http://localhost/condolink');

// 1 = grava os links de e-mail no log do PHP quando o SMTP não está configurado (útil no XAMPP).
define('APP_DEBUG', '1');

// E-mail de saída (Gmail + "senha de app" de 16 caracteres). Sem isso, nenhum e-mail é enviado.
define('SMTP_USER', 'seu-email@gmail.com');
define('SMTP_PASS', '');

// Opcional: contatos oficiais (já vêm configurados em includes/config.php).
// define('WHATSAPP_NUMERO', '5512992081058');
// define('INSTAGRAM_URL', 'https://www.instagram.com/condolink_/');
