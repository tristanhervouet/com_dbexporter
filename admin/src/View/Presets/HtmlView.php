<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_dbexporter
 *
 * @copyright   Copyright (C) 2026 DB Exporter. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Component\DBExporter\Administrator\View\Presets;

defined('_JEXEC') or die;

use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Presets list view.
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

        ToolbarHelper::title(Text::_('COM_DBEXPORTER_MENU_PRESETS'), 'database');

        if ($canDo->get('core.create')) {
            ToolbarHelper::addNew('preset.add', 'COM_DBEXPORTER_TOOLBAR_NEW_PRESET');
        }

        if ($canDo->get('core.edit.state') || $canDo->get('core.delete')) {
            $toolbar = Toolbar::getInstance();

            if ($canDo->get('core.delete')) {
                $toolbar->trash('presets.trash')->listCheck(true);
            }

            $dropdown = $toolbar->dropdownButton('status-group', 'JTOOLBAR_CHANGE_STATUS')
                ->configure(
                    function (Toolbar $childBar) use ($canDo) {
                        if ($canDo->get('core.edit.state')) {
                            $childBar->publish('presets.publish')->listCheck(true);
                            $childBar->unpublish('presets.unpublish')->listCheck(true);
                            $childBar->archive('presets.archive')->listCheck(true);
                        }

                        if ($canDo->get('core.delete')) {
                            $childBar->delete('presets.delete', 'JTOOLBAR_EMPTY_TRASH')
                                ->message('JGLOBAL_CONFIRM_DELETE')->listCheck(true);
                        }
                    }
                );

            ToolbarHelper::divider();
        }

        if ($canDo->get('core.admin')) {
            ToolbarHelper::preferences('com_dbexporter');
        }

        ToolbarHelper::divider();
        ToolbarHelper::help('', false, 'https://example.com/help');
    }
}
