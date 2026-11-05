<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo de Trabajadores (Cosechadores de Terreno)
 *
 * Administra el personal de cosecha del sistema ERP.
 * Incluye la validación crítica de identidad nacional chilena mediante el algoritmo Módulo 11.
 *
 * @package App\Models
 */
class TrabajadorModel extends Model
{
    public const REGEX_RUT_CLEAN = '/[^0-9kK]/';
    public const MODALIDAD_DIA   = 'Por día';

    protected $table            = 'trabajadores';
    protected $primaryKey       = 'id_trabajador';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'rut',
        'nombre_completo',
        'telefono',
        'cuadrilla_habitual_id',
        'chofer_habitual_id',
        'modalidad_habitual',
        'is_active',
        'updated_at'
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Obtiene los trabajadores activos con los datos de su cuadrilla, chofer y furgón habitual.
     *
     * @return array Listado de trabajadores con relaciones resueltas.
     */
    public function getActivosConRelaciones(): array
    {
        return $this->select('trabajadores.*, 
                              c.nombre_cuadrilla, 
                              ch.nombre_completo as chofer_nombre, 
                              ch.rut as chofer_rut,
                              ch.tarifa_transporte_defecto,
                              f.patente as furgon_patente,
                              (CASE WHEN ch_propio.id_chofer IS NOT NULL AND ch_propio.is_active = true THEN 1 ELSE 0 END) as es_chofer_propio,
                              ch_propio.id_chofer as id_chofer_propio,
                              f_propio.patente as patente_furgon_propio')
                    ->join('cuadrillas c', 'c.id_cuadrilla = trabajadores.cuadrilla_habitual_id', 'left')
                    ->join('choferes_jefes ch', 'ch.id_chofer = trabajadores.chofer_habitual_id', 'left')
                    ->join('choferes_jefes ch_propio', 'ch_propio.rut = trabajadores.rut', 'left')
                    ->join('furgones f', 'f.chofer_habitual_id = ch.id_chofer', 'left')
                    ->join('furgones f_propio', 'f_propio.chofer_habitual_id = ch_propio.id_chofer', 'left')
                    ->where('trabajadores.is_active', true)
                    ->orderBy('trabajadores.nombre_completo', 'ASC')
                    ->findAll();
    }

    /**
     * Obtiene los trabajadores activos pertenecientes a un Chofer específico.
     *
     * @param int $choferId Identificador del chofer.
     * @return array Listado de cosechadores del chofer.
     */
    public function getIntegrantesPorChofer(int $choferId): array
    {
        return $this->where('chofer_habitual_id', $choferId)
                    ->where('is_active', true)
                    ->orderBy('nombre_completo', 'ASC')
                    ->findAll();
    }

    /**
     * Asigna masivamente un grupo de cosechadores a un Chofer y su Cuadrilla.
     *
     * @param array $trabajadorIds Array de IDs de trabajadores.
     * @param int|null $choferId ID del chofer de destino (o null/0 para desvincular).
     * @return int Cantidad de trabajadores actualizados.
     */
    public function asignarChoferMasivo(array $trabajadorIds, ?int $choferId): int
    {
        $idsLimpios = array_values(array_filter(array_map('intval', $trabajadorIds), fn($id) => $id > 0));
        if (empty($idsLimpios)) {
            return 0;
        }

        $cuadrillaId = null;
        if (!empty($choferId) && $choferId > 0) {
            $cuadrillaModel = new CuadrillaModel();
            $cuad = $cuadrillaModel->where('jefe_chofer_id', $choferId)->first();
            if ($cuad) {
                $cuadrillaId = (int)$cuad['id_cuadrilla'];
            } else {
                $choferModel = new ChoferJefeModel();
                $chData = $choferModel->find($choferId);
                if ($chData) {
                    $nombreCuad = 'Cuadrilla ' . $chData['nombre_completo'];
                    $cuadrillaModel->insert([
                        'nombre_cuadrilla' => $nombreCuad,
                        'jefe_chofer_id'   => $choferId,
                        'is_active'        => true
                    ]);
                    $cuadrillaId = (int)$cuadrillaModel->getInsertID();
                }
            }
        }

        $payload = [
            'chofer_habitual_id'    => ($choferId && $choferId > 0) ? $choferId : null,
            'cuadrilla_habitual_id' => $cuadrillaId,
            'updated_at'            => date('Y-m-d H:i:s')
        ];

        return $this->whereIn('id_trabajador', $idsLimpios)->set($payload)->update();
    }

    /**
     * Alterna de forma ágil el rol de Chofer / Conductor de un cosechador.
     *
     * @param int $trabajadorId Identificador del cosechador.
     * @param string|null $patente Patente opcional de furgón.
     * @return array [es_chofer, mensaje, chofer_id]
     */
    public function toggleEstadoChofer(int $trabajadorId, ?string $patente = null): array
    {
        $trabajador = $this->find($trabajadorId);
        if (!$trabajador) {
            throw new \RuntimeException('Trabajador no encontrado.');
        }

        $choferModel = new ChoferJefeModel();
        $cuadrillaModel = new CuadrillaModel();
        $furgonModel = new FurgonModel();

        // Buscar si ya tiene registro en choferes_jefes por su RUT
        $choferExistente = $choferModel->where('rut', $trabajador['rut'])->first();
        $isChoferActivo = $choferExistente && in_array($choferExistente['is_active'], [true, 't', '1', 1], true);

        // Si ya es chofer activo, lo desactivamos como chofer
        if ($isChoferActivo) {
            $choferModel->update($choferExistente['id_chofer'], ['is_active' => false]);
            AuditoriaLogModel::log('choferes_jefes', $choferExistente['id_chofer'], 'UPDATE', $choferExistente, ['is_active' => false, 'accion' => 'quitar_rol_chofer']);

            // Si el trabajador se tenía a sí mismo asignado como chofer habitual, limpiamos
            if ((int)$trabajador['chofer_habitual_id'] === (int)$choferExistente['id_chofer']) {
                $this->update($trabajadorId, ['chofer_habitual_id' => null]);
            }

            return [
                'es_chofer' => false,
                'chofer_id' => (int)$choferExistente['id_chofer'],
                'mensaje'   => "Se removió el rol de Chofer a {$trabajador['nombre_completo']}."
            ];
        }

        // Si NO es chofer o estaba inactivo, lo activamos o creamos
        $choferId = 0;
        if ($choferExistente) {
            $choferId = (int)$choferExistente['id_chofer'];
            $choferModel->update($choferId, [
                'nombre_completo'           => $trabajador['nombre_completo'],
                'telefono'                  => $trabajador['telefono'] ?: $choferExistente['telefono'],
                'tarifa_transporte_defecto' => 0.0,
                'is_active'                 => true
            ]);
        } else {
            $choferModel->insert([
                'rut'                       => $trabajador['rut'],
                'nombre_completo'           => $trabajador['nombre_completo'],
                'telefono'                  => $trabajador['telefono'] ?: null,
                'tarifa_transporte_defecto' => 0.0,
                'is_active'                 => true
            ]);
            $choferId = (int)$choferModel->getInsertID();
        }

        // Asegurar cuadrilla
        $cuadrilla = $cuadrillaModel->where('jefe_chofer_id', $choferId)->first();
        if ($cuadrilla) {
            $cuadrillaId = (int)$cuadrilla['id_cuadrilla'];
            if (empty($cuadrilla['is_active'])) {
                $cuadrillaModel->update($cuadrillaId, ['is_active' => true]);
            }
        } else {
            $nombreCuad = 'Cuadrilla ' . $trabajador['nombre_completo'];
            $cuadrillaModel->insert([
                'nombre_cuadrilla' => $nombreCuad,
                'jefe_chofer_id'   => $choferId,
                'is_active'        => true
            ]);
            $cuadrillaId = (int)$cuadrillaModel->getInsertID();
        }

        // Furgón opcional
        if (!empty($patente)) {
            $patente = strtoupper(trim($patente));
            $furgon = $furgonModel->where('patente', $patente)->first();
            if ($furgon) {
                $furgonModel->update($furgon['id_furgon'], ['chofer_habitual_id' => $choferId, 'is_active' => true]);
            } else {
                $furgonModel->insert([
                    'patente'             => $patente,
                    'marca_modelo'        => 'Furgón ' . $patente,
                    'capacidad_pasajeros' => 15,
                    'chofer_habitual_id'  => $choferId,
                    'is_active'           => true
                ]);
            }
        }

        // Vincular al propio cosechador a su chofer y cuadrilla
        $this->update($trabajadorId, [
            'chofer_habitual_id'    => $choferId,
            'cuadrilla_habitual_id' => $cuadrillaId
        ]);

        AuditoriaLogModel::log('choferes_jefes', $choferId, 'INSERT', null, [
            'origen' => 'promocion_cosechador_a_chofer',
            'rut'    => $trabajador['rut'],
            'nombre' => $trabajador['nombre_completo']
        ]);

        return [
            'es_chofer' => true,
            'chofer_id' => $choferId,
            'mensaje'   => "Se promovió a {$trabajador['nombre_completo']} como Chofer y Jefe de Cuadrilla exitosamente."
        ];
    }

    /**
     * Valida el formato y el dígito verificador del RUT chileno (Algoritmo Módulo 11).
     *
     * @param string $rut Cadena con el RUT (con o sin puntos y guión).
     * @return bool True si el dígito verificador coincide exactamente, False si no.
     */
    public static function validarRutChileno(string $rut): bool
    {
        $rutLimpio = preg_replace(self::REGEX_RUT_CLEAN, '', $rut);
        if (strlen($rutLimpio) < 8 || strlen($rutLimpio) > 9) {
            return false;
        }

        $cuerpo = substr($rutLimpio, 0, -1);
        $dv     = strtoupper(substr($rutLimpio, -1));

        $suma = 0;
        $multiplicador = 2;

        for ($i = strlen($cuerpo) - 1; $i >= 0; $i--) {
            $suma += ((int)$cuerpo[$i]) * $multiplicador;
            $multiplicador = ($multiplicador === 7) ? 2 : $multiplicador + 1;
        }

        $resto = 11 - ($suma % 11);
        $dvEsperado = ($resto === 11) ? '0' : (($resto === 10) ? 'K' : (string)$resto);

        return $dv === $dvEsperado;
    }

    /**
     * Calcula el dígito verificador canónico (Módulo 11) para un cuerpo numérico de RUT.
     *
     * @param int|string $cuerpo Número del RUT sin DV ni puntos.
     * @return string Dígito verificador ('0'..'9' o 'K').
     */
    public static function calcularDvRut(int|string $cuerpo): string
    {
        $cuerpoStr = preg_replace('/[^0-9]/', '', (string)$cuerpo);
        if (empty($cuerpoStr)) return '0';

        $suma = 0;
        $multiplicador = 2;
        for ($i = strlen($cuerpoStr) - 1; $i >= 0; $i--) {
            $suma += ((int)$cuerpoStr[$i]) * $multiplicador;
            $multiplicador = ($multiplicador === 7) ? 2 : $multiplicador + 1;
        }
        $resto = 11 - ($suma % 11);
        return ($resto === 11) ? '0' : (($resto === 10) ? 'K' : (string)$resto);
    }

    /**
     * Formatea un RUT chileno al estándar canónico con puntos y guión (XX.XXX.XXX-X).
     *
     * @param string $rut Cadena con el RUT (limpio o con caracteres varios).
     * @return string RUT formateado o la misma cadena si no es convertible.
     */
    public static function formatearRutChileno(string $rut): string
    {
        $rutLimpio = preg_replace(self::REGEX_RUT_CLEAN, '', $rut);
        if (strlen($rutLimpio) < 8 || strlen($rutLimpio) > 9) {
            return trim($rut);
        }

        $cuerpo = substr($rutLimpio, 0, -1);
        $dv     = strtoupper(substr($rutLimpio, -1));

        return number_format((int)$cuerpo, 0, '', '.') . '-' . $dv;
    }

    /**
     * Formatea un número de celular chileno al estándar nacional (+56 9 XXXX XXXX).
     *
     * @param string|null $telefono Cadena con el teléfono.
     * @return string|null Teléfono formateado o null si viene vacío.
     */
    public static function formatearTelefonoChileno(?string $telefono): ?string
    {
        if (empty($telefono)) {
            return null;
        }

        $digitos = preg_replace('/[^0-9]/', '', $telefono);
        if (empty($digitos)) {
            return null;
        }

        // Si inicia con el código de país chileno 56
        if (str_starts_with($digitos, '56') && strlen($digitos) === 11) {
            $digitos = substr($digitos, 2);
        }

        // Móvil estándar 9 dígitos (inicia con 9)
        if (strlen($digitos) === 9 && str_starts_with($digitos, '9')) {
            return '+56 9 ' . substr($digitos, 1, 4) . ' ' . substr($digitos, 5, 4);
        }

        // 8 dígitos (sin el 9 inicial)
        if (strlen($digitos) === 8) {
            return '+56 9 ' . substr($digitos, 0, 4) . ' ' . substr($digitos, 4, 4);
        }

        // Si tiene 9 dígitos pero no parte con 9, o longitud distinta, devolver limpio
        return (strlen($digitos) >= 8) ? ('+56 ' . $digitos) : $digitos;
    }

    /**
     * Resuelve un trabajador existente por RUT o Nombre, reactivándolo si estaba inactivo,
     * o creándolo automáticamente si no existe para garantizar que ningún registro de faena se pierda.
     *
     * @param string|null $nombre Nombre del trabajador.
     * @param string|null $rut RUT informado (opcional).
     * @param int|null $choferId Chofer/Jefe asociado (opcional).
     * @param string $modalidad Modalidad (self::MODALIDAD_DIA, 'Por kilo', 'A trato').
     * @return int ID del trabajador resuelto o creado (0 si no se pudo determinar).
     */
    public static function resolverOCrearTrabajador(?string $nombre, ?string $rut = null, ?int $choferId = null, string $modalidad = self::MODALIDAD_DIA): int
    {
        $nombreLimpio = trim((string)$nombre);
        if ($nombreLimpio === '') {
            return 0;
        }

        $model = new self();
        $rutLimpio = $rut ? preg_replace(self::REGEX_RUT_CLEAN, '', strtoupper($rut)) : '';
        $idResuelto = 0;

        // 1. Buscar por RUT si viene disponible
        if (!empty($rutLimpio) && strlen($rutLimpio) >= 7) {
            $rutFormateado = self::formatearRutChileno($rutLimpio);
            $existente = $model->where('rut', $rutFormateado)
                               ->orWhere("REPLACE(REPLACE(rut, '.', ''), '-', '')", $rutLimpio)
                               ->first();
            if ($existente) {
                if (!$existente['is_active']) {
                    $model->update($existente['id_trabajador'], ['is_active' => true]);
                }
                $idResuelto = (int)$existente['id_trabajador'];
            }
        }

        // 2. Buscar por nombre_completo (sin tildes ni mayúsculas) si aún no se resuelve
        if ($idResuelto === 0) {
            $nomNorm = \App\Libraries\PlanillaParser::normalizarTexto($nombreLimpio);
            $todos = $model->findAll();
            foreach ($todos as $t) {
                $tNorm = \App\Libraries\PlanillaParser::normalizarTexto($t['nombre_completo']);
                if ($tNorm === $nomNorm || str_contains($tNorm, $nomNorm) || str_contains($nomNorm, $tNorm)) {
                    if (!$t['is_active']) {
                        $model->update($t['id_trabajador'], ['is_active' => true]);
                    }
                    if (!empty($rutLimpio) && (empty($t['rut']) || str_starts_with($t['rut'], 'PROV-') || $t['rut'] === 'Pendiente Registro')) {
                        $model->update($t['id_trabajador'], ['rut' => self::formatearRutChileno($rutLimpio)]);
                    }
                    $idResuelto = (int)$t['id_trabajador'];
                    break;
                }
            }
        }

        // 3. Si no existe, verificar si existe un chofer con este nombre para tomar su RUT y cuadrilla
        if ($idResuelto === 0) {
            $cuadrillaId = null;
            if (empty($rutLimpio)) {
                $choferModel = new ChoferJefeModel();
                $chofer = $choferModel->where('LOWER(nombre_completo)', strtolower($nombreLimpio))->first();
                if ($chofer) {
                    if (!empty($chofer['rut'])) {
                        $rutLimpio = preg_replace(self::REGEX_RUT_CLEAN, '', strtoupper($chofer['rut']));
                    }
                    if (!$choferId) {
                        $choferId = (int)$chofer['id_chofer'];
                    }
                }
            }

            if ($choferId && $choferId > 0) {
                $cuadModel = new CuadrillaModel();
                $cuad = $cuadModel->where('jefe_chofer_id', $choferId)->first();
                if ($cuad) {
                    $cuadrillaId = (int)$cuad['id_cuadrilla'];
                }
            }

            // Si no hay RUT, generar un RUT válido provisional con Módulo 11 para no quebrar constraints
            if (empty($rutLimpio) || strlen($rutLimpio) < 7) {
                $cuerpo = (int)(abs(crc32($nombreLimpio)) % 80000000 + 10000000);
                $dv = self::calcularDvRut($cuerpo);
                $rutFinal = self::formatearRutChileno($cuerpo . $dv);
            } else {
                $rutFinal = self::formatearRutChileno($rutLimpio);
            }

            // Verificar colisión del RUT generado
            $colision = $model->where('rut', $rutFinal)->first();
            if ($colision) {
                if (!$colision['is_active']) {
                    $model->update($colision['id_trabajador'], ['is_active' => true]);
                }
                $idResuelto = (int)$colision['id_trabajador'];
            } else {
                $nuevoId = $model->insert([
                    'rut'                   => $rutFinal,
                    'nombre_completo'       => mb_strtoupper($nombreLimpio, 'UTF-8'),
                    'modalidad_habitual'    => in_array($modalidad, ['Por kilo', self::MODALIDAD_DIA, 'A trato'], true) ? $modalidad : self::MODALIDAD_DIA,
                    'chofer_habitual_id'    => ($choferId && $choferId > 0) ? $choferId : null,
                    'cuadrilla_habitual_id' => $cuadrillaId,
                    'is_active'             => true
                ]);
                $idResuelto = (int)$nuevoId;
            }
        }

        return $idResuelto;
    }

    /**
     * Sanitiza una cadena de texto eliminando etiquetas HTML, scripts y caracteres de control.
     *
     * @param string $texto Texto a sanitizar.
     * @param int $maxLen Longitud máxima permitida.
     * @return string Texto seguro y recortado.
     */
    public static function sanitizarCadena(string $texto, int $maxLen = 100): string
    {
        $limpio = strip_tags($texto);
        $limpio = preg_replace('/[\x00-\x1F\x7F]/u', '', $limpio);
        $limpio = trim($limpio);
        if (mb_strlen($limpio) > $maxLen) {
            $limpio = mb_substr($limpio, 0, $maxLen);
        }
        return $limpio;
    }
}
