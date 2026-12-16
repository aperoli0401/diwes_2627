<?php

/*
    Controlador: delete.php
    Descripción: Elimina un producto y muestra el listado actualizado
*/

// Activa el tipado estricto
declare(strict_types=1);

require_once 'config/configDB.php';
require_once 'class/Conexion.php';
require_once 'class/Receta.php';
require_once 'models/RecetaModel.php';


try {
    $db = new Conexion();
    $recetaModel = new RecetaModel($db->getConexion());

    $eliminar = new $recetaModel->deleteReceta((int)$_GET['id']);

    require_once __DIR__ . '/views/index.view.php';

} catch (Exception $e) {
    // Cualquier error se muestra en la vista de error
    require_once __DIR__ . '/views/error.view.php';

} finally {
    // Cierra la conexión si llegó a abrirse
    if (isset($db)) {
        $db = null;
    }
}