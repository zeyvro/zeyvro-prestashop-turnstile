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
 * v1.2.6 — El aviso de instalación deja de firmar con clave HMAC: zeyvro.com confirma la
 * suscripción por correo (doble opt-in). Solo cambia classes/ZeyvroPhoneHome.php y una cadena
 * de traducción. Aquí no hay nada que migrar: ni base de datos, ni hooks, ni configuración.
 *
 * Idempotente: re-ejecutarlo es inocuo.
 */
function upgrade_module_1_2_6($module)
{
    return true;
}
