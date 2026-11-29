<?php
/**
 * Zeyvro PrestaShop Module
 *
 * @author    Zeyvro <admin@zeyvro.com>
 * @copyright 2026 Zeyvro
 * @license   https://opensource.org/licenses/MIT  MIT License
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * v1.2.2 — solo sube la compatibilidad declarada a PrestaShop 9.2.1.
 *
 * No hay nada que migrar: ni base de datos, ni hooks, ni configuración. Existe porque el camino de
 * actualización (§42) pide un upgrade por versión, vacío y válido si no hay nada que hacer.
 *
 * Idempotente: re-ejecutarlo es inocuo.
 */
function upgrade_module_1_2_2($module)
{
    return true;
}
