<?php
// includes/header.php
$current = basename($_SERVER['PHP_SELF']);
$sections = [
    'index.php'              => ['icon' => '📊', 'label' => 'Tableau de bord'],
    'auteurs/index.php'      => ['icon' => '✍️',  'label' => 'Auteurs'],
    'livres/index.php'       => ['icon' => '📚', 'label' => 'Livres'],
    'abonnes/index.php'      => ['icon' => '👤', 'label' => 'Abonnés'],
    'emprunts/index.php'     => ['icon' => '🔄', 'label' => 'Emprunts'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioTech — <?= $pageTitle ?? 'Gestion' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/', 1) - 1) ?>assets/css/style.css">
</head>
<body>

<nav class="sidebar">
    <div class="sidebar-brand">
        <span class="brand-icon">📖</span>
        <div>
            <div class="brand-name">BiblioTech</div>
            <div class="brand-sub">Gestion Bibliothèque</div>
        </div>
    </div>
    <ul class="nav-links">
        <?php
        $root = str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/', 1) - 1);
        foreach ($sections as $path => $info): ?>
        <li>
            <a href="<?= $root . $path ?>"
               class="nav-link <?= (strpos($_SERVER['PHP_SELF'], str_replace('index.php','', $path)) !== false) ? 'active' : '' ?>">
                <span class="nav-icon"><?= $info['icon'] ?></span>
                <span><?= $info['label'] ?></span>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>
    <div class="sidebar-footer">Université © 2025</div>
</nav>

<main class="main-content">
    <div class="top-bar">
        <h1 class="page-title"><?= $pageTitle ?? '' ?></h1>
    </div>
    <div class="content-area">
