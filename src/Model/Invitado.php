<?php

/**
 * Invitado model
 */

declare(strict_types=1);

namespace Invita\Model;

class Invitado
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function create(array $data): int
    {
        // Generar token único para RSVP
        $data['token_rsvp'] = bin2hex(random_bytes(16));
        $data['creado_en'] = date('Y-m-d H:i:s');
        
        return $this->db->insert('invitados', $data);
    }

    public function bulkCreate(int $eventoId, array $invitados): array
    {
        $ids = [];
        $this->db->beginTransaction();
        
        try {
            foreach ($invitados as $invitado) {
                $invitado['evento_id'] = $eventoId;
                $ids[] = $this->create($invitado);
            }
            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
        
        return $ids;
    }

    public function findById(int $id): ?array
    {
        return $this->db->find('invitados', 'id = :id', ['id' => $id]);
    }

    public function findByToken(string $token): ?array
    {
        return $this->db->find('invitados', 'token_rsvp = :token', ['token' => $token]);
    }

    public function findByEvento(int $eventoId): array
    {
        return $this->db->findAll('invitados', 'evento_id = :evento_id', ['evento_id' => $eventoId], 'nombre_completo ASC');
    }

    public function update(int $id, array $data): bool
    {
        return $this->db->update('invitados', $data, 'id = :id', ['id' => $id]) > 0;
    }

    public function updateRsvp(string $token, string $respuesta, ?string $comentario = null): bool
    {
        $data = [
            'respuesta_rsvp' => $respuesta,
            'respondido_en' => date('Y-m-d H:i:s')
        ];
        if ($comentario) {
            $data['comentario'] = $comentario;
        }
        
        return $this->db->update('invitados', $data, 'token_rsvp = :token', ['token' => $token]) > 0;
    }

    public function delete(int $id): bool
    {
        return $this->db->update('invitados', ['activo' => 0], 'id = :id', ['id' => $id]) > 0;
    }

    public function getStats(int $eventoId): array
    {
        $total = $this->db->query(
            'SELECT COUNT(*) as c FROM invitados WHERE evento_id = :eid AND activo = 1',
            ['eid' => $eventoId]
        )[0]['c'] ?? 0;

        $confirmados = $this->db->query(
            "SELECT COUNT(*) as c FROM invitados WHERE evento_id = :eid AND respuesta_rsvp = 'confirmado'",
            ['eid' => $eventoId]
        )[0]['c'] ?? 0;

        $rechazados = $this->db->query(
            "SELECT COUNT(*) as c FROM invitados WHERE evento_id = :eid AND respuesta_rsvp = 'rechazado'",
            ['eid' => $eventoId]
        )[0]['c'] ?? 0;

        $pendientes = $this->db->query(
            "SELECT COUNT(*) as c FROM invitados WHERE evento_id = :eid AND respuesta_rsvp = 'pendiente'",
            ['eid' => $eventoId]
        )[0]['c'] ?? 0;

        return [
            'total' => (int)$total,
            'confirmados' => (int)$confirmados,
            'rechazados' => (int)$rechazados,
            'pendientes' => (int)$pendientes,
        ];
    }

    public function search(int $eventoId, string $query): array
    {
        $searchTerm = "%{$query}%";
        return $this->db->query(
            "SELECT * FROM invitados WHERE evento_id = :eid AND activo = 1 
             AND (nombre_completo LIKE :q OR email LIKE :q OR telefono LIKE :q)
             ORDER BY nombre_completo",
            ['eid' => $eventoId, 'q' => $searchTerm]
        );
    }
}