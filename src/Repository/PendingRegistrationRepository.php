<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\PendingRegistration;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use Throwable;

final class PendingRegistrationRepository extends Repository
{
    public function upsert(
        string $username,
        string $email,
        string $passwordHash,
        string $codeHash,
        DateTimeImmutable $expiresAt,
    ): int {
        $statement = $this->connection->prepare(
            'INSERT INTO pending_registrations (username, email, password_hash, code_hash, attempts, expires_at, last_sent_at, created_at)
            VALUES (:username, :email, :password_hash, :code_hash, 0, :expires_at, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            ON CONFLICT (LOWER(email)) DO UPDATE SET
                username = EXCLUDED.username,
                email = EXCLUDED.email,
                password_hash = EXCLUDED.password_hash,
                code_hash = EXCLUDED.code_hash,
                attempts = 0,
                expires_at = EXCLUDED.expires_at,
                last_sent_at = CURRENT_TIMESTAMP,
                created_at = CURRENT_TIMESTAMP
            RETURNING id',
        );
        $statement->bindValue(':username', $username, PDO::PARAM_STR);
        $statement->bindValue(':email', $email, PDO::PARAM_STR);
        $statement->bindValue(':password_hash', $passwordHash, PDO::PARAM_STR);
        $statement->bindValue(':code_hash', $codeHash, PDO::PARAM_STR);
        $statement->bindValue(':expires_at', $this->formatUtcTimestamp($expiresAt), PDO::PARAM_STR);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function findByEmail(string $email): ?PendingRegistration
    {
        $statement = $this->connection->prepare(
            'SELECT id, username, email, password_hash, code_hash, attempts, expires_at, last_sent_at, created_at
            FROM pending_registrations
            WHERE LOWER(email) = LOWER(:email)
            LIMIT 1',
        );
        $statement->bindValue(':email', $email, PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();

        return $row === false ? null : $this->mapPendingRegistration($row);
    }

    public function updateCode(int $id, string $codeHash, DateTimeImmutable $expiresAt): void
    {
        $statement = $this->connection->prepare(
            'UPDATE pending_registrations
            SET code_hash = :code_hash,
                attempts = 0,
                expires_at = :expires_at,
                last_sent_at = CURRENT_TIMESTAMP
            WHERE id = :id',
        );
        $statement->bindValue(':code_hash', $codeHash, PDO::PARAM_STR);
        $statement->bindValue(':expires_at', $this->formatUtcTimestamp($expiresAt), PDO::PARAM_STR);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
    }

    public function incrementAttempts(int $id): int
    {
        $statement = $this->connection->prepare(
            'UPDATE pending_registrations
            SET attempts = attempts + 1
            WHERE id = :id
            RETURNING attempts',
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function deleteById(int $id): void
    {
        $statement = $this->connection->prepare(
            'DELETE FROM pending_registrations
            WHERE id = :id',
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
    }

    public function activateAccount(PendingRegistration $pending, string $role = 'dm'): int
    {
        $this->connection->beginTransaction();

        try {
            $insertUser = $this->connection->prepare(
                'INSERT INTO users (username, email, password_hash, role)
                VALUES (:username, :email, :password_hash, :role)
                RETURNING id',
            );
            $insertUser->bindValue(':username', $pending->username(), PDO::PARAM_STR);
            $insertUser->bindValue(':email', $pending->email(), PDO::PARAM_STR);
            $insertUser->bindValue(':password_hash', $pending->passwordHash(), PDO::PARAM_STR);
            $insertUser->bindValue(':role', $role, PDO::PARAM_STR);
            $insertUser->execute();

            $userId = (int) $insertUser->fetchColumn();

            $deletePending = $this->connection->prepare(
                'DELETE FROM pending_registrations
                WHERE id = :id',
            );
            $deletePending->bindValue(':id', $pending->id(), PDO::PARAM_INT);
            $deletePending->execute();

            $this->connection->commit();

            return $userId;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function deleteExpired(): int
    {
        $statement = $this->connection->prepare(
            'DELETE FROM pending_registrations
            WHERE expires_at <= CURRENT_TIMESTAMP',
        );
        $statement->execute();

        return $statement->rowCount();
    }

    private function formatUtcTimestamp(DateTimeImmutable $timestamp): string
    {
        return $timestamp->setTimezone(new DateTimeZone('UTC'))->format(DATE_ATOM);
    }

    private function mapPendingRegistration(array $row): PendingRegistration
    {
        return new PendingRegistration(
            id: (int) $row['id'],
            username: (string) $row['username'],
            email: (string) $row['email'],
            passwordHash: (string) $row['password_hash'],
            codeHash: trim((string) $row['code_hash']),
            attempts: (int) $row['attempts'],
            expiresAt: new DateTimeImmutable((string) $row['expires_at']),
            lastSentAt: new DateTimeImmutable((string) $row['last_sent_at']),
            createdAt: new DateTimeImmutable((string) $row['created_at']),
        );
    }
}
