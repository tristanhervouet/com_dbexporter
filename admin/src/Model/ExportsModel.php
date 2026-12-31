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
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\DatabaseQuery;

/**
 * Exports list model.
 *
 * @since  1.0.0
 */
class ExportsModel extends ListModel
{
    /**
     * Constructor.
     *
     * @param   array  $config  An optional associative array of configuration settings.
     *
     * @since   1.0.0
     */
    public function __construct($config = [])
    {
        // Set the list filters
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = [
                'id', 'a.id',
                'title', 'a.title',
                'state', 'a.state',
                'created', 'a.created',
                'created_by', 'a.created_by',
                'modified', 'a.modified',
                'language', 'a.language',
            ];
        }

        parent::__construct($config);
    }

    /**
     * Method to build an SQL query to load the list data.
     *
     * @return  DatabaseQuery  The database query
     *
     * @since   1.0.0
     */
    protected function getListQuery()
    {
        $db = $this->getDatabase();
        $query = $db->getQuery(true);

        // Select the required fields from the table.
        $query->select(
            $db->quoteName(
                [
                    'a.id', 'a.title', 'a.alias', 'a.description', 'a.tables',
                    'a.state', 'a.checked_out', 'a.checked_out_time',
                    'a.created', 'a.created_by', 'a.modified', 'a.modified_by',
                    'a.language', 'a.format', 'a.filename', 'a.access',
                ]
            )
        )
            ->select(
                [
                    $db->quoteName('uc.name', 'editor'),
                ]
            )
            ->from($db->quoteName('#__dbexporter_presets', 'a'))
            ->join('LEFT', $db->quoteName('#__users', 'uc') . ' ON ' . $db->quoteName('uc.id') . ' = ' . $db->quoteName('a.checked_out'));

        // Filter by published state
        $state = $this->getState('filter.state');
        if (is_numeric($state)) {
            $query->where($db->quoteName('a.state') . ' = ' . (int) $state);
        } elseif ($state === '') {
            $query->where($db->quoteName('a.state') . ' IN (0, 1)');
        }

        // Filter by search
        $search = $this->getState('filter.search');
        if (!empty($search)) {
            $search = $db->quote('%' . str_replace(' ', '%', trim($search)) . '%');
            $query->where('(' . $db->quoteName('a.title') . ' LIKE ' . $search . ' OR ' . $db->quoteName('a.description') . ' LIKE ' . $search . ')');
        }

        // Add the list ordering clause.
        $orderCol  = $this->getState('list.ordering', 'a.id');
        $orderDirn = $this->getState('list.direction', 'DESC');
        $query->order($db->escape($orderCol) . ' ' . $db->escape($orderDirn));

        return $query;
    }

    /**
     * Method to auto-populate the model state.
     *
     * @param   string  $ordering   An optional ordering field.
     * @param   string  $direction  An optional direction (asc|desc).
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function populateState($ordering = 'a.id', $direction = 'DESC')
    {
        $app = Factory::getApplication();

        // List state information
        $context = $this->context;

        // Optional filter text
        $search = $app->getUserStateFromRequest($context . '.filter.search', 'filter_search', '', 'string');
        $this->setState('filter.search', $search);

        // State filter
        $state = $app->getUserStateFromRequest($context . '.filter.state', 'filter_state', '', 'string');
        $this->setState('filter.state', $state);

        // List order and direction
        $listOrdering = $app->getUserStateFromRequest($context . '.fullordering', 'list.fullordering', 'a.id', 'cmd');
        $listDirn     = '';

        if (strpos($listOrdering, ' ') !== false) {
            [$listOrdering, $listDirn] = explode(' ', $listOrdering);
        }

        $this->setState('list.ordering', $listOrdering);
        $this->setState('list.direction', $listDirn ?: 'DESC');

        parent::populateState($ordering, $direction);
    }
}
