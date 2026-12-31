<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_dbexporter
 *
 * @copyright   Copyright (C) 2026 DB Exporter. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

/** @var \Joomla\Component\DBExporter\Administrator\View\Preset\HtmlView $this */

HTMLHelper::_('behavior.formvalidator');
HTMLHelper::_('behavior.keepalive');
HTMLHelper::_('bootstrap.tooltip');
HTMLHelper::_('bootstrap.modal', 'dbexporter-browse-modal');

$urlBase = Uri::base() . 'index.php?option=com_dbexporter';

// For existing records, include the id in the form action URL so the
// FormController can determine whether to insert or update.
$formUrl = $urlBase . '&layout=edit';
if (!empty($this->item->id)) {
    $formUrl .= '&id=' . (int) $this->item->id;
}
?>

<form action="<?php echo Route::_($formUrl); ?>" method="post" name="adminForm" id="adminForm" class="form-validate">
    <div class="row">
        <div class="col-lg-8">
            <fieldset class="options-form">
                <legend><?php echo Text::_('COM_DBEXPORTER_FIELDSET_DETAILS'); ?></legend>

                <div class="form-grid">
                    <?php echo $this->form->renderField('title'); ?>
                    <?php echo $this->form->renderField('alias'); ?>
                    <?php echo $this->form->renderField('description'); ?>
                </div>
            </fieldset>

            <fieldset class="options-form">
                <legend><?php echo Text::_('COM_DBEXPORTER_FIELDSET_TABLES'); ?></legend>

                <div class="dbexporter-toolbar mb-3">
                    <div class="row align-items-end">
                        <div class="col-md-5">
                            <label for="dbexporter-category-filter" class="form-label">
                                <?php echo Text::_('COM_DBEXPORTER_LABEL_ADD_ARTICLES_BY_CATEGORY'); ?>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><span class="icon-folder"></span></span>
                                <select id="dbexporter-category-filter" class="form-select">
                                    <option value=""><?php echo Text::_('COM_DBEXPORTER_SELECT_CATEGORY'); ?></option>
                                    <?php foreach ($this->categories as $cat) : ?>
                                        <option value="<?php echo (int) $cat->value; ?>"
                                                data-parent-id="<?php echo (int) ($cat->parent_id ?? 0); ?>"
                                                data-level="<?php echo (int) ($cat->level ?? 1); ?>">
                                            <?php echo $this->escape($cat->text); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-outline-secondary" type="button" id="dbexporter-add-category-articles">
                                    <span class="icon-plus-2"></span>
                                    <?php echo Text::_('COM_DBEXPORTER_BTN_ADD_ARTICLES'); ?>
                                </button>
                            </div>
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" id="dbexporter-include-subcategories" checked>
                                <label class="form-check-label small" for="dbexporter-include-subcategories"
                                       title="<?php echo Text::_('COM_DBEXPORTER_INCLUDE_SUBCATEGORIES_DESC'); ?>">
                                    <?php echo Text::_('COM_DBEXPORTER_INCLUDE_SUBCATEGORIES'); ?>
                                </label>
                            </div>
                        </div>
                        <div class="col-md-7 text-end">
                            <button type="button" class="btn btn-primary" id="dbexporter-browse-btn"
                                    data-bs-toggle="modal" data-bs-target="#dbexporter-browse-modal">
                                <span class="icon-list"></span>
                                <?php echo Text::_('COM_DBEXPORTER_BTN_BROWSE_TABLES'); ?>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" id="dbexporter-load-all">
                                <span class="icon-plus-2"></span>
                                <?php echo Text::_('COM_DBEXPORTER_BTN_LOAD_ALL_TABLES'); ?>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="dbexporter-summary" id="dbexporter-preset-summary" style="display:none;"></div>

                <div id="dbexporter-tables-container">
                    <p class="text-muted" id="dbexporter-no-tables">
                        <?php echo Text::_('COM_DBEXPORTER_NO_TABLES_SELECTED'); ?>
                    </p>
                </div>
            </fieldset>
        </div>

        <div class="col-lg-4">
            <fieldset class="options-form">
                <legend><?php echo Text::_('COM_DBEXPORTER_FIELDSET_OPTIONS'); ?></legend>

                <div class="form-grid">
                    <?php echo $this->form->renderField('filename'); ?>
                    <?php echo $this->form->renderField('format'); ?>
                    <?php echo $this->form->renderField('state'); ?>
                    <?php echo $this->form->renderField('access'); ?>
                    <?php echo $this->form->renderField('language'); ?>
                </div>
            </fieldset>

            <fieldset class="options-form">
                <legend><?php echo Text::_('COM_DBEXPORTER_FIELDSET_EXPORT'); ?></legend>

                <p class="text-muted">
                    <?php echo Text::_('COM_DBEXPORTER_EXPORT_HINT'); ?>
                </p>

                <button type="button" class="btn btn-primary w-100" id="dbexporter-quick-export">
                    <span class="icon-download"></span>
                    <?php echo Text::_('COM_DBEXPORTER_BTN_QUICK_EXPORT'); ?>
                </button>
            </fieldset>

            <?php echo $this->form->renderField('id'); ?>
        </div>
    </div>

    <input type="hidden" name="option" value="com_dbexporter" />
    <input type="hidden" name="task" value="" />
    <input type="hidden" id="jform_tables_json" name="jform_tables_json" value="" />
    <?php echo HTMLHelper::_('form.token'); ?>
</form>

<?php
// Browse tables modal
echo LayoutHelper::render(
    'dbexporter.tablebrowser',
    [
        'allTables' => array_values($this->tablesFull ?? []),
    ],
    JPATH_ADMINISTRATOR . '/components/com_dbexporter/layouts'
);
?>

<div id="dbexporter-table-template" style="display:none;" class="dbexporter-table-block">
    <div class="dbexporter-table-header">
        <h4 class="dbexporter-table-name">#__table_name</h4>
        <div class="dbexporter-table-actions">
            <button type="button" class="btn btn-sm btn-outline-secondary dbexporter-edit-name">
                <span class="icon-edit"></span>
            </button>
            <button type="button" class="btn btn-sm btn-outline-danger dbexporter-remove-table">
                <span class="icon-times"></span>
            </button>
        </div>
    </div>
    <p class="text-muted small">
        <?php echo Text::_('COM_DBEXPORTER_FIELDS_INSTRUCTION'); ?>
    </p>

    <div class="dbexporter-fields-pool" data-table="">
        <!-- Available fields go here -->
    </div>

    <div class="dbexporter-fields-selected" data-table="">
        <p class="text-muted small"><?php echo Text::_('COM_DBEXPORTER_DRAG_FIELDS_HERE'); ?></p>
    </div>

    <div class="dbexporter-table-buttons mt-2">
        <button type="button" class="btn btn-sm btn-outline-primary dbexporter-add-field">
            <span class="icon-plus"></span>
            <?php echo Text::_('COM_DBEXPORTER_BTN_ADD_FIELD'); ?>
        </button>
        <button type="button" class="btn btn-sm btn-outline-primary dbexporter-add-bulk">
            <span class="icon-list-add"></span>
            <?php echo Text::_('COM_DBEXPORTER_BTN_ADD_BULK'); ?>
        </button>
        <button type="button" class="btn btn-sm btn-outline-primary dbexporter-add-all">
            <span class="icon-plus-2"></span>
            <?php echo Text::_('COM_DBEXPORTER_BTN_ADD_ALL'); ?>
        </button>
        <button type="button" class="btn btn-sm btn-outline-danger dbexporter-remove-all">
            <span class="icon-times"></span>
            <?php echo Text::_('COM_DBEXPORTER_BTN_REMOVE_ALL'); ?>
        </button>
    </div>
</div>