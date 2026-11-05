<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\TrabajadorModel;
use App\Models\ChoferJefeModel;
use App\Models\CuadrillaModel;

/**
 * Servicio de Dominio: Gestión y Ciclo de Vida de Trabajadores y Cosechadores
 *
 * Desacopla la lógica de negocio de los controladores HTTP y centraliza:
 * - Consulta de trabajadores activos con furgones y cuadrillas resueltas.
 * - Resolución y auto-alta inteligente según RUT chileno o similitud fonética.
 * - Asociación dinámica con choferes / capataces.
 *
 * @package App\Services
 */
class TrabajadorService
{
    protected TrabajadorModel $trabajadorModel;

    public function __construct(?TrabajadorModel $trabajadorModel = null)
    {
        $this->trabajadorModel = $trabajadorModel ?? new TrabajadorModel();
    }

    /**
     * Obtiene todos los trabajadores activos con sus relaciones de furgón, chofer y cuadrilla.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActivosConRelaciones(): array
    {
        return $this->trabajadorModel->getActivosConRelaciones();
    }

    /**
     * Obtiene los integrantes activos asignados a un chofer / capataz específico.
     *
     * @param int $choferId ID del chofer.
     * @return array<int, array<string, mixed>>
     */
    public function getIntegrantesPorChofer(int $choferId): array
    {
        return $this->trabajadorModel->getIntegrantesPorChofer($choferId);
    }

    /**
     * Resuelve un trabajador existente o lo crea de manera segura e idempotente.
     * Si el trabajador existía en estado inactivo, lo reactiva automáticamente.
     *
     * @param string|null $nombre Nombre completo del cosechador.
     * @param string|null $rut RUT nacional (opcional).
     * @param int|null $choferId Chofer asignado (opcional).
     * @param string $modalidad Modalidad de pago habitual ('Por día', 'Por kilo', 'A trato').
     * @return int ID del trabajador resuelto o creado.
     */
    public function resolverOCrear(?string $nombre, ?string $rut = null, ?int $choferId = null, string $modalidad = 'Por día'): int
    {
        return TrabajadorModel::resolverOCrearTrabajador($nombre, $rut, $choferId, $modalidad);
    }

    /**
     * Reactiva a un trabajador inactivo en el sistema.
     *
     * @param int $trabajadorId
     * @return bool
     */
    public function activar(int $trabajadorId): bool
    {
        return (bool)$this->trabajadorModel->update($trabajadorId, ['is_active' => true]);
    }
}
