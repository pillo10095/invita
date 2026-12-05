<?php

/**
 * Usuario model
 */

declare(strict_types=1);

namespace Invita\Model;

class Usuario
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function create(array $data): int
    {
        $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        unset($data['password']);
        
        $data['creado_en'] = date('Y-m-d H:i:s');
        $data['activo'] = $data['activo'] ?? 1;
        
        return $this->db->insert('usuarios', $data);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->db->find('usuarios', 'email = :email', ['email' => $email]);
    }

    public function findById(int $id): ?array
    {
        return $this->db->find('usuarios', 'id = :id', ['id' => $id]);
    }

    public function verifyPassword(string $email, string $password): ?array
    {
        $user = $this->findByEmail($email);
        if ($user && password_verify($password, $user['password_hash'])) {
            return $user;
        }
        return null;
    }

    public function updateLastLogin(int $id): bool
    {
        return $this->db->update('usuarios', ['ultimo_acceso' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $id]) > 0;
    }

    public function getByRole(string $role): array
    {
        return $this->db->findAll('usuarios', 'rol = :role AND activo = 1', ['role' => $role]);
    }

    public function isAdmin(): bool
    {
        return $this->rol === 'admin';
    }
}