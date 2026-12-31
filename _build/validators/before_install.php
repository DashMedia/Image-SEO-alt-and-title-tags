<?php
/**
 * Runs before anything is changed. Refuses to install where the new version could not work: that
 * would stop every page on the site from loading.
 *
 * @var xPDOTransport $transport
 * @var array $options
 */
$modx = $transport->xpdo;
if ($options[$transport::PACKAGE_ACTION] === $transport::ACTION_UNINSTALL
    || $modx->getOption('imageseo.plugin_was_disabled', null, null) !== null) {
    return true; // MODX can run this more than once: only the first run sees the site as it was
}

foreach (array('dom', 'mbstring') as $extension) {
    if (!extension_loaded($extension)) {
        $modx->log($modx::LOG_LEVEL_ERROR, '[Image SEO] Nothing was installed. Switch on the PHP extension ' . $extension . ', then install again.');
        return false;
    }
}

/* MODX would carry on with a mix of old and new files if it can't replace some of them */
$component = MODX_CORE_PATH . 'components/imageseo';
$paths = array(is_dir($component) ? $component : dirname($component));
if (is_dir($component)) {
    $entries = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($component, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST,
        RecursiveIteratorIterator::CATCH_GET_CHILD
    );
    foreach ($entries as $entry) {
        if (file_exists($entry->getPathname())) { // not so for a broken link
            $paths[] = $entry->getPathname();
        }
    }
}
foreach ($paths as $path) {
    if (!is_writable($path) && strpos($path, '/.git/') === false) {
        $modx->log($modx::LOG_LEVEL_ERROR, '[Image SEO] Nothing was installed, because MODX is not allowed to change ' . $path
            . '. Make it, and everything in ' . $component . ', writable by the web server, then install again.');
        return false;
    }
}

/* An upgrade switches a disabled plugin back on. after_install.php switches it off again. */
$plugin = $modx->getObject('modPlugin', array('name' => 'Image SEO alt and title tags'));
$modx->setOption('imageseo.plugin_was_disabled', $plugin && $plugin->get('disabled') ? 1 : 0);
return true;
