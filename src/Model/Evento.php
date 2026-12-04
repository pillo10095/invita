<?php

/**
 * Evento model
 */

declare(strict_types=1);

namespace Invita\Model;

class Evento
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function create(array $data): int
    {
        // Generar slug único
        $slug = $this->generateUniqueSlug($data['titulo_evento']);
        $data['slug_url'] = $slug;
        
        // Generar token único (64 chars hex)
        $data['token_unico'] = bin2hex(random_bytes(32));
        
        $data['creado_en'] = date('Y-m-d H:i:s');
        $data['activo'] = $data['activo'] ?? 1;
        
        return $this->db->insert('eventos', $data);
    }

    public function findById(int $id): ?array
    {
        return $this->db->find('eventos', 'id = :id', ['id' => $id]);
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->db->find('eventos', 'slug_url = :slug', ['slug' => $slug]);
    }

    public function findByToken(string $token): ?array
    {
        return $this->db->find('eventos', 'token_unico = :token', ['token' => $token]);
    }

    public function findBySlugAndToken(string $slug, string $token): ?array
    {
        return $this->db->find('eventos', 'slug_url = :slug AND token_unico = :token', [
            'slug' => $slug,
            'token' => $token
        ]);
    }

    public function findByUsuario(int $usuarioId): array
    {
        return $this->db->findAll('eventos', 'usuario_id = :usuario_id', ['usuario_id' => $usuarioId], 'creado_en DESC');
    }

    public function update(int $id, array $data): bool
    {
        $data['actualizado_en'] = date('Y-m-d H:i:s');
        return $this->db->update('eventos', $data, 'id = :id', ['id' => $id]) > 0;
    }

    public function toggleActive(int $id): bool
    {
        $evento = $this->findById($id);
        if (!$evento) return false;
        
        $newStatus = $evento['activo'] ? 0 : 1;
        return $this->update($id, ['activo' => $newStatus]);
    }

    public function delete(int $id): bool
    {
        return $this->db->update('eventos', ['activo' => 0], 'id = :id', ['id' => $id]) > 0;
    }

    public function getPublicUrl(string $slug, string $token): string
    {
        $baseUrl = $_ENV['APP_URL'] ?? 'http://localhost:8000';
        return "{$baseUrl}/invitacion/{$slug}/{$token}";
    }

    private function generateUniqueSlug(string $title): string
    {
        // Convertir a slug: lowercase, replace spaces with hyphens, remove special chars
        $slug = strtolower(trim($title));
        $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
        $slug = preg_replace('/[\s-]+/', '-', $slug);
        $slug = trim($slug, '-');
        
        // Limitar longitud
        $slug = substr($slug, 0, 80);
        
        // Verificar unicidad
        $originalSlug = $slug;
        $counter = 1;
        while ($this->findBySlug($slug)) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }
        
        return $slug;
    }
}