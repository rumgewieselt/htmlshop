<?php
declare(strict_types=1);

/**
 * DB — SQLite PDO wrapper with auto-migration.
 *
 * All queries must use prepared statements (enforced by design: this class
 * provides no raw query method). A migration is run on every cold boot; the
 * schema is idempotent (CREATE TABLE IF NOT EXISTS).
 */
class DB {

    private static ?PDO $pdo = null;

    // ── Bootstrap ─────────────────────────────────────────────────────────────

    public static function init(): void {
        if (self::$pdo !== null) { return; }

        $dir = dirname(DB_PATH);
        if (!is_dir($dir)) {
            if (!mkdir($dir, 0755, true)) {
                throw new RuntimeException("Cannot create database directory: {$dir}");
            }; // end of mkdir check
        }; // end of dir check

        self::$pdo = new PDO('sqlite:' . DB_PATH, options: [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        self::$pdo->exec('PRAGMA journal_mode = WAL');
        self::$pdo->exec('PRAGMA foreign_keys = ON');

        self::migrate();
    } // end of init

    // ── Query helpers ─────────────────────────────────────────────────────────

    /** Execute a statement and return the PDOStatement. */
    public static function run(string $sql, array $params = []): PDOStatement {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } // end of run

    /** Fetch all rows as associative arrays. */
    public static function all(string $sql, array $params = []): array {
        return self::run($sql, $params)->fetchAll();
    } // end of all

    /** Fetch a single row or null. */
    public static function one(string $sql, array $params = []): ?array {
        $row = self::run($sql, $params)->fetch();
        return $row !== false ? $row : null;
    } // end of one

    /** Fetch a single scalar value or null. */
    public static function scalar(string $sql, array $params = []): mixed {
        $row = self::run($sql, $params)->fetch(PDO::FETCH_NUM);
        return ($row !== false && isset($row[0])) ? $row[0] : null;
    } // end of scalar

    public static function lastInsertId(): int {
        return (int) self::pdo()->lastInsertId();
    } // end of lastInsertId

    public static function beginTransaction(): void {
        self::pdo()->beginTransaction();
    } // end of beginTransaction

    public static function commit(): void {
        self::pdo()->commit();
    } // end of commit

    public static function rollBack(): void {
        self::pdo()->rollBack();
    } // end of rollBack

    // ── Private ───────────────────────────────────────────────────────────────

    private static function pdo(): PDO {
        if (self::$pdo === null) {
            throw new RuntimeException('DB::init() must be called before using the database');
        }; // end of null check
        return self::$pdo;
    } // end of pdo

    // ── Schema migrations ─────────────────────────────────────────────────────

    private static function migrate(): void {
        self::$pdo->exec('
            CREATE TABLE IF NOT EXISTS orders (
                id              INTEGER PRIMARY KEY AUTOINCREMENT,
                order_number    TEXT    UNIQUE NOT NULL,
                email           TEXT    NOT NULL,
                country         TEXT    NOT NULL,
                language        TEXT    NOT NULL,
                currency        TEXT    NOT NULL,
                status          TEXT    NOT NULL DEFAULT \'pending_payment\',
                subtotal_net    REAL    NOT NULL,
                vat_amount      REAL    NOT NULL,
                shipping_amount REAL    NOT NULL,
                total_gross     REAL    NOT NULL,
                shipping_method TEXT,
                notes           TEXT,
                created_at      TEXT    NOT NULL,
                updated_at      TEXT    NOT NULL
            )
        ');

        self::$pdo->exec('
            CREATE TABLE IF NOT EXISTS order_items (
                id           INTEGER PRIMARY KEY AUTOINCREMENT,
                order_id     INTEGER NOT NULL REFERENCES orders(id),
                product_slug TEXT    NOT NULL,
                product_name TEXT    NOT NULL DEFAULT \'\',
                variant_key  TEXT,
                quantity     INTEGER NOT NULL,
                unit_net     REAL    NOT NULL,
                unit_vat     REAL    NOT NULL,
                unit_gross   REAL    NOT NULL
            )
        ');

        self::$pdo->exec('
            CREATE TABLE IF NOT EXISTS addresses (
                id       INTEGER PRIMARY KEY AUTOINCREMENT,
                order_id INTEGER NOT NULL REFERENCES orders(id),
                type     TEXT    NOT NULL,
                name     TEXT    NOT NULL,
                line1    TEXT    NOT NULL,
                line2    TEXT,
                city     TEXT    NOT NULL,
                postcode TEXT    NOT NULL,
                country  TEXT    NOT NULL
            )
        ');

        self::$pdo->exec('
            CREATE TABLE IF NOT EXISTS admin_users (
                id            INTEGER PRIMARY KEY AUTOINCREMENT,
                username      TEXT UNIQUE NOT NULL,
                password_hash TEXT NOT NULL,
                created_at    TEXT NOT NULL
            )
        ');

        // ── Sequences table (for atomic order number generation) ─────────────
        self::$pdo->exec('
            CREATE TABLE IF NOT EXISTS sequences (
                name        TEXT PRIMARY KEY,
                next_val    INTEGER NOT NULL DEFAULT 1
            )
        ');

        // ── Performance indexes ─────────────────────────────────────────────
        // Safe to run on every boot: CREATE INDEX IF NOT EXISTS is idempotent.
        self::$pdo->exec('CREATE INDEX IF NOT EXISTS idx_orders_email      ON orders(email)');
        self::$pdo->exec('CREATE INDEX IF NOT EXISTS idx_orders_status     ON orders(status)');
        self::$pdo->exec('CREATE INDEX IF NOT EXISTS idx_orders_created    ON orders(created_at)');
        self::$pdo->exec('CREATE INDEX IF NOT EXISTS idx_order_items_order ON order_items(order_id)');

        // Seed the admin user from environment config if the table is empty
        $count = self::scalar('SELECT COUNT(*) FROM admin_users');
        if ((int) $count === 0) {
            self::run(
                'INSERT INTO admin_users (username, password_hash, created_at) VALUES (?, ?, ?)',
                [ADMIN_USER, password_hash(ADMIN_PASS, PASSWORD_BCRYPT), date('c')]
            );
        }; // end of seed check
    } // end of migrate

}; // end of DB
