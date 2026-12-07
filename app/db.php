<?php
require_once __DIR__ . '/config.php';

function getPDO(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $port = defined('DB_PORT') ? DB_PORT : '3306';
        $dsn = "mysql:host=" . DB_HOST . ";port=" . $port . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }
    return $pdo;
}

function e(?string $str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function badgeEstado(string $estado): string {
    $clase = 'badge-default';
    if ($estado === 'Confirmado por el cliente' || $estado === 'Corroborado por fuentes independientes' || $estado === 'Validado por el usuario') {
        $clase = 'badge-ok';
    } elseif ($estado === 'Sugerido por PREVERIX') {
        $clase = 'badge-ia';
    } elseif ($estado === 'Pendiente o en conflicto') {
        $clase = 'badge-warn';
    }
    return '<span class="badge ' . $clase . '">' . e($estado) . '</span>';
}

function badgeVigencia(string $vigencia): string {
    $clase = match ($vigencia) {
        'vigente con evidencia' => 'badge-ok',
        'vigencia pendiente'    => 'badge-warn',
        'histórico'             => 'badge-hist',
        default                 => 'badge-default',
    };
    return '<span class="badge ' . $clase . '">' . e($vigencia) . '</span>';
}