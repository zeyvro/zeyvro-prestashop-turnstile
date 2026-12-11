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
 * v1.2.5 — Aviso de instalación de Zeyvro con consentimiento (opt-in RGPD).
 *
 * El bloque vive en classes/ZeyvroPhoneHome.php y guarda su estado en claves ZVPH_* de Configuration
 * que se crean solo cuando el comerciante marca la casilla y guarda. Aquí no hay nada que migrar:
 * ni base de datos, ni hooks, ni configuración. Existe porque cada versión lleva su upgrade.
 *
 * Idempotente: re-ejecutarlo es inocuo.
 */
function upgrade_module_1_2_5($module)
{
    return true;
}
