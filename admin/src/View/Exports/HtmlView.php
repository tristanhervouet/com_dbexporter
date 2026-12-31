<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_dbexporter
 *
 * @copyright   Copyright (C) 2026 DB Exporter. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Component\DBExporter\Administrator\View\Exports;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Exports list view.
 *
 * @since  1.0.0
 */
class HtmlView extends BaseHtmlView
{
    /**
     * An array of items
     *
     * @var  array
     */
    protected $items;

    /**
     * The pagination object
     *
     * @var  \Joomla\CMS\Pagination\Pagination
     */
    protected $pagination;

    /**
     * The model state
     *
     * @var  \Joomla\CMS\Object\CMSObject
     */
    protected $state;

    /**
     * Form object for search filters
     *
     * @var  \Joomla\CMS\Form\Form
     */
    public $filterForm;

    /**
     * The active search filters
     *
     * @var  array
     */
    public $activeFilters;

    /**
     * Display the view.
     *
     * @param   string  $tpl  The name of the template file to parse.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function display($tpl = null)
    {
        $this->items         = $this->get('Items');
        $this->pagination    = $this->get('Pagination');
        $this->state         = $this->get('State');
        $this->filterForm    = $this->get('FilterForm');
        $this->activeFilters = $this->get('ActiveFilters');

        // Check for errors.
        if (count($errors = $this->get('Errors'))) {
            throw new \Exception(implode("\n", $errors), 500);
        }

        $this->addToolbar();

        parent::display($tpl);
    }

    /**
     * Add the page title and toolbar.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function addToolbar()
    {
        $canDo = ContentHelper::getActions('com_dbexporter');

        ToolbarHelper::title(Text::_('COM_DBEXPORTER_MENU_EXPORTS'), 'database');

        if ($canDo->get('core.create')) {
            ToolbarHelper::addNew('preset.add', 'COM_DBEXPORTER_TOOLBAR_NEW_PRESET');
        }

        if ($canDo->get('core.edit.state') || $canDo->get('core.delete')) {
            $toolbar = Toolbar::getInstance();

            // Standalone trash button before the publish dropdown
            if ($canDo->get('core.delete')) {
                $toolbar->trash('exports.trash')->listCheck(true);
            }

            $dropdown = $toolbar->dropdownButton('status-group', 'JTOOLBAR_CHANGE_STATUS')
                ->configure(
                    function (Toolbar $childBar) use ($canDo) {
                        if ($canDo->get('core.edit.state')) {
                            $childBar->publish('exports.publish')->listCheck(true);
                            $childBar->unpublish('exports.unpublish')->listCheck(true);
                            $childBar->archive('exports.archive')->listCheck(true);
                        }

                        if ($canDo->get('core.delete')) {
                            $childBar->delete('exports.delete', 'JTOOLBAR_EMPTY_TRASH')
                                ->message('JGLOBAL_CONFIRM_DELETE')->listCheck(true);
                        }
                    }
                );

            ToolbarHelper::divider();
        }

        if ($canDo->get('core.admin') || $canDo->get('core.options')) {
            ToolbarHelper::preferences('com_dbexporter');
        }

        ToolbarHelper::divider();
        ToolbarHelper::help('', false, 'https://example.com/help');
    }

    /**
     * Estimate the export size for a preset's tables configuration.
     *
     * Calculates the total number of data cells (rows × fields) across all
     * configured tables, then estimates the output size. Each cell is assumed
     * to be approximately 100 bytes on average.
     *
     * @param   array  $tablesConfig  The decoded tables configuration
     *
     * @return  string  Human-readable size (e.g. "12.5 KB", "1.2 MB")
     *
     * @since   1.0.0
     */
    public function estimateExportSize(array $tablesConfig): string
    {
        if (empty($tablesConfig)) {
            return '—';
        }

        $db    = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $total = 0;

        foreach ($tablesConfig as $tableName => $config) {
            $fields  = $config['fields'] ?? [];
            $limit   = (int) ($config['limit'] ?? 0);
            $numFields = count($fields);

            if ($numFields === 0) {
                continue;
            }

            // Get the actual row count for this table
            $realName = str_replace('#__', $db->getPrefix(), $tableName);
            $realName = preg_replace('/[^a-zA-Z0-9_]/', '', $realName);

            if ($realName === '') {
                continue;
            }

            try {
                $query = $db->getQuery(true)
                    ->select('COUNT(*)')
                    ->from($db->quoteName($realName));
                $db->setQuery($query);
                $rowCount = (int) $db->loadResult();
            } catch (\Exception $e) {
                $rowCount = 0;
            }

            // Apply the limit if set
            if ($limit > 0 && $limit < $rowCount) {
                $rowCount = $limit;
            }

            // Estimate: rows × fields × ~100 bytes per cell
            $total += $rowCount * $numFields * 100;
        }

        if ($total === 0) {
            return '—';
        }

        // Format as human-readable
        if ($total < 1024) {
            return $total . ' B';
        } elseif ($total < 1048576) {
            return number_format($total / 1024, 1) . ' KB';
        } else {
            return number_format($total / 1048576, 1) . ' MB';
        }
    }
}
