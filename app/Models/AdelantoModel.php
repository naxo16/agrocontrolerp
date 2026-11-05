<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo de Adelantos y Anticipos de Dinero (Vales)
 *
 * Registra préstamos y anticipos en efectivo otorgados a los cosechadores,
 * los cuales se deducen automáticamente en la liquidación del período correspondiente.
 *
 * @package App\Models
 */
class AdelantoModel extends Model
{
    protected $table            = 'adelantos';
    protected $primaryKey       = 'id_adelanto';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'fecha',
        'trabajador_id',
        'monto',
        'tipo',
        'nota',
        'creado_por_usuario_id'
    ];

    /**
     * Obtiene el listado de adelantos entregados en un rango de fechas con datos del trabajador.
     *
     * @param string $desde Fecha inicial (YYYY-MM-DD).
     * @param string $hasta Fecha final (YYYY-MM-DD).
     * @return array Listado de adelantos.
     */
    public function getAdelantosConTrabajador(string $desde, string $hasta): array
    {
        return $this->select('adelantos.*, t.nombre_completo as trabajador_nombre, t.rut as trabajador_rut')
                    ->join('trabajadores t', 't.id_trabajador = adelantos.trabajador_id')
                    ->where('adelantos.fecha >=', $desde)
                    ->where('adelantos.fecha <=', $hasta)
                    ->orderBy('adelantos.fecha', 'DESC')
                    ->findAll();
    }
}
