<?php
/**
 * Upgrade a 2.5.0: exportación de stock a Excel (hook, interruptor y ruta Symfony).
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
function upgrade_module_2_5_0($module)
{
    if (!$module) {
        PrestaShopLogger::addLog('Error: $module es null en upgrade 2.5.0');
        return false;
    }

    $version = '2.5.0';
    PrestaShopLogger::addLog(__FUNCTION__);

    try {
        if (!$module->isRegisteredInHook('displayDashboardToolbarIcons')) {
            if (!$module->registerHook('displayDashboardToolbarIcons')) {
                PrestaShopLogger::addLog(
                    'Error en upgrade 2.5.0: no se pudo registrar displayDashboardToolbarIcons',
                    3
                );
                return false;
            }
        }

        $raw = Configuration::get(sjboverrides::PREFIX . 'general_config');
        $config = $raw ? (array) Tools::jsonDecode($raw, true) : [];

        if (!array_key_exists('hookexportacionstock', $config)) {
            $config['hookexportacionstock'] = 0;
            Configuration::updateValue(
                sjboverrides::PREFIX . 'general_config',
                Tools::jsonEncode($config, JSON_HEX_QUOT | JSON_HEX_TAG),
                true
            );
        }

        // Para que Symfony cargue la ruta nueva (config/routes.yml). Se borra al final de la petición.
        \Tools::clearSf2Cache();

        PrestaShopLogger::addLog(sprintf(
            'Upgrade módulo %1$s a versión %2$s : OK',
            $module->name,
            $version
        ));

        return true;
    } catch (Exception $e) {
        PrestaShopLogger::addLog('Error en upgrade 2.5.0: ' . $e->getMessage(), 3);
        return false;
    }
}
