<?php
// Variáveis opcionais definidas na página ANTES de incluir este arquivo:
//   $titulo    - título da aba
//   $bodyClass - classe extra no <body>
//   $particles - true para exibir o fundo tsParticles
//   $cssExtra  - array de arquivos .css extras (dentro de css/)
require_once __DIR__ . '/init.php';
$titulo    = $titulo    ?? 'CondoLink';
$bodyClass = $bodyClass ?? '';
$particles = $particles ?? false;
$cssExtra  = $cssExtra  ?? [];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0D2E63">
    <title><?= e($titulo) ?> | CondoLink</title>
<<<<<<< HEAD
<?php
// Favicon: caminho absoluto a partir da raiz do site, calculado pela pasta real do projeto
// (funciona em qualquer página, mesmo em subpastas, e não depende do APP_URL estar correto).
$raizProjeto = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
$raizServidor = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$baseIcones = 'img/';   // plano B: relativo
if ($raizServidor !== '' && stripos($raizProjeto, $raizServidor) === 0) {
    $baseIcones = rtrim(substr($raizProjeto, strlen($raizServidor)), '/') . '/img/';
}
$versaoIcone = is_file(__DIR__ . '/../img/favicon.png') ? filemtime(__DIR__ . '/../img/favicon.png') : 1;
?>
    <link rel="icon" type="image/png" sizes="32x32" href="<?= e($baseIcones) ?>favicon-32.png?v=<?= $versaoIcone ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e($baseIcones) ?>favicon.png?v=<?= $versaoIcone ?>">
    <link rel="shortcut icon" href="<?= e($baseIcones) ?>favicon.ico?v=<?= $versaoIcone ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e($baseIcones) ?>apple-touch-icon.png?v=<?= $versaoIcone ?>">
=======
>>>>>>> 7bf5f1984a64fb223b5e9cf3eec82a059bd7f5e3
    <link rel="stylesheet" href="css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
    <link rel="stylesheet" href="css/app.css?v=<?= filemtime(__DIR__ . '/../css/app.css') ?>">
<?php foreach ($cssExtra as $arquivoCss): ?>
    <link rel="stylesheet" href="css/<?= e($arquivoCss) ?>">
<?php endforeach; ?>
</head>
<body<?= $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '' ?>>
<?php if ($particles): ?>
    <div id="tsparticles"></div>
<?php endif; ?>

<?php require __DIR__ . '/nav.php'; ?>

<?php $mensagens = flash_get(); if ($mensagens): ?>
<div class="flash-area" role="status" aria-live="polite">
<?php foreach ($mensagens as [$tipoMsg, $textoMsg]): ?>
    <div class="alerta alerta-<?= e($tipoMsg) ?>"><?= e($textoMsg) ?></div>
<?php endforeach; ?>
</div>
<?php endif; ?>
