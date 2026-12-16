<?php

declare(strict_types=1);

class RecetaModel
{
    public const DIFICULTADES = [
        'facil' => 'Fácil',
        'media' => 'Media',
        'dificil' => 'Difícil',
    ];

    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    private function sqlListado(): string
    {
        return 'SELECT
                    recetas.id,
                    recetas.titulo,
                    recetas.descripcion,
                    recetas.tiempo_minutos,
                    recetas.raciones,
                    recetas.dificultad,
                    recetas.categoria_id,
                    categorias.nombre AS categoria,
                    (
                        SELECT GROUP_CONCAT(ingredientes.nombre ORDER BY ingredientes.nombre SEPARATOR ", ")
                        FROM recetas_ingredientes
                        INNER JOIN ingredientes ON ingredientes.id = recetas_ingredientes.ingrediente_id
                        WHERE recetas_ingredientes.receta_id = recetas.id
                    ) AS ingredientes
                FROM recetas
                INNER JOIN categorias ON categorias.id = recetas.categoria_id';
    }

    public function obtenerRecetas(): PDOStatement
    {
        try {
            $sql = $this->sqlListado() . ' ORDER BY recetas.id ASC';
            $stmt = $this->conexion->query($sql);
            $stmt->setFetchMode(PDO::FETCH_OBJ);
            return $stmt;
        } catch (PDOException $e) {
            throw new RuntimeException(
                'Error al obtener las recetas: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    public function obtenerCategorias(): array
    {
        try {
            $sql = 'SELECT id, nombre FROM categorias ORDER BY nombre ASC';
            $stmt = $this->conexion->query($sql);
            return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (PDOException $e) {
            throw new RuntimeException(
                'Error al obtener las categorías: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    public function obtenerIngredientes(): array
    {
        try {
            $sql = 'SELECT id, nombre FROM ingredientes ORDER BY nombre ASC';
            $stmt = $this->conexion->query($sql);
            return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (PDOException $e) {
            throw new RuntimeException(
                'Error al obtener los ingredientes: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    private function insertarIngredientes(int $receta_id, array $ingredientes): void
    {
        $ingredientesUnicos = array_values(array_unique(array_map('intval', $ingredientes)));
        if ($ingredientesUnicos === []) {
            return;
        }

        $sql = 'INSERT INTO recetas_ingredientes (receta_id, ingrediente_id) VALUES (:receta_id, :ingrediente_id)';
        $stmt = $this->conexion->prepare($sql);

        $ingredienteId = 0;
        $stmt->bindParam(':receta_id', $receta_id, PDO::PARAM_INT);
        $stmt->bindParam(':ingrediente_id', $ingredienteId, PDO::PARAM_INT);

        foreach ($ingredientesUnicos as $idIngrediente) {
            if ($idIngrediente > 0) {
                $ingredienteId = $idIngrediente;
                $stmt->execute();
            }
        }
    }

    public function createReceta(Receta $receta, array $ingredientes): bool
    {
        try {
            $this->conexion->beginTransaction();

            $sql = 'INSERT INTO recetas (titulo, descripcion, tiempo_minutos, raciones, dificultad, categoria_id)
                    VALUES (:titulo, :descripcion, :tiempo_minutos, :raciones, :dificultad, :categoria_id)';
            $stmt = $this->conexion->prepare($sql);

            $stmt->bindValue(':titulo', $receta->titulo, PDO::PARAM_STR);
            $stmt->bindValue(
                ':descripcion',
                $receta->descripcion,
                $receta->descripcion === null ? PDO::PARAM_NULL : PDO::PARAM_STR
            );
            $stmt->bindValue(':tiempo_minutos', (int) $receta->tiempo_minutos, PDO::PARAM_INT);
            $stmt->bindValue(':raciones', (int) $receta->raciones, PDO::PARAM_INT);
            $stmt->bindValue(':dificultad', $receta->dificultad, PDO::PARAM_STR);
            $stmt->bindValue(':categoria_id', (int) $receta->categoria_id, PDO::PARAM_INT);

            $stmt->execute();

            $receta_id = (int) $this->conexion->lastInsertId();
            $this->insertarIngredientes($receta_id, $ingredientes);

            $this->conexion->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw new RuntimeException(
                'Error al añadir nueva receta: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    public function readReceta(int $id): ?Receta
    {
        try {
            $sql = 'SELECT id, titulo, descripcion, tiempo_minutos, raciones, dificultad, categoria_id
                    FROM recetas
                    WHERE id = :id';
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $stmt->setFetchMode(PDO::FETCH_CLASS, Receta::class);

            $receta = $stmt->fetch();
            return $receta instanceof Receta ? $receta : null;
        } catch (PDOException $e) {
            throw new RuntimeException(
                'Error al leer la receta: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    public function obtenerIngredientesReceta(int $id): array
    {
        try {
            $sql = 'SELECT ingrediente_id
                    FROM recetas_ingredientes
                    WHERE receta_id = :receta_id
                    ORDER BY ingrediente_id ASC';
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindValue(':receta_id', $id, PDO::PARAM_INT);
            $stmt->execute();

            return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        } catch (PDOException $e) {
            throw new RuntimeException(
                'Error al obtener los ingredientes de la receta: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    public function updateReceta(Receta $receta, int $id, array $ingredientes): bool
    {
        try {
            $this->conexion->beginTransaction();

            $sql = 'UPDATE recetas
                    SET titulo = :titulo,
                        descripcion = :descripcion,
                        tiempo_minutos = :tiempo_minutos,
                        raciones = :raciones,
                        dificultad = :dificultad,
                        categoria_id = :categoria_id
                    WHERE id = :id';
            $stmt = $this->conexion->prepare($sql);

            $stmt->bindValue(':titulo', $receta->titulo, PDO::PARAM_STR);
            $stmt->bindValue(
                ':descripcion',
                $receta->descripcion,
                $receta->descripcion === null ? PDO::PARAM_NULL : PDO::PARAM_STR
            );
            $stmt->bindValue(':tiempo_minutos', (int) $receta->tiempo_minutos, PDO::PARAM_INT);
            $stmt->bindValue(':raciones', (int) $receta->raciones, PDO::PARAM_INT);
            $stmt->bindValue(':dificultad', $receta->dificultad, PDO::PARAM_STR);
            $stmt->bindValue(':categoria_id', (int) $receta->categoria_id, PDO::PARAM_INT);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);

            $stmt->execute();

            $sqlDelete = 'DELETE FROM recetas_ingredientes WHERE receta_id = :receta_id';
            $stmtDelete = $this->conexion->prepare($sqlDelete);
            $stmtDelete->bindValue(':receta_id', $id, PDO::PARAM_INT);
            $stmtDelete->execute();

            $this->insertarIngredientes($id, $ingredientes);

            $this->conexion->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw new RuntimeException(
                'Error al actualizar la receta: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    public function showReceta(int $id): ?object
    {
        try {
            $sql = $this->sqlListado() . ' WHERE recetas.id = :id';
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $stmt->setFetchMode(PDO::FETCH_OBJ);

            $detalle = $stmt->fetch();
            return is_object($detalle) ? $detalle : null;
        } catch (PDOException $e) {
            throw new RuntimeException(
                'Error al obtener el detalle de la receta: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    public function deleteReceta(int $id): bool
    {
        try {
            $this->conexion->beginTransaction();

            $sqlIngredientes = 'DELETE FROM recetas_ingredientes WHERE receta_id = :receta_id';
            $stmtIngredientes = $this->conexion->prepare($sqlIngredientes);
            $stmtIngredientes->bindValue(':receta_id', $id, PDO::PARAM_INT);
            $stmtIngredientes->execute();

            $sqlReceta = 'DELETE FROM recetas WHERE id = :id';
            $stmtReceta = $this->conexion->prepare($sqlReceta);
            $stmtReceta->bindValue(':id', $id, PDO::PARAM_INT);
            $stmtReceta->execute();

            $eliminada = $stmtReceta->rowCount() > 0;

            $this->conexion->commit();
            return $eliminada;
        } catch (PDOException $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw new RuntimeException(
                'Error al eliminar la receta: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }
}