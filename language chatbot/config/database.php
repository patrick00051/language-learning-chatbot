<?php
declare(strict_types=1);

// Singleton: one PDO connection per PHP request.
final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection === null) {
            $file = dirname(__DIR__) . '/.env';
            $settings = is_file($file) ? parse_ini_file($file, false, INI_SCANNER_RAW) : [];
            if ($settings === false) {
                throw new RuntimeException('Invalid database configuration.');
            }
            $get = static function (string $key, string $default) use ($settings): string {
                $value = getenv($key);
                return $value !== false ? $value : ($settings[$key] ?? $default);
            };
            $host = $get('DB_HOST', '127.0.0.1');
            $port = $get('DB_PORT', '3306');
            $name = $get('DB_NAME', 'language_learning');
            $user = $get('DB_USER', 'root');
            $password = $get('DB_PASSWORD', '');
            self::$connection = new PDO(
                "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
                $user,
                $password,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                 PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                 PDO::ATTR_EMULATE_PREPARES => false]
            );
        }
        return self::$connection;
    }
    
}
function db(): PDO
{
    return Database::connection();
}