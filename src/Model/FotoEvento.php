<?php

/**
 * FotoEvento model
 */

declare(strict_types=1);

namespace Invita\Model;

class FotoEvento
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function create(array $data): int
    {
        $data['creado_en'] = date('Y-m-d H:i:s');
        $data['aprobada'] = $data['aprobada'] ?? 0;
        
        return $this->db->insert('fotos_evento', $data);
    }

    public function findById(int $id): ?array
    {
        return $this->db->find('fotos_evento', 'id = :id', ['id' => $id]);
    }

    public function findByEvento(int $eventoId, bool $onlyApproved = false): array
    {
        $where = 'evento_id = :eid';
        $params = ['eid' => $eventoId];
        
        if ($onlyApproved) {
            $where .= ' AND aprobada = 1';
        }
        
        return $this->db->findAll('fotos_evento', $where, $params, 'creado_en DESC');
    }

    public function update(int $id, array $data): bool
    {
        return $this->db->update('fotos_evento', $data, 'id = :id', ['id' => $id]) > 0;
    }

    public function approve(int $id): bool
    {
        return $this->db->update('fotos_evento', ['aprobada' => 1], 'id = :id', ['id' => $id]) > 0;
    }

    public function reject(int $id): bool
    {
        return $this->db->update('fotos_evento', ['aprobada' => 0], 'id = :id', ['id' => $id]) > 0;
    }

    public function delete(int $id): bool
    {
        $foto = $this->findById($id);
        if ($foto && isset($foto['archivo_path']) && file_exists($foto['archivo_path'])) {
            @unlink($foto['archivo_path']);
        }
        return $this->db->update('fotos_evento', ['activo' => 0], 'id = :id', ['id' => $id]) > 0;
    }

    public function getApprovedCount(int $eventoId): int
    {
        $result = $this->db->query(
            "SELECT COUNT(*) as c FROM fotos_evento WHERE evento_id = :eid AND aprobada = 1 AND activo = 1",
            ['eid' => $eventoId]
        );
        return (int)($result[0]['c'] ?? 0);
    }

    public function getTotalSize(int $eventoId): int
    {
        $result = $this->db->query(
            "SELECT COALESCE(SUM(tamano_archivo), 0) as total FROM fotos_evento WHERE evento_id = :eid AND activo = 1",
            ['eid' => $eventoId]
        );
        return (int)($result[0]['total'] ?? 0);
    }
}