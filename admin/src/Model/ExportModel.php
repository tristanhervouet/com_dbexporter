<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_dbexporter
 *
 * @copyright   Copyright (C) 2026 DB Exporter. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Component\DBExporter\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Component\DBExporter\Administrator\Helper\DBExporterHelper;

/**
 * Export model.
 *
 * Handles the export of tables based on a stored preset (or a fresh POST).
 *
 * @since  1.0.0
 */
class ExportModel extends BaseDatabaseModel
{
    /**
     * Run the export and stream it to the browser.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function download(): void
    {
        $app = Factory::getApplication();

        $presetId = $app->input->getInt('preset_id', 0);
        // Use 'export_format' instead of 'format' because 'format' is a Joomla
        // reserved word that controls the document/view type (html, json, csv, ...).
        $format   = $app->input->getString('export_format', '');
        $filename = $app->input->getString('filename', 'export');

        if ($format === '') {
            // Fallback for the exports list download link which still uses 'format'
            $format = $app->input->getString('format', 'csv');
        }

        $tablesConfig = [];

        // Load from preset if provided
        if ($presetId > 0) {
            $db = $this->getDatabase();
            $query = $db->getQuery(true)
                ->select(['tables', 'format', 'filename'])
                ->from($db->quoteName('#__dbexporter_presets'))
                ->where($db->quoteName('id') . ' = ' . (int) $presetId);

            $db->setQuery($query);
            $preset = $db->loadObject();

            if ($preset) {
                $helper = new DBExporterHelper();
                $tablesConfig = $helper->decodeTablesConfig($preset->tables);
                if ($format === '' || $format === 'csv') {
                    $format = $preset->format ?: 'csv';
                }
                if ($filename === '' || $filename === 'export') {
                    $filename = $preset->filename ?: $preset->title ?: 'export';
                }
            }
        } else {
            // Read inline config from the request.
            // The quick-export JS sends "tables" as a JSON string (raw),
            // but a traditional form post may send it as an array.
            $tablesRaw = $app->input->post->get('tables', '', 'raw');

            if (is_string($tablesRaw) && $tablesRaw !== '') {
                $decoded = json_decode($tablesRaw, true);
                $tablesConfig = is_array($decoded) ? $decoded : [];
            } elseif (is_array($tablesRaw)) {
                $tablesConfig = $tablesRaw;
            }
        }

        if (empty($tablesConfig)) {
            $app->enqueueMessage(Text::_('COM_DBEXPORTER_ERROR_NO_TABLES'), 'error');
            $app->redirect('index.php?option=com_dbexporter&view=exports');
            return;
        }

        $helper = new DBExporterHelper();
        $helper->download($tablesConfig, $format, $filename);
    }
}