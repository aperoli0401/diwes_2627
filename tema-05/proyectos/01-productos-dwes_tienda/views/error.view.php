<!doctype html>
<html lang="es">

<head>
    <?php require_once __DIR__ . '/layouts/head.layout.php'; ?>
    <title>Error</title>
</head>

<body>
    <div class="container mt-3">
        <?php require_once __DIR__ . '/partials/header.partial.php'; ?>
        <?php require_once __DIR__ . '/partials/error.partial.php'; ?>
        <a class="btn-solid theme-primary" href="index.php" role="button">Volver al listado</a>
        <?php require_once __DIR__ . '/partials/footer.partial.php'; ?>
        <?php require_once __DIR__ . '/layouts/js_bootstrap.php'; ?>
    </div>
</body>

</html>
