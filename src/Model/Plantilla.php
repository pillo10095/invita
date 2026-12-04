<?php

/**
 * Plantilla model
 */

declare(strict_types=1);

namespace Invita\Model;

class Plantilla
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function create(array $data): int
    {
        $data['creado_en'] = date('Y-m-d H:i:s');
        $data['activo'] = $data['activo'] ?? 1;
        
        return $this->db->insert('plantillas', $data);
    }

    public function findById(int $id): ?array
    {
        return $this->db->find('plantillas', 'id = :id', ['id' => $id]);
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->db->find('plantillas', 'slug = :slug AND activo = 1', ['slug' => $slug]);
    }

    public function getActive(array $filters = []): array
    {
        $where = 'activo = 1';
        $params = [];

        if (!empty($filters['categoria'])) {
            $where .= ' AND categoria = :categoria';
            $params['categoria'] = $filters['categoria'];
        }

        if (!empty($filters['precio_min'])) {
            $where .= ' AND precio >= :precio_min';
            $params['precio_min'] = $filters['precio_min'];
        }

        if (!empty($filters['precio_max'])) {
            $where .= ' AND precio <= :precio_max';
            $params['precio_max'] = $filters['precio_max'];
        }

        return $this->db->findAll('plantillas', $where, $params, 'creado_en DESC');
    }

    public function update(int $id, array $data): bool
    {
        $data['actualizado_en'] = date('Y-m-d H:i:s');
        return $this->db->update('plantillas', $data, 'id = :id', ['id' => $id]) > 0;
    }

    public function delete(int $id): bool
    {
        return $this->db->update('plantillas', ['activo' => 0], 'id = :id', ['id' => $id]) > 0;
    }

    public function getCategories(): array
    {
        $results = $this->db->query(
            'SELECT DISTINCT categoria FROM plantillas WHERE activo = 1 ORDER BY categoria'
        );
        return array_column($results, 'categoria');
    }
}