<?php
/**
 * Database - PDO wrapper with prepared statements
 */

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOStatement;
use PDOException;

class Database
{
    private ?PDO $connection = null;
    private array $config = [];

    /**
     * Initialize database connection
     */
    public function connect(array $config): void
    {
        $this->config = $config;

        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $config['host'],
                $config['port'],
                $config['database'],
                $config['charset']
            );

            $this->connection = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                $config['options']
            );
        } catch (PDOException $e) {
            throw new \Exception("Database connection failed: " . $e->getMessage());
        }
    }

    /**
     * Prepare a SQL statement
     */
    public function prepare(string $sql): PDOStatement
    {
        $this->ensureConnected();

        try {
            return $this->connection->prepare($sql);
        } catch (PDOException $e) {
            throw new \Exception("Failed to prepare statement: " . $e->getMessage());
        }
    }

    /**
     * Execute a query and return statement
     */
    public function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Execute query and fetch all results
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Execute query and fetch single row
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->query($sql, $params);
        $result = $stmt->fetch();
        return $result === false ? null : $result;
    }

    /**
     * Execute INSERT/UPDATE/DELETE and return affected rows
     */
    public function execute(string $sql, array $params = []): int
    {
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }

    /**
     * Get last insert ID
     */
    public function lastInsertId(): int
    {
        $this->ensureConnected();
        return (int) $this->connection->lastInsertId();
    }

    /**
     * Start transaction
     */
    public function beginTransaction(): bool
    {
        $this->ensureConnected();
        return $this->connection->beginTransaction();
    }

    /**
     * Commit transaction
     */
    public function commit(): bool
    {
        $this->ensureConnected();
        return $this->connection->commit();
    }

    /**
     * Rollback transaction
     */
    public function rollback(): bool
    {
        $this->ensureConnected();
        return $this->connection->rollBack();
    }

    /**
     * Check if in transaction
     */
    public function inTransaction(): bool
    {
        $this->ensureConnected();
        return $this->connection->inTransaction();
    }

    /**
     * Get PDO connection (use sparingly)
     */
    public function getConnection(): PDO
    {
        $this->ensureConnected();
        return $this->connection;
    }

    /**
     * Ensure connection is established
     */
    private function ensureConnected(): void
    {
        if ($this->connection === null) {
            throw new \Exception("Database not connected. Call connect() first.");
        }
    }
}
