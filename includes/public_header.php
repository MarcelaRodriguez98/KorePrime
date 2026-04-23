<?php
$activeMenu = $activeMenu ?? '';
$menuItems = [
    'inicio' => ['label' => 'Inicio', 'href' => '/KorePrime/index.php'],
    'catalogo' => ['label' => 'Catalogo', 'href' => '/KorePrime/public/catalogo.php'],
    'quienes' => ['label' => 'Quienes somos', 'href' => '/KorePrime/public/quienes_somos.php'],
    'registro' => ['label' => 'Registrate', 'href' => '/KorePrime/public/registro.php'],
    'login' => ['label' => 'Ingresar', 'href' => '/KorePrime/public/login.php'],
];
?>
<header class="header">
    <a href="/KorePrime/index.php" class="logo">Kore<span>Prime</span></a>

    <nav class="menu">
        <?php foreach ($menuItems as $key => $item): ?>
            <a
                href="<?= htmlspecialchars($item['href']); ?>"
                class="<?= $activeMenu === $key ? 'active' : ''; ?>"
            >
                <?= htmlspecialchars($item['label']); ?>
            </a>
        <?php endforeach; ?>
    </nav>
</header>
