<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo de Furgones de Transporte
 *
 * Registra los vehículos físicos utilizados para el traslado diario de cosechadores,
 * su capacidad de asientos y su vinculación con el chofer habitual.
 *
 * @package App\Models
 */
class FurgonModel extends Model
{
    protected $table            = 'furgones';
    protected $primaryKey       = 'id_furgon';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'patente',
        'marca_modelo',
        'capacidad_pasajeros',
        'chofer_habitual_id',
        'is_active'
    ];

    /**
     * Consulta los vehículos junto a su chofer asignado y la cantidad de trabajadores
     * que actualmente tienen asignado dicho chofer.
     *
     * @return array Listado de furgones con ocupación.
     */
    public function getFurgonesConChofer(): array
    {
        $db = \Config\Database::connect();
        return $db->query("
            SELECT 
                f.*, 
                ch.nombre_completo as chofer_nombre, 
                ch.rut as chofer_rut, 
                ch.telefono as chofer_telefono,
                ch.tarifa_transporte_defecto,
                COUNT(t.id_trabajador) as pasajeros_asignados
            FROM furgones f
            LEFT JOIN choferes_jefes ch ON ch.id_chofer = f.chofer_habitual_id
            LEFT JOIN trabajadores t ON t.chofer_habitual_id = ch.id_chofer AND t.is_active = true
            WHERE f.is_active = true
            GROUP BY f.id_furgon, f.patente, f.marca_modelo, f.capacidad_pasajeros, f.chofer_habitual_id, f.is_active, f.created_at, ch.nombre_completo, ch.rut, ch.telefono, ch.tarifa_transporte_defecto
            ORDER BY f.patente ASC
        ")->getResultArray();
    }
}
