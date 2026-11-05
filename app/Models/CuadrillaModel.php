<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo de Cuadrillas Agrícolas
 *
 * Administra las agrupaciones de cosechadores dirigidas por un Chofer/Jefe de Cuadrilla.
 *
 * @package App\Models
 */
class CuadrillaModel extends Model
{
    protected $table            = 'cuadrillas';
    protected $primaryKey       = 'id_cuadrilla';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'nombre_cuadrilla',
        'jefe_chofer_id',
        'is_active'
    ];

    /**
     * Obtiene el listado de cuadrillas activas con la información de su jefe y cantidad de miembros.
     *
     * @return array Listado de cuadrillas con relaciones.
     */
    public function getCuadrillasConJefe(): array
    {
        $db = \Config\Database::connect();
        return $db->query("
            SELECT 
                c.*, 
                ch.nombre_completo as jefe_nombre, 
                ch.rut as jefe_rut, 
                ch.telefono as jefe_telefono,
                COUNT(t.id_trabajador) as total_cosechadores
            FROM cuadrillas c
            LEFT JOIN choferes_jefes ch ON ch.id_chofer = c.jefe_chofer_id
            LEFT JOIN trabajadores t ON t.cuadrilla_habitual_id = c.id_cuadrilla AND t.is_active = true
            WHERE c.is_active = true
            GROUP BY c.id_cuadrilla, c.nombre_cuadrilla, c.jefe_chofer_id, c.is_active, c.created_at, ch.nombre_completo, ch.rut, ch.telefono
            ORDER BY c.nombre_cuadrilla ASC
        ")->getResultArray();
    }
}
