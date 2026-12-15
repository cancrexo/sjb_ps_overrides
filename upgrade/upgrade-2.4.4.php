<?php
/**
 * Upgrade a 2.4.4: quita el hook actionOrderStatusPostUpdate y las claves sueltas del estado facturado.
 *
 * @author Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * @param sjboverrides $module
 * @return bool
 */
function upgrade_module_2_4_4($module)
{
    if (!$module) {
        PrestaShopLogger::addLog('Error: $module es null en upgrade 2.4.4');
        return false;
    }

    $version = '2.4.4';
    PrestaShopLogger::addLog(__FUNCTION__);

    try {
        // La fecha de factura la asigna el override de OrderHistory.
        // unregisterHook y deleteByName no lanzan si el hook o la clave ya no existen.
        $module->unregisterHook('actionOrderStatusPostUpdate');
        Configuration::deleteByName(sjboverrides::PREFIX . 'ORDERHISTORY');
        Configuration::deleteByName(sjboverrides::PREFIX . 'ORDERHISTORYSTATE');

        PrestaShopLogger::addLog(sprintf(
            'Upgrade módulo %1$s a versión %2$s : OK',
            $module->name,
            $version
        ));

        return true;
    } catch (Exception $e) {
        PrestaShopLogger::addLog('Error en upgrade 2.4.4: ' . $e->getMessage(), 3);
        return false;
    }
}
