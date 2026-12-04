<!doctype html>
<html lang="es">

<head>
    <!-- Cargar HEAD de la página -->
    <?php require_once __DIR__ . '/layouts/head.layout.php'; ?>
    <title>Proyecto 5.1 - Productos - clase mysqli</title>
</head>

<body>
    <!-- capa principal de la aplicación -->
    <div class="container mt-3">

        <!-- cabecera HEADER de la aplicación -->
        <?php require_once __DIR__ . '/partials/header.partial.php'; ?>

        <!-- mensajes de error, sólo si existe mensaje error -->
        <?php require_once __DIR__ . '/partials/error.partial.php'; ?>

        <!-- contenido principal de la aplicación -->
        <main>
            <div class="content">
                <legend>Detalles del Producto</legend>

                <!-- Sólo muestro los detalles si el producto existe -->
                <?php if ($producto !== null): ?>
                    <dl class="row">
                        <dt class="col-sm-3">Id</dt>
                        <dd class="col-sm-9"><?= $producto->id ?></dd>

                        <dt class="col-sm-3">Nombre</dt>
                        <dd class="col-sm-9"><?= $producto->nombre ?></dd>

                        <dt class="col-sm-3">Descripción</dt>
                        <dd class="col-sm-9"><?= $producto->descripcion ?></dd>

                        <dt class="col-sm-3">Categoría</dt>
                        <dd class="col-sm-9"><?= $producto->categoria ?></dd>

                        <dt class="col-sm-3">Stock</dt>
                        <dd class="col-sm-9"><?= $producto->stock ?> unidades</dd>

                        <dt class="col-sm-3">Precio</dt>
                        <dd class="col-sm-9"><?= number_format((float) $producto->precio, 2, ',', '.') ?> €</dd>

                        <dt class="col-sm-3">Fecha de alta</dt>
                        <dd class="col-sm-9"><?= date('d/m/Y H:i', strtotime($producto->create_up)) ?></dd>

                        <dt class="col-sm-3">Última modificación</dt>
                        <dd class="col-sm-9"><?= date('d/m/Y H:i', strtotime($producto->update_up)) ?></dd>
                    </dl>
                <?php endif; ?>

                <br>
                <div class="btn-group" role="group" aria-label="Acciones">
                    <a class="btn-solid theme-primary" href="index.php" role="button">Volver</a>
                </div>
            </div>
        </main>

        <!-- pie de página de la aplicación -->
        <?php require_once __DIR__ . '/partials/footer.partial.php'; ?>

        <!-- js bootstrap básico 6.0 -->
        <?php require_once __DIR__ . '/layouts/js_bootstrap.php'; ?>

    </div>
</body>

</html>