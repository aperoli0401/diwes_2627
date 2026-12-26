<?php

/*
    Alejandro Peralta Oliva
    Proyecto 3.2 - CRUD articulos

    Descripción : gestionar una matriz de productos infomáticos teniendo en cuenta los siguientes requisitos:      
*/

// Cargamos librerias
require_once 'libs/funciones_articulos.php';

// models
iniciar_sesion();

// negociado
$articulo_a_editar = get_indice_articulo_por_id();
$categorias = generar_tabla_categorias();

// Si el id no existe, volvemos al listado
if ($articulo_a_editar === null) {
    header('Location: index.php');
    exit;
}

// vista
require_once 'views/edit.view.php';
