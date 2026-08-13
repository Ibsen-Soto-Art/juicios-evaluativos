<?php
/**
 * Clase Conexion — Singleton PDO para MySQL
 * Proyecto: Sistema de Gestión de Juicios Evaluativos
 */

declare(strict_types=1);

class Conexion
{
    private static ?PDO $instancia = null;

    /** Impide instanciar la clase directamente */
    private function __construct() {}
    private function __clone() {}

    /**
     * Devuelve la única instancia PDO de la aplicación.
     * Lee credenciales de variables de entorno (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS)
     * si existen; si no, usa los valores por defecto de desarrollo local (XAMPP).
     * Si la conexión falla, detiene la ejecución con mensaje en español.
     */
    public static function obtener(): PDO
    {
        if (self::$instancia === null) {
            $host = getenv('DB_HOST') ?: 'localhost';
            $port = getenv('DB_PORT') ?: '3306';
            $name = getenv('DB_NAME') ?: 'juicios_evaluativos';
            $user = getenv('DB_USER') ?: 'root';
            $pass = getenv('DB_PASS') ?: '';

            $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

            try {
                self::$instancia = new PDO(
                    $dsn,
                    $user,
                    $pass,
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );
            } catch (PDOException $e) {
                // Solo se registra el detalle técnico en el log, nunca al usuario
                error_log('[Conexion] Error de base de datos: ' . $e->getMessage());
                http_response_code(500);
                echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">'
                    . '<title>Error de servidor</title></head><body>'
                    . '<h1>Error de conexión</h1>'
                    . '<p>No se pudo conectar a la base de datos. '
                    . 'Verifique que MySQL esté activo en XAMPP e intente de nuevo.</p>'
                    . '</body></html>';
                exit;
            }
        }

        return self::$instancia;
    }
}
