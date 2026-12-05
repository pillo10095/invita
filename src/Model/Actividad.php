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
        $data['creado_en'] = date('Y-m-d H:i:s');
        
        return $this->db->insert('actividades', $data);
    }

    public function findByEvento(int $eventoId): array
    {
        return $this->db->findAll('actividades', 'evento_id = :evento_id', ['evento_id' => $eventoId], 'creado_en DESC');
    }

    public function findByInvitado(int $invitadoId): array
    {
        return $this->db->findAll('actividades', 'invitado_id = :invitado_id', ['invitado_id' => $invitadoId], 'creado_en DESC');
    }

    public function findByUsuario(int $usuarioId): array
    {
        return $this->db->findAll('actividades', 'usuario_id = :usuario_id', ['usuario_id' => $usuarioId], 'creado_en DESC');
    }
}