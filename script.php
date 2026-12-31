<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_dbexporter
 *
 * @copyright   Copyright (C) 2026 DB Exporter. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Application\AdministratorApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;

/**
 * Script file for the DB Exporter component
 *
 * @since  1.0.0
 */
class com_dbexporterInstallerScript
{
    /**
     * Minimum Joomla version required for this script
     *
     * @var    string
     * @since  1.0.0
     */
    protected $minimumJoomla = '4.0';

    /**
     * Minimum PHP version required for this script
     *
     * @var    string
     * @since  1.0.0
     */
    protected $minimumPhp = '7.4';

    /**
     * Loads the administrator language file for this component.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function loadLanguage(): void
    {
        $lang = Factory::getLanguage();
        $lang->load('com_dbexporter', JPATH_ADMINISTRATOR . '/components/com_dbexporter', 'en-GB', true);
        $lang->load('com_dbexporter.sys', JPATH_ADMINISTRATOR . '/components/com_dbexporter', 'en-GB', true);
    }

    /**
     * Runs on install
     *
     * @param   InstallerAdapter  $adapter  The installer adapter
     *
     * @return  boolean  True on success
     *
     * @since   1.0.0
     */
    public function install(InstallerAdapter $adapter): bool
    {
        $this->logEvent('install', $adapter);
        return true;
    }

    /**
     * Runs on update
     *
     * @param   InstallerAdapter  $adapter  The installer adapter
     *
     * @return  boolean  True on success
     *
     * @since   1.0.0
     */
    public function update(InstallerAdapter $adapter): bool
    {
        $this->logEvent('update', $adapter);
        $this->addMissingColumns($adapter);

        return true;
    }

    /**
     * Adds columns that were introduced after the initial release.
     *
     * Because the install SQL uses CREATE TABLE IF NOT EXISTS, re-installing
     * the component on top of an existing table will not add new columns.
     * This method inspects the live table and runs ALTER TABLE for any
     * missing columns.
     *
     * @param   InstallerAdapter  $adapter  The installer adapter
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function addMissingColumns(InstallerAdapter $adapter): void
    {
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);

        $tableName = $db->replacePrefix('#__dbexporter_presets');

        // Get the current columns of the table
        $existing = $db->getTableColumns($tableName, false);

        if (!$existing) {
            return;
        }

        $existing = array_map('strtolower', array_keys($existing));

        $newColumns = [
            'access' => 'ADD COLUMN `access` int(10) unsigned NOT NULL DEFAULT 1 AFTER `state`',
            'version' => 'ADD COLUMN `version` int(10) unsigned NOT NULL DEFAULT 1 AFTER `access`',
            'params' => 'ADD COLUMN `params` text NULL AFTER `version`',
        ];

        foreach ($newColumns as $name => $definition) {
            if (!in_array($name, $existing, true)) {
                $db->setQuery('ALTER TABLE ' . $db->quoteName($tableName) . ' ' . $definition)->execute();
            }
        }

        // Ensure any NULL 'tables' values are set to '{}' (the column is NOT NULL
        // and MySQL TEXT columns cannot have a DEFAULT value).
        $db->setQuery(
            'UPDATE ' . $db->quoteName($tableName) . ' SET `tables` = \'{}\' WHERE `tables` IS NULL OR `tables` = \'\''
        )->execute();
    }

    /**
     * Runs on uninstall
     *
     * @param   InstallerAdapter  $adapter  The installer adapter
     *
     * @return  boolean  True on success
     *
     * @since   1.0.0
     */
    public function uninstall(InstallerAdapter $adapter): bool
    {
        $this->logEvent('uninstall', $adapter);
        return true;
    }

    /**
     * Runs before any installation script
     *
     * @param   string             $route    The install route being executed
     * @param   InstallerAdapter   $adapter  The installer adapter
     *
     * @return  boolean  True to continue, false to abort
     *
     * @since   1.0.0
     */
    public function preflight(string $route, InstallerAdapter $adapter): bool
    {
        // Check Joomla version
        if (version_compare(JVERSION, $this->minimumJoomla, '<')) {
            Factory::getApplication()->enqueueMessage(
                Text::sprintf('COM_DBEXPORTER_INSTALL_ERROR_JOOMLA_VERSION', $this->minimumJoomla),
                'error'
            );

            return false;
        }

        // Check PHP version
        if (version_compare(PHP_VERSION, $this->minimumPhp, '<')) {
            Factory::getApplication()->enqueueMessage(
                Text::sprintf('COM_DBEXPORTER_INSTALL_ERROR_PHP_VERSION', $this->minimumPhp),
                'error'
            );

            return false;
        }

        return true;
    }

    /**
     * Runs after any installation script
     *
     * @param   string             $route    The install route being executed
     * @param   InstallerAdapter   $adapter  The installer adapter
     *
     * @return  boolean  True on success
     *
     * @since   1.0.0
     */
    public function postflight(string $route, InstallerAdapter $adapter): bool
    {
        if ($route === 'install' || $route === 'update') {
            // Make sure the language file is loaded so the strings are translated.
            $this->loadLanguage();

            // Display a success message.
            Factory::getApplication()->enqueueMessage(
                Text::_('COM_DBEXPORTER_INSTALL_SUCCESS'),
                'message'
            );
        }

        return true;
    }

    /**
     * Logs the installation event
     *
     * @param   string             $route     The install route
     * @param   InstallerAdapter   $adapter   The installer adapter
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function logEvent(string $route, InstallerAdapter $adapter): void
    {
        $this->loadLanguage();

        Log::add(
            Text::sprintf('COM_DBEXPORTER_LOG_EVENT', $route, $adapter->getElement()),
            Log::INFO,
            'com_dbexporter'
        );
    }
}
