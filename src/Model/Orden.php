<?php

/**
 * Orden model
 */

declare(strict_types=1);

namespace Invita\Model;

class Orden
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function create(array $data): int
    {
        $data['creado_en'] = date('Y-m-d H:i:s');
        $data['estatus'] = $data['estatus'] ?? 'pendiente';
        
        return $this->db->insert('ordenes', $data);
    }

    public function findById(int $id): ?array
    {
        return $this->db->find('ordenes', 'id = :id', ['id' => $id]);
    }

    public function findByPreferenceId(string $preferenceId): ?array
    {
        return $this->db->find('ordenes', 'preference_id = :preference_id', ['preference_id' => $preferenceId]);
    }

    public function findByUsuario(int $usuarioId): array
    {
        return $this->db->findAll('ordenes', 'usuario_id = :usuario_id', ['usuario_id' => $usuarioId], 'creado_en DESC');
    }

    public function updateStatus(int $id, string $status, array $extraData = []): bool
    {
        $data = ['estatus' => $status];
        if ($status === 'aprobado') {
            $data['aprobado_en'] = date('Y-m-d H:i:s');
        }
        $data = array_merge($data, $extraData);
        
        return $this->db->update('ordenes', $data, 'id = :id', ['id' => $id]) > 0;
    }

    public function getStats(): array
    {
        $total = $this->db->query('SELECT COUNT(*) as c FROM ordenes')[0]['c'] ?? 0;
        $aprobadas = $this->db->query("SELECT COUNT(*) as c FROM ordenes WHERE estatus = 'aprobado'")[0]['c'] ?? 0;
        $pendientes = $this->db->query("SELECT COUNT(*) as c FROM ordenes WHERE estatus = 'pendiente'")[0]['c'] ?? 0;
        $rechazadas = $this->db->query("SELECT COUNT(*) as c FROM ordenes WHERE estatus = 'rechazado'")[0]['c'] ?? 0;
        $ingresos = $this->db->query("SELECT COALESCE(SUM(monto), 0) as total FROM ordenes WHERE estatus = 'aprobado'")[0]['total'] ?? 0;

        return [
            'total' => (int)$total,
            'aprobadas' => (int)$aprobadas,
            'pendientes' => (int)$pendientes,
            'rechazadas' => (int)$rechazadas,
            'ingresos' => (float)$ingresos,
        ];
    }
}