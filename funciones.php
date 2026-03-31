<?php
// Limpieza de inputs para evitar XSS/Inyecciones básicas
function limpiar($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Formateador de tiempo humano (Ej: "hace 5 minutos")
function tiempo_hace($fecha) {
    $timestamp = strtotime($fecha);
    $diferencia = time() - $timestamp;
    
    if ($diferencia < 60) return "ahora mismo";
    if ($diferencia < 3600) return "hace " . round($diferencia / 60) . " min";
    if ($diferencia < 86400) return "hace " . round($diferencia / 3600) . " horas";
    return date("d/m/Y", $timestamp);
}

// Generador de Token de Seguridad (6 dígitos para pedidos)
function generarTokenPedido() {
    return str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
}

// Validador de Roles para proteger carpetas
function permitirSolo($roles_permitidos) {
    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['rol'], $roles_permitidos)) {
        header("Location: " . BASE_URL . "login.php?error=acceso_denegado");
        exit();
    }
}

function obtenerRangoPrecio($precio, $plan) {
    // Plan Inicial: +/- 40%, Plan Impulso: +/- 20%
    $porcentaje = ($plan == 'impulso') ? 0.20 : 0.40;
    
    $min = $precio * (1 - $porcentaje);
    $max = $precio * (1 + $porcentaje);

    return [
        'min' => number_format($min, 0, ',', '.'),
        'max' => number_format($max, 0, ',', '.')
    ];
}