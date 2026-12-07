<?php
declare(strict_types=1);
/* PDO-обёртка над MySQL/MariaDB. Конфиг читается из config/database.php (вне git). */

final class Db
{
    private static ?PDO $pdo = null;
    private static array $conf = [];

    /** Позволяет веб-установщику передать конфиг до первого подключения. */
    public static function setConfig(array $conf): void
    {
        self::$conf = $conf;
        self::$pdo  = null;
    }

    public static function conf(): array
    {
        if (!self::$conf) {
            $f = dirname(__DIR__) . '/config/database.php';
            self::$conf = is_file($f) ? (array)require $f : [];
        }
        return self::$conf;
    }

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $c  = self::conf();
            $host = strtolower(trim((string)($c['host'] ?? '127.0.0.1')));
            $sock = @ini_get('pdo_mysql.default_socket') ?: '/var/run/mysqld/mysqld.sock';
            if ($host === 'localhost' && $sock && @file_exists($sock)) {
                /* localhost = Unix-сокет: пользователь должен быть 'u'@'localhost' */
                $dsn = sprintf('mysql:unix_socket=%s;dbname=%s;charset=utf8mb4', $sock, $c['name'] ?? 'nova');
            } else {
                if ($host === 'localhost') $host = '127.0.0.1';
                $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                    $host, (int)($c['port'] ?? 3306), $c['name'] ?? 'nova');
            }
            self::$pdo = new PDO($dsn, $c['user'] ?? 'root', $c['pass'] ?? '', [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }

    /** Есть ли подключённая и инициализированная база. */
    public static function ok(): bool
    {
        try {
            self::pdo()->query('SELECT 1 FROM settings LIMIT 1');
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public static function run(string $sql, array $args = []): PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($args);
        return $st;
    }

    public static function all(string $sql, array $args = []): array
    {
        return self::run($sql, $args)->fetchAll();
    }

    public static function one(string $sql, array $args = []): ?array
    {
        $r = self::run($sql, $args)->fetch();
        return $r === false ? null : $r;
    }

    public static function val(string $sql, array $args = [])
    {
        $v = self::run($sql, $args)->fetchColumn();
        return $v === false ? null : $v;
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql  = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (:'
              . implode(',:', $cols) . ')';
        self::run($sql, $data);
        return (int)self::pdo()->lastInsertId();
    }

    public static function update(string $table, array $data, int $id): void
    {
        unset($data['id']);
        if (!$data) return;
        $set = [];
        foreach (array_keys($data) as $c) $set[] = "`$c`=:$c";
        $data['id'] = $id;
        self::run('UPDATE `' . $table . '` SET ' . implode(',', $set) . ' WHERE id=:id', $data);
    }

    public static function delete(string $table, int $id): void
    {
        self::run('DELETE FROM `' . $table . '` WHERE id=?', [$id]);
    }

    /* ------------------------------------------------------- настройки */
    public static function setting(string $key, string $default = ''): string
    {
        $v = self::val('SELECT v FROM settings WHERE k=?', [$key]);
        return $v === null ? $default : (string)$v;
    }

    public static function setSetting(string $key, string $value): void
    {
        self::run('INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)',
            [$key, $value]);
    }

    public static function settingsMap(): array
    {
        $m = [];
        foreach (self::all('SELECT k,v FROM settings') as $r) $m[$r['k']] = $r['v'];
        return $m;
    }
}
