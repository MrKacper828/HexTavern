<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\User;
use DateTimeImmutable;
use PDO;

final class UserRepository extends Repository
{
    public function findByEmail(string $email): ?User
    {
        $statement = $this->connection->prepare(
            'SELECT id, username, email, password_hash, role, created_at
            FROM users
            WHERE LOWER(email) = LOWER(:email)
            LIMIT 1',
        );
        $statement->bindValue(':email', $email, PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();

        return $row === false ? null : $this->mapUser($row);
    }

    public function findByUsername(string $username): ?User
    {
        $statement = $this->connection->prepare(
            'SELECT id, username, email, password_hash, role, created_at
            FROM users
            WHERE LOWER(username) = LOWER(:username)
            LIMIT 1',
        );
        $statement->bindValue(':username', $username, PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();

        return $row === false ? null : $this->mapUser($row);
    }

    public function findById(int $id): ?User
    {
        $statement = $this->connection->prepare(
            'SELECT id, username, email, password_hash, role, created_at
            FROM users
            WHERE id = :id
            LIMIT 1',
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();

        return $row === false ? null : $this->mapUser($row);
    }

    public function create(
        string $username,
        string $email,
        string $passwordHash,
        string $role = 'dm',
    ): int {
        $statement = $this->connection->prepare(
            'INSERT INTO users (username, email, password_hash, role)
            VALUES (:username, :email, :password_hash, :role)
            RETURNING id',
        );
        $statement->bindValue(':username', $username, PDO::PARAM_STR);
        $statement->bindValue(':email', $email, PDO::PARAM_STR);
        $statement->bindValue(':password_hash', $passwordHash, PDO::PARAM_STR);
        $statement->bindValue(':role', $role, PDO::PARAM_STR);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function updatePasswordHash(int $userId, string $passwordHash): void
    {
        $statement = $this->connection->prepare(
            'UPDATE users
            SET password_hash = :password_hash
            WHERE id = :id',
        );
        $statement->bindValue(':password_hash', $passwordHash, PDO::PARAM_STR);
        $statement->bindValue(':id', $userId, PDO::PARAM_INT);
        $statement->execute();
    }

    private function mapUser(array $row): User
    {
        return new User(
            id: (int) $row['id'],
            username: (string) $row['username'],
            email: (string) $row['email'],
            passwordHash: (string) $row['password_hash'],
            role: (string) $row['role'],
            createdAt: new DateTimeImmutable((string) $row['created_at']),
        );
    }
}
