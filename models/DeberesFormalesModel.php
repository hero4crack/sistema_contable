<?php
declare(strict_types=1);

namespace Models;

use Core\Database;
use PDO;
use RuntimeException;

/**
 * Modelo de Control y Alertas de Vencimientos de Deberes Formales (Multi-Tenant)
 */
final class DeberesFormalesModel
{
    public const OBLIGACIONES_BASE = [
        'SENIAT_ESTIMADA'        => ['nombre' => 'SENIAT Estimada', 'periodicidad' => 'Trimestral-Anual', 'accion' => 'Declarar y pagar anticipo/estimada en Portal Fiscal SENIAT.'],
        'INCES'                  => ['nombre' => 'INCES', 'periodicidad' => 'Trimestral', 'accion' => 'Declarar aporte patronal (2%) y trabajador (0.5%) en portal INCES.'],
        'RNET'                   => ['nombre' => 'RNET', 'periodicidad' => 'Trimestral', 'accion' => 'Actualizar declaración trimestral laboral ante el MPPPST (RNET).'],
        'USO_CONFORME'           => ['nombre' => 'Uso Conforme', 'periodicidad' => 'Posee / No Posee', 'accion' => 'Solicitar o verificar conformidad de uso en Ingeniería Municipal.'],
        'MANT_LICORES'           => ['nombre' => 'Mantenimiento Licencia Licores', 'periodicidad' => 'Anual', 'accion' => 'Pagar tasa anual de mantenimiento de expendio en Hacienda Municipal.'],
        'MANT_ACTIVIDADES'       => ['nombre' => 'Mantenimiento Lic. Actividades Económicas', 'periodicidad' => 'Anual', 'accion' => 'Pagar mantenimiento anual de licencia en Alcaldía / Hacienda.'],
        'LIC_ACTIVIDADES'        => ['nombre' => 'Licencia de Actividades Económicas', 'periodicidad' => 'Trienio', 'accion' => 'Renovar licencia trienal de actividades económicas en Alcaldía.'],
        'LIC_LICORES'            => ['nombre' => 'Licencia de Licores', 'periodicidad' => 'Trienio', 'accion' => 'Renovar licencia trienal de licores en Hacienda Municipal.'],
        'INMUEBLE'               => ['nombre' => 'Declaración de Inmueble', 'periodicidad' => 'Anual', 'accion' => 'Declarar y pagar impuesto sobre inmuebles urbanos (Solvencia anual).'],
        'PUBLICIDAD'             => ['nombre' => 'Declaración Publicidad y Propaganda', 'periodicidad' => 'Anual', 'accion' => 'Declarar avisos/rótulos comerciales en Alcaldía.'],
        'BOMBEROS'               => ['nombre' => 'Bomberos', 'periodicidad' => 'Anual', 'accion' => 'Solicitar inspección y renovar certificado de Bomberos Municipales.'],
        'MANT_AMBIENTAL'         => ['nombre' => 'Mantenimiento Funcionamiento Ambiental', 'periodicidad' => 'Anual', 'accion' => 'Pagar mantenimiento anual ante Ministerio de Ecosocialismo / Instituto Municipal.'],
        'FUNC_AMBIENTAL'         => ['nombre' => 'Funcionamiento Ambiental', 'periodicidad' => 'Trienio', 'accion' => 'Renovar conformidad/permiso de funcionamiento ambiental.'],
        'PERMISO_SANITARIO'      => ['nombre' => 'Permiso Sanitario', 'periodicidad' => 'Anual-Bienio', 'accion' => 'Renovar permiso sanitario ante Contraloría Sanitaria / MPPS.'],
        'CONTRATO_ARRENDAMIENTO' => ['nombre' => 'Contrato de Arrendamiento', 'periodicidad' => 'Fecha Específica', 'accion' => 'Renovar contrato de arrendamiento notariado para respaldar domicilio.'],
        'SUNAGRO'                => ['nombre' => 'SUNAGRO', 'periodicidad' => 'Única', 'accion' => 'Verificar código/inscripción activa en sistema SICA-SUNAGRO.'],
        'RIF'                    => ['nombre' => 'RIF (Vencimiento)', 'periodicidad' => 'Trienio', 'accion' => 'Actualizar y reimprimir certificado RIF en Portal Fiscal SENIAT.'],
        'SEMATPC_DEFINITIVA'     => ['nombre' => 'Definitiva SEMATPC', 'periodicidad' => 'Mensual', 'accion' => 'Declarar y pagar declaración definitiva mensual ante SEMATPC.'],
        'SEMATPC_ESTIMADA'       => ['nombre' => 'Estimada SEMATPC', 'periodicidad' => 'Trimestral', 'accion' => 'Declarar y pagar declaración estimada trimestral ante SEMATPC.'],
        'ASEO_URBANO_SEMATPC'    => ['nombre' => 'Aseo Urbano (SEMATPC)', 'periodicidad' => 'Mensual', 'accion' => 'Declarar y pagar tasa mensual de aseo urbano ante SEMATPC.'],
        'FAOV_BANAVIH'           => ['nombre' => 'FAOV (BANAVIH)', 'periodicidad' => 'Mensual', 'accion' => 'Declarar y pagar aporte mensual FAOV ante BANAVIH.'],
        'IVSS_SEGURO_SOCIAL'     => ['nombre' => 'IVSS (Seguro Social)', 'periodicidad' => 'Mensual', 'accion' => 'Pagar planilla mensual del Seguro Social (IVSS) y verificar solvencia.'],
        'SEMATPC_INF_ADUANAL'    => ['nombre' => 'Informativa Aduanal (SEMATPC)', 'periodicidad' => 'Anual', 'accion' => 'Presentar declaración informativa anual aduanal ante SEMATPC.'],
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->asegurarTabla();
    }

    private function asegurarTabla(): void
    {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS `deberes_formales` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `empresa_id` INT UNSIGNED NOT NULL,
              `codigo_obligacion` VARCHAR(40) NOT NULL,
              `nombre_obligacion` VARCHAR(120) NOT NULL,
              `periodicidad` VARCHAR(40) NOT NULL,
              `estatus` ENUM('VIGENTE', 'POR_VERIFICAR', 'PRONTO_VENCER', 'VENCIDO', 'NO_APLICA', 'SIN_SOPORTE') NOT NULL DEFAULT 'POR_VERIFICAR',
              `fecha_vencimiento` DATE NULL DEFAULT NULL,
              `observacion` VARCHAR(255) NULL DEFAULT NULL,
              `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uk_df_emp_cod` (`empresa_id`, `codigo_obligacion`),
              KEY `idx_df_vencimiento` (`empresa_id`, `estatus`, `fecha_vencimiento`),
              CONSTRAINT `fk_df_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $colRen = $this->db->query("SHOW COLUMNS FROM `deberes_formales` LIKE 'fecha_renovacion'")->fetch();
        if (!$colRen) {
            $this->db->exec("ALTER TABLE `deberes_formales` ADD COLUMN `fecha_renovacion` DATE NULL DEFAULT NULL AFTER `fecha_vencimiento`");
        }
        $colSop = $this->db->query("SHOW COLUMNS FROM `deberes_formales` LIKE 'soporte_path'")->fetch();
        if (!$colSop) {
            $this->db->exec("ALTER TABLE `deberes_formales` ADD COLUMN `soporte_path` VARCHAR(255) NULL DEFAULT NULL AFTER `observacion`");
        }
        $colAct = $this->db->query("SHOW COLUMNS FROM `deberes_formales` LIKE 'activo'")->fetch();
        if (!$colAct) {
            $this->db->exec("ALTER TABLE `deberes_formales` ADD COLUMN `activo` TINYINT(1) NOT NULL DEFAULT 1 AFTER `soporte_path`");
        }
        $colUsr = $this->db->query("SHOW COLUMNS FROM `deberes_formales` LIKE 'usuario_portal'")->fetch();
        if (!$colUsr) {
            $this->db->exec("ALTER TABLE `deberes_formales` ADD COLUMN `usuario_portal` VARCHAR(120) NULL DEFAULT NULL AFTER `observacion`");
        }
        $colClv = $this->db->query("SHOW COLUMNS FROM `deberes_formales` LIKE 'clave_portal'")->fetch();
        if (!$colClv) {
            $this->db->exec("ALTER TABLE `deberes_formales` ADD COLUMN `clave_portal` VARCHAR(150) NULL DEFAULT NULL AFTER `usuario_portal`");
        }
    }

    private function inicializarEmpresa(int $empresaId): void
    {
        $stmt = $this->db->prepare(
            "INSERT IGNORE INTO deberes_formales (empresa_id, codigo_obligacion, nombre_obligacion, periodicidad, estatus)
             VALUES (:empresa_id, :codigo, :nombre, :periodicidad, 'POR_VERIFICAR')"
        );
        foreach (self::OBLIGACIONES_BASE as $codigo => $info) {
            $stmt->execute([
                ':empresa_id'   => $empresaId,
                ':codigo'       => $codigo,
                ':nombre'       => $info['nombre'],
                ':periodicidad' => $info['periodicidad'],
            ]);
        }
    }

    public function listarPorEmpresa(int $empresaId): array
    {
        $this->inicializarEmpresa($empresaId);

        $stmt = $this->db->prepare(
            'SELECT * FROM deberes_formales WHERE empresa_id = :empresa_id AND activo = 1 ORDER BY id ASC'
        );
        $stmt->execute([':empresa_id' => $empresaId]);
        $rows = $stmt->fetchAll();

        $hoy = date('Y-m-d');
        $limitePronto = date('Y-m-d', strtotime('+30 days'));

        foreach ($rows as &$row) {
            $cod = (string)$row['codigo_obligacion'];
            $row['accion_requerida'] = self::OBLIGACIONES_BASE[$cod]['accion'] ?? '';
            $row['estatus_efectivo'] = $this->calcularEstatusEfectivo(
                (string)$row['estatus'],
                $row['fecha_vencimiento'] ?? null,
                $hoy,
                $limitePronto
            );
        }
        unset($row);

        return $rows;
    }

    private function calcularEstatusEfectivo(
        string $estatusGuardado,
        ?string $fechaVenc,
        string $hoy,
        string $limitePronto
    ): string {
        if (in_array($estatusGuardado, ['NO_APLICA', 'SIN_SOPORTE'], true)) {
            return $estatusGuardado;
        }
        if ($fechaVenc !== null && $fechaVenc !== '') {
            if ($fechaVenc < $hoy) {
                return 'VENCIDO';
            }
            if ($fechaVenc <= $limitePronto) {
                return 'PRONTO_VENCER';
            }
        }
        return $estatusGuardado;
    }

    public function guardarObligacion(int $empresaId, array $datos): void
    {
        $codigo        = trim((string)($datos['codigo_obligacion'] ?? ''));
        $estatus       = strtoupper(trim((string)($datos['estatus'] ?? 'POR_VERIFICAR')));
        $fechaVenc     = trim((string)($datos['fecha_vencimiento'] ?? ''));
        $fechaRenov    = trim((string)($datos['fecha_renovacion'] ?? ''));
        $observacion   = trim((string)($datos['observacion'] ?? ''));
        $usuarioPortal = trim((string)($datos['usuario_portal'] ?? ''));
        $clavePortal   = trim((string)($datos['clave_portal'] ?? ''));
        $soportePath   = trim((string)($datos['soporte_path'] ?? ''));

        $this->inicializarEmpresa($empresaId);

        if (!isset(self::OBLIGACIONES_BASE[$codigo])) {
            $stmtChk = $this->db->prepare(
                'SELECT id FROM deberes_formales WHERE empresa_id = :empresa_id AND codigo_obligacion = :codigo LIMIT 1'
            );
            $stmtChk->execute([':empresa_id' => $empresaId, ':codigo' => $codigo]);
            if (!$stmtChk->fetch()) {
                throw new RuntimeException('Obligación formal no reconocida.');
            }
        }
        if (!in_array($estatus, ['VIGENTE', 'POR_VERIFICAR', 'PRONTO_VENCER', 'VENCIDO', 'NO_APLICA', 'SIN_SOPORTE'], true)) {
            $estatus = 'POR_VERIFICAR';
        }
        if ($fechaVenc !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaVenc)) {
            throw new RuntimeException('La fecha de vencimiento debe tener formato AAAA-MM-DD.');
        }
        if ($fechaRenov !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaRenov)) {
            throw new RuntimeException('La fecha de renovación debe tener formato AAAA-MM-DD.');
        }

        if ($soportePath !== '') {
            $stmt = $this->db->prepare(
                'UPDATE deberes_formales
                 SET estatus = :estatus,
                     fecha_vencimiento = :fecha_vencimiento,
                     fecha_renovacion = :fecha_renovacion,
                     observacion = :observacion,
                     usuario_portal = :usuario_portal,
                     clave_portal = :clave_portal,
                     soporte_path = :soporte_path
                 WHERE empresa_id = :empresa_id AND codigo_obligacion = :codigo'
            );
            $stmt->execute([
                ':estatus'           => $estatus,
                ':fecha_vencimiento' => $fechaVenc !== '' ? $fechaVenc : null,
                ':fecha_renovacion'  => $fechaRenov !== '' ? $fechaRenov : null,
                ':observacion'       => $observacion !== '' ? mb_substr($observacion, 0, 255) : null,
                ':usuario_portal'    => $usuarioPortal !== '' ? mb_substr($usuarioPortal, 0, 120) : null,
                ':clave_portal'      => $clavePortal !== '' ? mb_substr($clavePortal, 0, 150) : null,
                ':soporte_path'      => $soportePath,
                ':empresa_id'        => $empresaId,
                ':codigo'            => $codigo,
            ]);
        } else {
            $stmt = $this->db->prepare(
                'UPDATE deberes_formales
                 SET estatus = :estatus,
                     fecha_vencimiento = :fecha_vencimiento,
                     fecha_renovacion = :fecha_renovacion,
                     observacion = :observacion,
                     usuario_portal = :usuario_portal,
                     clave_portal = :clave_portal
                 WHERE empresa_id = :empresa_id AND codigo_obligacion = :codigo'
            );
            $stmt->execute([
                ':estatus'           => $estatus,
                ':fecha_vencimiento' => $fechaVenc !== '' ? $fechaVenc : null,
                ':fecha_renovacion'  => $fechaRenov !== '' ? $fechaRenov : null,
                ':observacion'       => $observacion !== '' ? mb_substr($observacion, 0, 255) : null,
                ':usuario_portal'    => $usuarioPortal !== '' ? mb_substr($usuarioPortal, 0, 120) : null,
                ':clave_portal'      => $clavePortal !== '' ? mb_substr($clavePortal, 0, 150) : null,
                ':empresa_id'        => $empresaId,
                ':codigo'            => $codigo,
            ]);
        }
    }

    public function agregarObligacion(int $empresaId, array $datos): string
    {
        $nombre        = trim((string)($datos['nombre_obligacion'] ?? ''));
        $periodicidad  = trim((string)($datos['periodicidad'] ?? 'Mensual'));
        $estatus       = strtoupper(trim((string)($datos['estatus'] ?? 'POR_VERIFICAR')));
        $fechaVenc     = trim((string)($datos['fecha_vencimiento'] ?? ''));
        $observacion   = trim((string)($datos['observacion'] ?? ''));
        $usuarioPortal = trim((string)($datos['usuario_portal'] ?? ''));
        $clavePortal   = trim((string)($datos['clave_portal'] ?? ''));

        if ($nombre === '') {
            throw new RuntimeException('Debe indicar el nombre del deber formal.');
        }
        if ($periodicidad === '') {
            $periodicidad = 'Mensual';
        }
        if (!in_array($estatus, ['VIGENTE', 'POR_VERIFICAR', 'PRONTO_VENCER', 'VENCIDO', 'NO_APLICA', 'SIN_SOPORTE'], true)) {
            $estatus = 'POR_VERIFICAR';
        }
        if ($fechaVenc !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaVenc)) {
            throw new RuntimeException('La fecha de vencimiento debe tener formato AAAA-MM-DD.');
        }

        // Si coincide con una obligación base desactivada, reactivarla
        foreach (self::OBLIGACIONES_BASE as $codBase => $info) {
            if (mb_strtolower($info['nombre']) === mb_strtolower($nombre)) {
                $stmtReact = $this->db->prepare(
                    'UPDATE deberes_formales
                     SET activo = 1, periodicidad = :periodicidad, estatus = :estatus,
                         fecha_vencimiento = :fecha_vencimiento, observacion = :observacion,
                         usuario_portal = :usuario_portal, clave_portal = :clave_portal
                     WHERE empresa_id = :empresa_id AND codigo_obligacion = :codigo'
                );
                $stmtReact->execute([
                    ':periodicidad'      => mb_substr($periodicidad, 0, 40),
                    ':estatus'           => $estatus,
                    ':fecha_vencimiento' => $fechaVenc !== '' ? $fechaVenc : null,
                    ':observacion'       => $observacion !== '' ? mb_substr($observacion, 0, 255) : null,
                    ':usuario_portal'    => $usuarioPortal !== '' ? mb_substr($usuarioPortal, 0, 120) : null,
                    ':clave_portal'      => $clavePortal !== '' ? mb_substr($clavePortal, 0, 150) : null,
                    ':empresa_id'        => $empresaId,
                    ':codigo'            => $codBase,
                ]);
                return $codBase;
            }
        }

        $codigo = 'CUSTOM_' . strtoupper(bin2hex(random_bytes(4)));
        $stmt = $this->db->prepare(
            'INSERT INTO deberes_formales
             (empresa_id, codigo_obligacion, nombre_obligacion, periodicidad, estatus, fecha_vencimiento, observacion, usuario_portal, clave_portal, activo)
             VALUES (:empresa_id, :codigo, :nombre, :periodicidad, :estatus, :fecha_vencimiento, :observacion, :usuario_portal, :clave_portal, 1)'
        );
        $stmt->execute([
            ':empresa_id'        => $empresaId,
            ':codigo'            => $codigo,
            ':nombre'            => mb_substr($nombre, 0, 120),
            ':periodicidad'      => mb_substr($periodicidad, 0, 40),
            ':estatus'           => $estatus,
            ':fecha_vencimiento' => $fechaVenc !== '' ? $fechaVenc : null,
            ':observacion'       => $observacion !== '' ? mb_substr($observacion, 0, 255) : null,
            ':usuario_portal'    => $usuarioPortal !== '' ? mb_substr($usuarioPortal, 0, 120) : null,
            ':clave_portal'      => $clavePortal !== '' ? mb_substr($clavePortal, 0, 150) : null,
        ]);

        return $codigo;
    }

    public function quitarObligacion(int $empresaId, string $codigo): void
    {
        $codigo = trim($codigo);
        if ($codigo === '') {
            throw new RuntimeException('Código de obligación inválido.');
        }

        if (str_starts_with($codigo, 'CUSTOM_')) {
            $stmt = $this->db->prepare(
                'DELETE FROM deberes_formales WHERE empresa_id = :empresa_id AND codigo_obligacion = :codigo'
            );
            $stmt->execute([':empresa_id' => $empresaId, ':codigo' => $codigo]);
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE deberes_formales SET activo = 0 WHERE empresa_id = :empresa_id AND codigo_obligacion = :codigo'
        );
        $stmt->execute([':empresa_id' => $empresaId, ':codigo' => $codigo]);
    }

    /**
     * Marca una obligación como Vigente / Renovado con fecha de renovación y próximo vencimiento
     */
    public function marcarRenovado(
        int $empresaId,
        string $codigo,
        string $fechaRenovacion,
        string $proximoVencimiento,
        string $observacion = ''
    ): void {
        $this->guardarObligacion($empresaId, [
            'codigo_obligacion' => $codigo,
            'estatus'           => 'VIGENTE',
            'fecha_renovacion'  => $fechaRenovacion,
            'fecha_vencimiento' => $proximoVencimiento,
            'observacion'       => $observacion !== '' ? $observacion : ('Renovado el ' . date('d/m/Y', strtotime($fechaRenovacion))),
        ]);
    }

    /**
     * Matriz global de deberes formales de todas las empresas clientes activas
     */
    public function listarMatrizGlobal(): array
    {
        $empresas = $this->db->query(
            'SELECT id, rif, razon_social FROM empresas WHERE activo = 1 ORDER BY razon_social ASC'
        )->fetchAll();

        $matriz = [];
        foreach ($empresas as $emp) {
            $empId = (int)$emp['id'];
            $lista = $this->listarPorEmpresa($empId);
            $porCodigo = [];
            foreach ($lista as $item) {
                $porCodigo[$item['codigo_obligacion']] = $item;
            }
            $matriz[] = [
                'empresa'      => $emp,
                'obligaciones' => $porCodigo,
            ];
        }

        return $matriz;
    }

    /**
     * Retorna alertas de vencimiento (Vencidas o Próximas a Vencer <= 30 días) para el Dashboard
     */
    public function obtenerAlertasVencimiento(int $empresaId): array
    {
        $lista = $this->listarPorEmpresa($empresaId);
        $alertas = [];

        foreach ($lista as $item) {
            if (in_array($item['estatus_efectivo'], ['VENCIDO', 'PRONTO_VENCER'], true)) {
                $alertas[] = $item;
            }
        }

        usort($alertas, static function (array $a, array $b): int {
            return strcmp((string)($a['fecha_vencimiento'] ?? '9999-12-31'), (string)($b['fecha_vencimiento'] ?? '9999-12-31'));
        });

        return $alertas;
    }
}
