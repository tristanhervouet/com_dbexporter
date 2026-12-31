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
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\Component\DBExporter\Administrator\Helper\DBExporterHelper;
use Joomla\CMS\Table\Table;

/**
 * Preset item model.
 *
 * @since  1.0.0
 */
class PresetModel extends AdminModel
{
    /**
     * The prefix to use with controller messages.
     *
     * @var    string
     * @since  1.0.0
     */
    protected $text_prefix = 'COM_DBEXPORTER';

    /**
     * The type alias for this content type.
     *
     * @var    string
     * @since  1.0.0
     */
    public $typeAlias = 'com_dbexporter.preset';

    /**
     * Method to get a table object, load it if necessary.
     *
     * @param   string  $name     The table name. Optional.
     * @param   string  $prefix   The class prefix. Optional.
     * @param   array   $options  Configuration array for model. Optional.
     *
     * @return  Table  A Table object
     *
     * @since   1.0.0
     */
    public function getTable($name = 'Preset', $prefix = 'Administrator', $options = [])
    {
        return parent::getTable($name, $prefix, $options);
    }

    /**
     * Method to get the record form.
     *
     * @param   array    $data      Data for the form.
     * @param   boolean  $loadData  True if the form is to load its own data (default case), false if not.
     *
     * @return  Form|boolean  A Form object on success, false on failure
     *
     * @since   1.0.0
     */
    public function getForm($data = [], $loadData = true)
    {
        // Get the form.
        $form = $this->loadForm('com_dbexporter.preset', 'preset', ['control' => 'jform', 'load_data' => $loadData]);

        if (empty($form)) {
            return false;
        }

        return $form;
    }

    /**
     * Method to get the data that should be injected in the form.
     *
     * @return  mixed  The data for the form.
     *
     * @since   1.0.0
     */
    protected function loadFormData()
    {
        $helper = new DBExporterHelper();

        // Check the session for previously entered form data.
        $data = Factory::getApplication()->getUserState('com_dbexporter.edit.preset.data', []);

        if (!empty($data)) {
            // Session data is an array (stored by the controller on save/validation).
            // Normalise to an object so the view and form can read ->tables_json.
            $data = (object) $data;

            // The controller stores the decoded tables array under 'tables'.
            if (isset($data->tables) && is_array($data->tables)) {
                $data->tables_json = $data->tables;
            } elseif (!empty($data->tables) && is_string($data->tables)) {
                $data->tables_json = $helper->decodeTablesConfig($data->tables);
            } else {
                $data->tables_json = [];
            }

            return $data;
        }

        $data = $this->getItem();

        // Decode the tables JSON for editing
        if (!empty($data->tables)) {
            $decoded = $helper->decodeTablesConfig($data->tables);
            $data->tables_json = $decoded;
        } else {
            $data->tables_json = [];
        }

        return $data;
    }

    /**
     * Prepare and sanitise the table prior to saving.
     *
     * @param   Table  $table  The Table object
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function prepareTable($table)
    {
        $date = Factory::getDate();
        $user = Factory::getApplication()->getIdentity();

        if (empty($table->id)) {
            // Set the values
            $table->created    = $date->toSql();
            $table->created_by = $user->id;
        } else {
            // Existing item
            $table->modified    = $date->toSql();
            $table->modified_by = $user->id;
        }

        // Set the alias
        if (empty($table->alias)) {
            $table->alias = $table->title;
        }

        $table->alias = \Joomla\CMS\Application\ApplicationHelper::stringURLSafe($table->alias, $table->language);

        // Increment the version number
        $table->version = (int) ($table->version ?? 0) + 1;
    }

    /**
     * Method to save the form data.
     *
     * @param   array  $data  The form data.
     *
     * @return  boolean  True on success.
     *
     * @since   1.0.0
     */
    public function save($data)
    {
        // The 'tables' field is not in the form XML, so it gets stripped
        // during FormController::save() → validate(). Re-inject it from the
        // raw request (jform_tables_json hidden field).
        $app       = Factory::getApplication();
        $tablesRaw = $app->input->post->get('jform_tables_json', '', 'raw');

        if (!empty($tablesRaw)) {
            $decoded = json_decode($tablesRaw, true);
            if (is_array($decoded)) {
                $data['tables'] = $decoded;
            }
        }

        // Convert tables array to JSON for storage.
        // Always ensure the 'tables' field has a value (even an empty JSON string)
        // because the database column is NOT NULL.
        if (isset($data['tables']) && is_array($data['tables'])) {
            $helper = new DBExporterHelper();
            $data['tables'] = $helper->encodeTablesConfig($data['tables']);
        } else {
            $data['tables'] = '{}';
        }

        return parent::save($data);
    }
}