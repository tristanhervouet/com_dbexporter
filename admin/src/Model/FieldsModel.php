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
 * Fields AJAX model.
 *
 * Returns the list of fields for a given table as JSON.
 *
 * @since  1.0.0
 */
class FieldsModel extends BaseDatabaseModel
{
    /**
     * Returns the list of fields for a given table as JSON.
     *
     * @return  string  JSON-encoded array of fields
     *
     * @since   1.0.0
     */
    public function getItemsAsJson(): string
    {
        $app = Factory::getApplication();

        $table = $app->input->getString('table', '');

        $helper = new DBExporterHelper();
        $fields = $helper->getFields($table);

        $result = [];
        foreach ($fields as $field) {
            $result[] = [
                'name'        => $field->name,
                'type'        => $field->type,
                'column_type' => $field->column_type,
                'nullable'    => $field->nullable,
                'key'         => $field->key,
                'comment'     => $field->comment,
            ];
        }

        return json_encode($result);
    }
}
