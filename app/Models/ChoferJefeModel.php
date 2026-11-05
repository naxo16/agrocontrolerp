<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo de Choferes / Jefes de Cuadrilla (Llave Única Operativa)
 *
 * Entidad central en el modelo operativo de faena y transporte.
 * Cada chofer representa la cuadrilla en terreno, el furgón que transporta
 * y la tarifa de pasaje a descontar en cada pesaje.
 *
 * @package App\Models
 */
class ChoferJefeModel extends Model
{
    protected $table            = 'choferes_jefes';
    protected $primaryKey       = 'id_chofer';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'rut',
        'nombre_completo',
        'telefono',
        'tarifa_transporte_defecto',
        'is_active'
    ];

    protected $useTimestamps = false;

    /**
     * Obtiene los choferes activos con el conteo dinámico de cosechadores asignados
     * y las patentes de sus furgones habituales.
     *
     * @return array Listado de choferes con datos consolidados.
     */
    public function getChoferesConResumen(): array
    {
        $db = \Config\Database::connect();
        return $db->query("
            SELECT 
                ch.*,
                f.patente as patente_habitual,
                c.id_cuadrilla,
                c.nombre_cuadrilla,
                COUNT(t.id_trabajador) as total_pasajeros_activos
            FROM choferes_jefes ch
            LEFT JOIN furgones f ON f.chofer_habitual_id = ch.id_chofer AND f.is_active = true
            LEFT JOIN cuadrillas c ON c.jefe_chofer_id = ch.id_chofer AND c.is_active = true
            LEFT JOIN trabajadores t ON t.chofer_habitual_id = ch.id_chofer AND t.is_active = true
            WHERE ch.is_active = true
            GROUP BY ch.id_chofer, ch.rut, ch.nombre_completo, ch.telefono, ch.tarifa_transporte_defecto, ch.is_active, ch.created_at, f.patente, c.id_cuadrilla, c.nombre_cuadrilla
            ORDER BY ch.nombre_completo ASC
        ")->getResultArray();
    }
}
