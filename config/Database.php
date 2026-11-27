<?php
/**
 * =========================================================
 *  Clase Database
 *  Patrón Singleton: garantiza una sola conexión PDO
 *  por request. Reutilizable desde cualquier archivo.
 * =========================================================
 */

require_once __DIR__ . '/config.php';

class Database
{
    /** @var Database|null Instancia única */
    private static ?Database $instancia = null;

    /** @var PDO Conexión PDO activa */
    private PDO $conexion;

    /**
     * Constructor privado: nadie puede hacer `new Database()`.
     * Configura PDO con opciones seguras por defecto.
     */
    private function __construct()
    {
        $dsn = "mysql:host=" . DB_HOST
             . ";dbname=" . DB_NAME
             . ";charset=" . DB_CHARSET;

        // Opciones recomendadas para seguridad y comodidad
        $opciones = [
            // Lanza excepciones en errores → las manejamos con try/catch
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,

            // Devuelve arrays asociativos por defecto
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

            // ⚠️ IMPORTANTE: desactiva la emulación de prepares.
            // Esto fuerza sentencias preparadas REALES del lado de MySQL
            // → máxima protección contra inyección SQL.
            PDO::ATTR_EMULATE_PREPARES   => false,

            // No usar conexiones persistentes (evita problemas en XAMPP)
            PDO::ATTR_PERSISTENT         => false,
        ];

        try {
            $this->conexion = new PDO($dsn, DB_USER, DB_PASS, $opciones);
        } catch (PDOException $e) {
            // Nunca mostrar el mensaje crudo al usuario en producción.
            error_log('[DB] Error de conexión: ' . $e->getMessage());
            http_response_code(500);
            die('No se pudo conectar a la base de datos. Intenta más tarde.');
        }
    }

    /**
     * Devuelve la instancia única de la clase.
     */
    public static function obtenerInstancia(): Database
    {
        if (self::$instancia === null) {
            self::$instancia = new self();
        }
        return self::$instancia;
    }

    /**
     * Devuelve el objeto PDO para ejecutar consultas.
     */
    public function getConexion(): PDO
    {
        return $this->conexion;
    }

    /** Evita clonación de la instancia */
    private function __clone() {}

    /** Evita deserialización (posible vector de ataque) */
    public function __wakeup()
    {
        throw new Exception('No está permitido deserializar esta clase.');
    }
}