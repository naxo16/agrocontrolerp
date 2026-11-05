<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo de Registros de Cosecha (Báscula y Pesajes)
 *
 * Almacena de manera inmutable las transacciones de pesaje diario de cada cosechador.
 * Preserva congelada la tarifa unitaria y el descuento de transporte del momento de la faena.
 *
 * @package App\Models
 */
class CosechaRegistroModel extends Model
{
    protected $table            = 'cosecha_registros';
    protected $primaryKey       = 'id_registro';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'fecha',
        'trabajador_id',
        'fundo_id',
        'cuadrilla_id',
        'chofer_id',
        'furgon_id',
        'modalidad',
        'kilos',
        'dias_trabajados',
        'monto_trato',
        'tarifa_aplicada',
        'pago_bruto',
        'descuento_furgon',
        'liquido_dia',
        'origen_ingreso',
        'is_active',
        'creado_por_usuario_id'
    ];

    protected $useTimestamps = false;

    /**
     * Consulta registros detallados de cosecha para un intervalo de fechas con filtros opcionales.
     *
     * @param string $desde Fecha inicial (YYYY-MM-DD).
     * @param string $hasta Fecha final (YYYY-MM-DD).
     * @param int|null $fundoId Filtrar por predio específico.
     * @param int|null $cuadrillaId Filtrar por cuadrilla específica.
     * @return array Listado detallado de registros con nombres de trabajadores, fundos y cuadrillas.
     */
    public function getDetallePorRango(string $desde, string $hasta, ?int $fundoId = null, ?int $cuadrillaId = null): array
    {
        $builder = $this->select('cosecha_registros.*, 
                                  t.nombre_completo as trabajador_nombre, 
                                  t.rut as trabajador_rut,
                                  f.nombre_fundo,
                                  c.nombre_cuadrilla,
                                  ch.nombre_completo as chofer_nombre,
                                  fur.patente as furgon_patente')
                        ->join('trabajadores t', 't.id_trabajador = cosecha_registros.trabajador_id')
                        ->join('fundos f', 'f.id_fundo = cosecha_registros.fundo_id', 'left')
                        ->join('cuadrillas c', 'c.id_cuadrilla = cosecha_registros.cuadrilla_id', 'left')
                        ->join('choferes_jefes ch', 'ch.id_chofer = cosecha_registros.chofer_id', 'left')
                        ->join('furgones fur', 'fur.id_furgon = cosecha_registros.furgon_id', 'left')
                        ->where('cosecha_registros.is_active', true)
                        ->where('cosecha_registros.fecha >=', $desde)
                        ->where('cosecha_registros.fecha <=', $hasta);

        if ($fundoId) {
            $builder->where('cosecha_registros.fundo_id', $fundoId);
        }
        if ($cuadrillaId) {
            $builder->where('cosecha_registros.cuadrilla_id', $cuadrillaId);
        }

        return $builder->orderBy('cosecha_registros.fecha', 'ASC')
                       ->orderBy('t.nombre_completo', 'ASC')
                       ->findAll();
    }
}
