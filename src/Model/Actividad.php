<?php

/**
 * Actividad model
 */

declare(strict_types=1);

namespace Invita\Model;

class Actividad
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function create(array $data): int
    {
        $data['creado_en'] = $data['creado_en'] ?? date('Y-m-d H:i:s');
        return $this->db->insert('actividades', $data);
    }

    public function findByEvento(int $eventoId, int $limit = 50): array
    {
        return $this->db->findAll('actividades', 'evento_id = :eid', ['eid' => $eventoId], 'creado_en DESC');
    }

    public function findByInvitado(int $invitadoId, int $limit = 20): array
    {
        return $this->db->findAll('actividades', 'invitado_id = :iid', ['iid' => $invitadoId], 'creado_en DESC');
    }

    public function getStats(int $eventoId): array
    {
        $total = $this->db->query(
            'SELECT COUNT(*) as c FROM actividades WHERE evento_id = :eid',
            ['eid' => $eventoId]
        )[0]['c'] ?? 0;

        $byType = $this->db->query(
            'SELECT tipo_actividad, COUNT(*) as c FROM actividades WHERE evento_id = :eid GROUP BY tipo_actividad',
            ['eid' => $eventoId]
        );

        return [
            'total' => (int)$total,
            'por_tipo' => $byType,
        ];
    }
}