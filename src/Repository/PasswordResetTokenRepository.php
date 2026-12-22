<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\PasswordResetToken;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use Throwable;

final class PasswordResetTokenRepository extends Repository
{
    public function replaceForUser(int $userId, string $codeHash, DateTimeImmutable $expiresAt): int
    {
        $this->connection->beginTransaction();

        try {
            $invalidateStatement = $this->connection->prepare(
                'UPDATE password_reset_tokens
                SET used_at = CURRENT_TIMESTAMP
                WHERE user_id = :user_id
                    AND used_at IS NULL',
            );
            $invalidateStatement->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $invalidateStatement->execute();

            $insertStatement = $this->connection->prepare(
                'INSERT INTO password_reset_tokens (user_id, code_hash, attempts, expires_at, created_at)
                VALUES (:user_id, :code_hash, 0, :expires_at, CURRENT_TIMESTAMP)
                RETURNING id',
            );
            $insertStatement->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $insertStatement->bindValue(':code_hash', $codeHash, PDO::PARAM_STR);
            $insertStatement->bindValue(':expires_at', $this->formatUtcTimestamp($expiresAt), PDO::PARAM_STR);
            $insertStatement->execute();

            $tokenId = (int) $insertStatement->fetchColumn();

            $this->connection->commit();

            return $tokenId;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function findLatestActiveByUserId(int $userId): ?PasswordResetToken
    {
        $statement = $this->connection->prepare(
            'SELECT id, user_id, code_hash, attempts, expires_at, used_at, created_at
            FROM password_reset_tokens
            WHERE user_id = :user_id
                AND used_at IS NULL
            ORDER BY created_at DESC, id DESC
            LIMIT 1',
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();

        return $row === false ? null : $this->mapToken($row);
    }

    public function incrementAttempts(int $id): int
    {
        $statement = $this->connection->prepare(
            'UPDATE password_reset_tokens
            SET attempts = attempts + 1
            WHERE id = :id
            RETURNING attempts',
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function completePasswordReset(int $tokenId, int $userId, string $newPasswordHash): void
    {
        $this->connection->beginTransaction();

        try {
            $updateUserStatement = $this->connection->prepare(
                'UPDATE users
                SET password_hash = :password_hash
                WHERE id = :user_id',
            );
            $updateUserStatement->bindValue(':password_hash', $newPasswordHash, PDO::PARAM_STR);
            $updateUserStatement->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $updateUserStatement->execute();

            $markUsedStatement = $this->connection->prepare(
                'UPDATE password_reset_tokens
                SET used_at = COALESCE(used_at, CURRENT_TIMESTAMP)
                WHERE user_id = :user_id
                    AND (used_at IS NULL OR id = :token_id)',
            );
            $markUsedStatement->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $markUsedStatement->bindValue(':token_id', $tokenId, PDO::PARAM_INT);
            $markUsedStatement->execute();

            $this->connection->commit();
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function deleteExpiredOrUsed(): int
    {
        $statement = $this->connection->prepare(
            'DELETE FROM password_reset_tokens
            WHERE expires_at <= CURRENT_TIMESTAMP
                OR used_at IS NOT NULL',
        );
        $statement->execute();

        return $statement->rowCount();
    }

    private function formatUtcTimestamp(DateTimeImmutable $timestamp): string
    {
        return $timestamp->setTimezone(new DateTimeZone('UTC'))->format(DATE_ATOM);
    }

    private function mapToken(array $row): PasswordResetToken
    {
        $usedAtRaw = $row['used_at'] ?? null;

        return new PasswordResetToken(
            id: (int) $row['id'],
            userId: (int) $row['user_id'],
            codeHash: trim((string) $row['code_hash']),
            attempts: (int) $row['attempts'],
            expiresAt: new DateTimeImmutable((string) $row['expires_at']),
            usedAt: is_string($usedAtRaw) && $usedAtRaw !== '' ? new DateTimeImmutable($usedAtRaw) : null,
            createdAt: new DateTimeImmutable((string) $row['created_at']),
        );
    }
}
