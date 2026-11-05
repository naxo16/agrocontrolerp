<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo de Fundos y Predios Agrícolas
 *
 * Registra los predios donde se realizan las faenas de cosecha y define
 * las tarifas base oficiales por kilo y por jornada.
 *
 * @package App\Models
 */
class FundoModel extends Model
{
    protected $table            = 'fundos';
    protected $primaryKey       = 'id_fundo';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'nombre_fundo',
        'ubicacion',
        'administrador_contacto',
        'tarifa_kilo_base',
        'tarifa_dia_base',
        'is_active'
    ];

    /**
     * Obtiene los fundos con métricas históricas de kilos cosechados y días de faena.
     *
     * @return array Listado de fundos con acumulados.
     */
    public function getFundosConKilosHistoricos(): array
    {
        return $this->select('fundos.*, 
                              COALESCE(SUM(cosecha_registros.kilos), 0) as total_kilos_cosechados,
                              COUNT(DISTINCT cosecha_registros.fecha) as total_dias_faena')
                    ->join('cosecha_registros', 'cosecha_registros.fundo_id = fundos.id_fundo', 'left')
                    ->groupBy('fundos.id_fundo')
                    ->orderBy('fundos.nombre_fundo', 'ASC')
                    ->findAll();
    }

    /**
     * Resuelve un fundo existente por nombre (búsqueda insensible a mayúsculas)
     * o crea uno automáticamente al vuelo sin requerir configuración previa en maestros.
     *
     * @param string|null $nombre Nombre del predio o vacío.
     * @param float $tarifaBase Tarifa por defecto asignada.
     * @return int ID del fundo resuelto o creado.
     */
    public static function resolverOCrearFundo(?string $nombre, float $tarifaBase = 600.0): int
    {
        $nombreLimpio = trim((string)$nombre);
        if ($nombreLimpio === '') {
            $nombreLimpio = 'Predio General';
        }

        $model = new self();
        $existente = $model->where('LOWER(nombre_fundo)', strtolower($nombreLimpio))->first();
        if ($existente) {
            return (int)$existente['id_fundo'];
        }

        $nuevoId = $model->insert([
            'nombre_fundo'           => $nombreLimpio,
            'ubicacion'              => 'Maule Sur',
            'administrador_contacto' => 'En terreno',
            'tarifa_kilo_base'       => $tarifaBase > 0 ? $tarifaBase : 600.0,
            'tarifa_dia_base'        => 28000.0,
            'is_active'              => true
        ]);

        return (int)$nuevoId;
    }
}
