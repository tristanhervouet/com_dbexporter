<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_dbexporter
 *
 * @copyright   Copyright (C) 2026 DB Exporter. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Component\DBExporter\Administrator\View\Preset;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\Component\DBExporter\Administrator\Helper\DBExporterHelper;

/**
 * Preset edit view.
 *
 * @since  1.0.0
 */
class HtmlView extends BaseHtmlView
{
    /**
     * The form object
     *
     * @var  \Joomla\CMS\Form\Form
     */
    protected $form;

    /**
     * The item data
     *
     * @var  object
     */
    protected $item;

    /**
     * The model state
     *
     * @var  \Joomla\CMS\Object\CMSObject
     */
    protected $state;

    /**
     * The list of available database tables
     *
     * @var  array
     */
    public $tables;

    /**
     * The list of available database tables (already exported with #__ prefix)
     *
     * @var  array
     */
    public $tablesFull;

    /**
     * The list of Joomla article categories for the filter dropdown
     *
     * @var  array
     */
    public $categories;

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
        $this->form  = $this->get('Form');
        $this->item  = $this->get('Item');
        $this->state = $this->get('State');

        // Decode the tables JSON for the JS initial state
        $helper = new DBExporterHelper();
        if (!empty($this->item->tables)) {
            $this->item->tables_json = $helper->decodeTablesConfig($this->item->tables);
        } else {
            $this->item->tables_json = [];
        }

        // Load the list of available tables
        $this->tables     = $helper->getTables();
        $this->tablesFull = [];

        foreach ($this->tables as $table) {
            $this->tablesFull[$table->text] = [
                'value' => $table->text,
                'text'  => $table->text,
                'rows'  => $table->rows,
                'real'  => $table->value,
            ];
        }

        // Load Joomla article categories for the filter dropdown
        $this->categories = $helper->getCategories();

        // Check for errors.
        if (count($errors = $this->get('Errors'))) {
            throw new \Exception(implode("\n", $errors), 500);
        }

        // Add scripts and styles
        $this->addAssets();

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
        Factory::getApplication()->input->set('hidemainmenu', true);

        $isNew = ($this->item->id ?? 0) === 0;

        ToolbarHelper::title(
            $isNew ? Text::_('COM_DBEXPORTER_PRESET_NEW') : Text::_('COM_DBEXPORTER_PRESET_EDIT'),
            'database'
        );

        ToolbarHelper::apply('preset.apply');
        ToolbarHelper::save('preset.save');

        if ($isNew) {
            ToolbarHelper::cancel('preset.cancel');
        } else {
            ToolbarHelper::save2new('preset.save2new');
            ToolbarHelper::cancel('preset.cancel', 'JTOOLBAR_CLOSE');
        }

        ToolbarHelper::help('', false, 'https://example.com/help');
    }

    /**
     * Loads the JavaScript and CSS needed for the field selection UI.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function addAssets()
    {
        $document = Factory::getDocument();
        $wa       = $document->getWebAssetManager();

        $wa->registerAndUseStyle('com_dbexporter.admin', 'com_dbexporter/admin.css');
        $wa->registerAndUseScript('com_dbexporter.admin', 'com_dbexporter/admin.js');

        // Load language strings for JavaScript
        Text::script('COM_DBEXPORTER_SUMMARY_TABLES');
        Text::script('COM_DBEXPORTER_SUMMARY_ROWS');
        Text::script('COM_DBEXPORTER_SUMMARY_FIELDS');
        Text::script('COM_DBEXPORTER_ARTICLES_ADDED');
        Text::script('COM_DBEXPORTER_ARTICLES_ADDED_WITH_SUBS');
        Text::script('COM_DBEXPORTER_ARTICLES_ADDED_NO_SUBS');
        Text::script('COM_DBEXPORTER_INCLUDE_SUBCATEGORIES');
        Text::script('COM_DBEXPORTER_INCLUDE_SUBCATEGORIES_DESC');
        Text::script('COM_DBEXPORTER_ERROR_NO_CATEGORY');
        Text::script('COM_DBEXPORTER_ERROR_NO_TABLES');

        // Pass settings to JS
        $document->addScriptOptions('dbexporter', [
            'ajaxUrl'       => \Joomla\CMS\Uri\Uri::base() . 'index.php?option=com_dbexporter&task=ajaxTables',
            'fieldsAjaxUrl' => \Joomla\CMS\Uri\Uri::base() . 'index.php?option=com_dbexporter&task=ajaxFields',
            'downloadUrl'   => \Joomla\CMS\Uri\Uri::base() . 'index.php?option=com_dbexporter&task=display.download',
            'token'         => \Joomla\CMS\Session\Session::getFormToken(),
            'tables'        => array_map(function ($t) {
                return ['value' => $t->text, 'text' => $t->text, 'rows' => $t->rows];
            }, $this->tables),
            'initialTables' => $this->item->tables_json ?? [],
            'categories'    => $this->categories ?? [],
        ]);
    }
}
