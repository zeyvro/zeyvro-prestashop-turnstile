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
 * v1.2.3 — install() ya no pisa la configuración existente (Reset preservativo, §3).
 *
 * El arreglo está en install(); aquí no hay nada que migrar: ni base de datos, ni hooks, ni configuración.
 * Existe porque el camino de actualización (§42) pide un upgrade por versión, vacío y válido si no hay nada que hacer.
 *
 * Idempotente: re-ejecutarlo es inocuo.
 */
function upgrade_module_1_2_3($module)
{
    return true;
}
