<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo de Auditoría y Trazabilidad Transaccional
 *
 * Registra en formato JSONB cada alteración sensible de datos (INSERT, UPDATE, DELETE)
 * en el sistema, asegurando trazabilidad contable, usuario responsable e IP de origen.
 *
 * @package App\Models
 */
class AuditoriaLogModel extends Model
{
    protected $table            = 'auditoria_logs';
    protected $primaryKey       = 'id_log';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'tabla_afectada',
        'registro_id',
        'accion',
        'datos_anteriores',
        'datos_nuevos',
        'usuario_id',
        'ip_origen'
    ];

    /**
     * Registra un evento de auditoría en la base de datos.
     *
     * @param string $tabla Nombre de la tabla afectada.
     * @param int $registroId ID de la clave primaria afectada.
     * @param string $accion Tipo de acción (INSERT, UPDATE, DELETE, INSERT_SCAN).
     * @param array|null $anteriores Estado previo de los datos (o null en altas).
     * @param array|null $nuevos Nuevo estado de los datos (o null en eliminaciones).
     * @param int|null $usuarioId ID del usuario que ejecuta la acción.
     * @return void
     */
    public static function log(
        string $tabla,
        int $registroId,
        string $accion,
        ?array $anteriores,
        ?array $nuevos,
        ?int $usuarioId = null
    ): void {
        try {
            $allowedAcciones = [
                'INSERT', 'UPDATE', 'DELETE', 'DEACTIVATE',
                'LOGIN', 'LOGOUT', 'PASSWORD_CHANGE', 'PASSWORD_RESET',
                'AUTH_FAIL', 'AUTH_LOCK'
            ];
            $accionUpper = strtoupper(trim($accion));
            if ($accionUpper === 'SOFT_DELETE' || $accionUpper === 'DESACTIVAR') {
                $accionUpper = 'DEACTIVATE';
            } elseif (!in_array($accionUpper, $allowedAcciones, true)) {
                $accionUpper = 'INSERT';
            }

            $db = \Config\Database::connect();
            $db->table('auditoria_logs')->insert([
                'tabla_afectada'   => $tabla,
                'registro_id'      => $registroId,
                'accion'           => $accionUpper,
                'datos_anteriores' => $anteriores ? json_encode($anteriores, JSON_UNESCAPED_UNICODE) : null,
                'datos_nuevos'     => $nuevos ? json_encode($nuevos, JSON_UNESCAPED_UNICODE) : null,
                'usuario_id'       => $usuarioId,
                'ip_origen'        => service('request')->getIPAddress()
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Fallo al asentar evento en auditoria_logs: ' . $e->getMessage());
        }
    }
}
