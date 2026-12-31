<?php
/**
 * Runs after everything is in place. A plugin that was disabled before stays disabled.
 * MODX lists packages by name: modx.com gives an extra its own name, a package added by hand is named
 * after its file. This takes the name the site already uses, so the extra is listed once.
 *
 * @var xPDOTransport $transport
 * @var array $options
 */
$modx = $transport->xpdo;
if ($options[$transport::PACKAGE_ACTION] === $transport::ACTION_UNINSTALL) {
    return true;
}
if ($modx->getOption('imageseo.plugin_was_disabled', null, false)) {
    $plugin = $modx->getObject('modPlugin', array('name' => 'Image SEO alt and title tags'));
    if ($plugin) {
        $plugin->set('disabled', true);
        $plugin->save();
        $modx->log($modx::LOG_LEVEL_WARN, '[Image SEO] The plugin was disabled before this install and still is.');
    }
}
$modx->setOption('imageseo.plugin_was_disabled', null);

$name = preg_replace('/-[^-]+-[^-]+$/', '', $transport->signature);
$class = class_exists('MODX\\Revolution\\Transport\\modTransportPackage') ? 'MODX\\Revolution\\Transport\\modTransportPackage' : 'transport.modTransportPackage';
$query = $modx->newQuery($class, array('signature:LIKE' => $name . '-%', 'signature:!=' => $transport->signature));
$query->sortby('installed', 'DESC');
$query->limit(1);
$other = $modx->getObject($class, $query);
$package = $modx->getObject($class, array('signature' => $transport->signature));
if ($other && $package && $other->get('package_name') && $other->get('package_name') !== $package->get('package_name')) {
    $package->set('package_name', $other->get('package_name'));
    $package->save();
}
return true;
