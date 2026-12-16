<?php

/*
    Controlador: update.php
    Descripción: Recoge el formulario de edición, actualiza el producto y muestra el listado
*/

// Activa el tipado estricto
declare(strict_types=1);

require_once 'config/configDB.php';
require_once 'class/Conexion.php';
require_once 'class/Receta.php';
require_once 'models/RecetaModel.php';


// Datos del formulario
$id = (int) $_POST['id'] ?? 0;
$titulo = $_POST['titulo'] ?? '';
$descripcion = $_POST['descripcion'] ?? '';
$categoria = (array) ($_POST['categoria'] ?? []);
$ingredientes = ($_POST['ingredientes'] ?? '');
$tiempo = (int) ($_POST['tiempo'] ?? 0);
$raciones = (int) $_POST['raciones'] ?? 0;
$dificultad = (array) ($_POST['dificultad'] ?? []);

$recetaModel = new RecetaModel($id, $titulo, $descripcion, $categoria, $ingredientes, $tiempo, $raciones, $dificultad);

try {
    $db = new Conexion();
    $recetaModel = new RecetaModel($db->getConexion());

    $leer_receta = $recetaModel->readReceta((int)$_GET['id']);
    $ingredientes = $recetaModel->obtenerIngredientes((int)$_GET['id']);
    $actualizar = $recetaModel->updateReceta($receta, (int) $_GET['id'], $_POST['ingredientes'] ?? []);
    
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