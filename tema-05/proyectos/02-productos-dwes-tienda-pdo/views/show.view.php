<!doctype html>
<html lang="es">

<head>
    <?php require_once __DIR__ . '/layouts/head.layout.php'; ?>
    <title>Proyecto 5.2 - Mostrar Producto</title>
</head>

<body>
    <div class="container mt-3 mb-5 pb-5">

        <?php require_once __DIR__ . '/partials/header.partial.php'; ?>

        <main>
            <div class="content">
                <legend>Detalles del Producto</legend>

                <!-- Campos deshabilitados: solo lectura -->
                <div class="mb-3">
                    <label for="id" class="form-label">Id:</label>
                    <input type="text" class="form-control" id="id" value="<?= $producto->id ?>" disabled>
                </div>
                <div class="mb-3">
                    <label for="nombre" class="form-label">Nombre:</label>
                    <input type="text" class="form-control" id="nombre" value="<?= htmlspecialchars((string) $producto->nombre) ?>" disabled>
                </div>
                <div class="mb-3">
                    <label for="descripcion" class="form-label">Descripción:</label>
                    <input type="text" class="form-control" id="descripcion" value="<?= htmlspecialchars((string) $producto->descripcion) ?>" disabled>
                </div>
                <div class="mb-3">
                    <label for="categoria" class="form-label">Categoría:</label>
                    <input type="text" class="form-control" id="categoria" value="<?= htmlspecialchars((string) $producto->categoria) ?>" disabled>
                </div>
                <div class="mb-3">
                    <label for="etiquetas" class="form-label">Etiquetas:</label>
                    <input type="text" class="form-control" id="etiquetas" value="<?= htmlspecialchars((string) ($producto->etiquetas ?? 'Sin etiquetas')) ?>" disabled>
                </div>
                <div class="mb-3">
                    <label for="stock" class="form-label">Stock:</label>
                    <input type="text" class="form-control" id="stock" value="<?= $producto->stock ?>" disabled>
                </div>
                <div class="mb-3">
                    <label for="precio" class="form-label">Precio:</label>
                    <input type="text" class="form-control" id="precio" value="<?= number_format((float) $producto->precio, 2, ',', '.') ?> €" disabled>
                </div>

                <a class="btn-solid theme-primary" href="index.php" role="button">Volver</a>
            </div>
        </main>

        <?php require_once __DIR__ . '/partials/footer.partial.php'; ?>
        <?php require_once __DIR__ . '/layouts/js_bootstrap.php'; ?>
    </div>
</body>

</html>