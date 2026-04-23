
<!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Kore Prime</title>
        <link rel="stylesheet" href="/KorePrime/css/index.css?v=5">
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
        <link rel="icon" href="/KorePrime/uploads/logo_empresa.jpg">

    </head>

    <body>

        <!-- HEADER -->

                <?php
                $activeMenu = 'inicio';
                require_once __DIR__ . '/includes/public_header.php';
                ?>

<!-- HERO -->
<section class="hero">

<img src="./uploads/fondo-login.png" class="hero-img" alt="fondo">

<div class="overlay"></div>

<div class="hero-content">
    <h1>Define tu estilo<br><span>con cada paso</span></h1>
    <p>Diseño, comodidad y calidad en una sola colección</p>
    <a href="/KorePrime/public/catalogo.php" class="btn">Ver catálogo →</a>
</div>

</section>

<!-- FEATURES -->
<section class="features">
<div>🚚 Envíos a todo el país</div>
<div>✔ Calidad garantizada</div>
<div>💳 Pagos seguros</div>
</section>

<!-- PRODUCTOS -->
<section class="productos">

<h2>Nuestra colección</h2>

<div class="cards">

    <div class="card">
        <img src="./uploads/campus-negra.jpg">
        <h3>Campus Negra</h3>
        <p>$60.000</p>
        <button>Ver producto</button>
    </div>

    <div class="card">
        <img src="./uploads/puma-suede-blanca.jpg">
        <h3>Puma Suede Blanca</h3>
        <p>$60.000</p>
        <button>Ver producto</button>
    </div>

    <div class="card">
        <img src="./uploads/reebok-blanca.jpg">
        <h3>Reebok Blanca</h3>
        <p>$60.000</p>
        <button>Ver producto</button>
    </div>

</div>

</section>

<?php require_once __DIR__ . '/includes/public_footer.php'; ?>
<?php require_once __DIR__ . '/includes/public_menu_script.php'; ?>

</body>
</html>