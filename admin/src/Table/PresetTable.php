<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_dbexporter
 *
 * @copyright   Copyright (C) 2026 DB Exporter. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Component\DBExporter\Administrator\Table;

defined('_JEXEC') or die;

use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseDriver;

/**
 * Preset table class.
 *
 * @since  1.0.0
 */
class PresetTable extends Table
{
    /**
     * An array of asset ids
     *
     * @var    array
     * @since  1.0.0
     */
    protected $_tbl_keys = ['id'];

    /**
     * Constructor
     *
     * @param   DatabaseDriver  $db  Database driver
     *
     * @since   1.0.0
     */
    public function __construct(DatabaseDriver $db)
    {
        parent::__construct('#__dbexporter_presets', 'id', $db);

        // The state column is called 'state' (not 'published') in this table.
        // This alias is used by AdminModel::publish() to change the state.
        $this->setColumnAlias('published', 'state');
    }

    /**
     * Overloaded bind function.
     *
     * @param   array  $array   Named array
     * @param   mixed  $ignore  An optional array or space separated list of properties to ignore
     *
     * @return  mixed  Null if operation was satisfactory, otherwise returns an error string
     *
     * @since   1.0.0
     */
    public function bind($array, $ignore = '')
    {
        if (isset($array['params']) && is_array($array['params'])) {
            $registry = new \Joomla\Registry\Registry($array['params']);
            $array['params'] = $registry->toString();
        }

        return parent::bind($array, $ignore);
    }

    /**
     * Overloaded check method to ensure data integrity.
     *
     * @return  boolean  True on success.
     *
     * @since   1.0.0
     */
    public function check()
    {
        // Check for valid title
        if (trim($this->title) === '') {
            $this->setError('COM_DBEXPORTER_ERROR_TITLE_REQUIRED');

            return false;
        }

        // Generate alias if empty
        if (empty($this->alias)) {
            $this->alias = $this->title;
        }

        $this->alias = ApplicationHelper::stringURLSafe($this->alias, $this->language);

        if (trim(str_replace('-', '', $this->alias)) === '') {
            $this->alias = Factory::getDate()->format('Y-m-d-H-i-s');
        }

        // Verify the alias is unique — only check when creating a new record.
        // For existing records, the alias should stay as-is (the user may have
        // deliberately set it).  We only ensure uniqueness for new items.
        if (empty($this->id)) {
            $table = new self($this->getDbo());

            if ($table->load(['alias' => $this->alias])) {
                // Alias already exists — append a sequential number, not random
                $i = 2;
                $base = $this->alias;
                while ($table->load(['alias' => $base . '-' . $i])) {
                    $i++;
                }
                $this->alias = $base . '-' . $i;
            }
        }

        // Ensure 'tables' always has a value — MySQL TEXT columns cannot have
        // a DEFAULT, and the column is NOT NULL.
        if (empty($this->tables)) {
            $this->tables = '{}';
        }

        return true;
    }

    /**
     * Method to store a row in the database from the Table instance properties.
     *
     * @param   boolean  $updateNulls  True to update fields even if they are null.
     *
     * @return  boolean  True on success.
     *
     * @since   1.0.0
     */
    public function store($updateNulls = false)
    {
        return parent::store($updateNulls);
    }
}