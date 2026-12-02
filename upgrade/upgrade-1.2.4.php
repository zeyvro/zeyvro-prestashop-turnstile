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
 * v1.2.4 — Compatibilidad: sin las comprobaciones obsoletas de la clase Module (isInstalled e isEnabled), avisos del Validator.
 *
 * El arreglo está en el código del módulo; aquí no hay nada que migrar: ni base de datos, ni hooks, ni configuración.
 * Existe porque el camino de actualización (§42) pide un upgrade por versión, vacío y válido si no hay nada que hacer.
 *
 * Idempotente: re-ejecutarlo es inocuo.
 */
function upgrade_module_1_2_4($module)
{
    return true;
}
