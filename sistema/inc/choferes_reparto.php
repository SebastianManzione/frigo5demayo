<?php

function asegurarAsignacionChoferVehiculoSchema(): void {
    static $asegurado = false;
    if ($asegurado) {
        return;
    }

    $columna = consultar([], "SHOW COLUMNS FROM vehiculos LIKE 'idUsuarioChoferAsignado'");
    if (empty($columna)) {
        consultarNodata("ALTER TABLE vehiculos ADD COLUMN idUsuarioChoferAsignado INT NULL DEFAULT NULL AFTER descripcion");
    }

    $asegurado = true;
}

function obtenerChoferesRepartoAdmin(bool $soloActivos = false): array {
    asegurarAsignacionChoferVehiculoSchema();

    $whereActivo = $soloActivos ? ' AND u.activo = 1' : '';
    return consultar([], "
        SELECT
            u.idUsuario,
            u.nombre,
            u.email,
            u.celular,
            u.activo,
            v.idVehiculo,
            v.patente,
            v.descripcion
        FROM usuario u
        LEFT JOIN vehiculos v ON v.idUsuarioChoferAsignado = u.idUsuario
        WHERE u.rol = 6$whereActivo
        ORDER BY u.activo DESC, u.nombre ASC
    ");
}

function obtenerVehiculosConChoferAsignado(): array {
    asegurarAsignacionChoferVehiculoSchema();

    return consultar([], "
        SELECT
            v.*,
            u.idUsuario,
            u.nombre AS choferNombre,
            u.celular AS choferCelular,
            u.email AS choferEmail,
            u.activo AS choferActivo
        FROM vehiculos v
        LEFT JOIN usuario u ON u.idUsuario = v.idUsuarioChoferAsignado
        ORDER BY v.patente ASC, v.descripcion ASC
    ");
}

function obtenerVehiculoConChoferAsignado(int $idVehiculo): ?array {
    asegurarAsignacionChoferVehiculoSchema();

    $vehiculos = consultar(['idVehiculo' => $idVehiculo], "
        SELECT
            v.*,
            u.idUsuario,
            u.nombre AS choferNombre,
            u.celular AS choferCelular,
            u.email AS choferEmail,
            u.activo AS choferActivo
        FROM vehiculos v
        LEFT JOIN usuario u ON u.idUsuario = v.idUsuarioChoferAsignado
        WHERE v.idVehiculo = :idVehiculo
        LIMIT 1
    ");

    return !empty($vehiculos) ? $vehiculos[0] : null;
}
