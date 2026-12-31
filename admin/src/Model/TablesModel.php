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
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Component\DBExporter\Administrator\Helper\DBExporterHelper;

/**
 * Tables AJAX model.
 *
 * Returns the list of database tables as JSON for the field-selection UI.
 *
 * @since  1.0.0
 */
class TablesModel extends BaseDatabaseModel
{
    /**
     * Returns the list of database tables as JSON.
     *
     * @return  string  JSON-encoded array of tables
     *
     * @since   1.0.0
     */
    public function getItemsAsJson(): string
    {
        $app = Factory::getApplication();

        $search = $app->input->getString('search', '');
        $prefix = $app->input->getString('prefix', '');

        $helper = new DBExporterHelper();
        $tables = $helper->getTables($search, $prefix);

        $result = [];
        foreach ($tables as $table) {
            $result[] = [
                'value' => $table->value,
                'text'  => $table->text,
                'name'  => $table->name,
                'rows'  => $table->rows,
            ];
        }

        return json_encode($result);
    }

    /**
     * Returns the list of database tables.
     *
     * @param   string  $search  Optional search filter
     * @param   string  $prefix  Optional prefix filter
     *
     * @return  array  List of table objects
     *
     * @since   1.0.0
     */
    public function getItems($search = '', $prefix = ''): array
    {
        $helper = new DBExporterHelper();
        return $helper->getTables($search, $prefix);
    }
}
