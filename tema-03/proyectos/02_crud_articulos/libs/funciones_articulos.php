<?php

/*
    Descripción : En este codigo vamos a almacenar las fuciones que vamos a utilizar en el código
        - generar_tabla_articulos() : devolverá una tabla de 5 articulos en forma de tabla
        - generar_tabla_categorias() : devolverá una tabla con todas las categorias que tiene la tabla original
        - get_indice_articulo_por_id (): con esta podremos obtener el indice del articulo gracias al id del mismo
*/

function generar_tabla_articulos()
{
    // Array de articulos
    $articulos = [
        [
            'id' => 1,
            'Descripcion' => 'Portátil - HP 15-DB0074NS',
            'Modelo' => 'HP 15-DB0074NS',
            'Categoria' => 'Portátil',
            'Unidades' => 120,
            'Precio' => 379.00
        ],
        [
            'id' => 2,
            'Descripcion' => 'Portátil AMD A4-9125, 8 GB RAM, 125 GB',
            'Modelo' => 'HP 255 G7, 15.6',
            'Categoria' => 'Portátil',
            'Unidades' => 200,
            'Precio' => 20.50
        ],
        [
            'id' => 3,
            'Descripcion' => 'PC sobremesa - Lenovo Intel Core i3-8100',
            'Modelo' => 'ideacentre 510S-07ICB',
            'Categoria' => 'PC sobremesa',
            'Unidades' => 50,
            'Precio' => 12.95
        ],
        [
            'id' => 4,
            'Descripcion' => 'Componente - Tarjeta Gráfica NVIDIA GTX 1650',
            'Modelo' => 'GTX 1650 OC 4GB',
            'Categoria' => 'Componente',
            'Unidades' => 30,
            'Precio' => 159.99
        ],
        [
            'id' => 5,
            'Descripcion' => 'Impresora Multifunción Inyección Tinta',
            'Modelo' => 'HP DeskJet 2720e',
            'Categoria' => 'Impresora',
            'Unidades' => 15,
            'Precio' => 49.90
        ]
    ];

    return $articulos;
}

// Arranca la sesión y, solo la primera vez, guarda en ella los artículos iniciales
function iniciar_sesion()
{
    session_start();

    if (!isset($_SESSION['articulos'])) {
        $_SESSION['articulos'] = generar_tabla_articulos();
    }
}

function generar_tabla_categorias()
{
    return ['Portátil', 'PC sobremesa', 'Componente', 'Pantalla', 'Impresora'];
}

// Devuelve el artículo con el id que llega por la URL, o null si no existe
function get_indice_articulo_por_id()
{
    $id = $_GET['id'] ?? null;

    foreach ($_SESSION['articulos'] as $articulo) {
        if ($articulo['id'] == $id) {
            return $articulo;
        }
    }

    return null;
}

function añadir_articulo()
{
    // El nuevo id es el mayor que exista + 1 (con count() se repetirían ids al borrar)
    $ids = array_column($_SESSION['articulos'], 'id');
    $nuevo_id = empty($ids) ? 1 : max($ids) + 1;

    $nuevo_articulo = [
        'id' => $nuevo_id,
        'Descripcion' => $_POST['Descripcion'],
        'Modelo' => $_POST['Modelo'],
        'Categoria' => $_POST['Categoria'],
        'Unidades' => (int) $_POST['Unidades'],
        'Precio' => (float) $_POST['Precio']
    ];

    // Guardamos el artículo en la sesión
    $_SESSION['articulos'][] = $nuevo_articulo;
}


function modificar_articulo(){
    $id = $_POST['id'];
    foreach ($_SESSION['articulos'] as &$articulo) {
        if ($articulo['id'] == $id) {
            $articulo['Descripcion'] = $_POST['Descripcion'];
            $articulo['Modelo'] = $_POST['Modelo'];
            $articulo['Categoria'] = $_POST['Categoria'];
            $articulo['Unidades'] = (int)$_POST['Unidades'];
            $articulo['Precio'] = (float)$_POST['Precio'];
            break;
        }
    }
    // Rompemos la referencia del foreach
    unset($articulo);
}

// Elimina el artículo cuyo id llega por la URL
function eliminar_articulo()
{
    $id = $_GET['id'] ?? null;

    foreach ($_SESSION['articulos'] as $indice => $articulo) {
        if ($articulo['id'] == $id) {
            unset($_SESSION['articulos'][$indice]);
            break;
        }
    }
}
