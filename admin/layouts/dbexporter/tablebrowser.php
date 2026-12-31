<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_dbexporter
 *
 * @copyright   Copyright (C) 2026 DB Exporter. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * Layout variables
 * @var array $displayData All tables, keyed by display name (#__xxx)
 *        ['value' => 'mu0rr_content', 'text' => '#__content', 'rows' => 123]
 */

$tables = $displayData['allTables'] ?? [];
?>

<div class="modal fade" id="dbexporter-browse-modal" tabindex="-1" aria-labelledby="dbexporter-browse-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="dbexporter-browse-modal-title">
                    <span class="icon-database me-2"></span>
                    <?php echo Text::_('COM_DBEXPORTER_BROWSE_TITLE'); ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="dbexporter-browse-toolbar">
                    <div class="row align-items-center g-2">
                        <div class="col-md-7">
                            <div class="input-group">
                                <span class="input-group-text"><span class="icon-search"></span></span>
                                <input type="text" id="dbexporter-browse-filter" class="form-control"
                                       placeholder="<?php echo Text::_('COM_DBEXPORTER_BROWSE_FILTER_PLACEHOLDER'); ?>">
                            </div>
                        </div>
                        <div class="col-md-5 text-end">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="dbexporter-browse-all">
                                <span class="icon-check"></span>
                                <?php echo Text::_('COM_DBEXPORTER_BTN_SELECT_ALL'); ?>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="dbexporter-browse-none">
                                <span class="icon-cancel-2"></span>
                                <?php echo Text::_('COM_DBEXPORTER_BTN_DESELECT_ALL'); ?>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="dbexporter-browse-summary" id="dbexporter-browse-summary" style="display:none;"></div>

                <div class="dbexporter-browse-list">
                    <?php if (empty($tables)) : ?>
                        <p class="text-muted p-3">
                            <?php echo Text::_('COM_DBEXPORTER_NO_TABLES_AVAILABLE'); ?>
                        </p>
                    <?php else : ?>
                        <table class="table table-sm" id="dbexporter-browse-table">
                            <thead>
                                <tr>
                                    <th><?php echo Text::_('COM_DBEXPORTER_BROWSE_COL_TABLE'); ?></th>
                                    <th class="text-end"><?php echo Text::_('COM_DBEXPORTER_BROWSE_COL_ROWS'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tables as $table) :
                                    $real  = htmlspecialchars($table['real'] ?? $table['value'] ?? '', ENT_QUOTES);
                                    $name  = htmlspecialchars($table['text'] ?? $table['value'] ?? '', ENT_QUOTES);
                                    $rows  = (int) ($table['rows'] ?? 0);
                                ?>
                                    <tr class="dbexporter-browse-row"
                                        data-table-real="<?php echo $real; ?>"
                                        data-table-name="<?php echo $name; ?>"
                                        data-table-rows="<?php echo $rows; ?>">
                                        <td>
                                            <span class="icon-table text-muted me-1"></span>
                                            <?php echo $name; ?>
                                        </td>
                                        <td class="text-end">
                                            <span class="rows-badge"><?php echo number_format($rows); ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <span class="me-auto" id="dbexporter-browse-counter"></span>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <?php echo Text::_('JCANCEL'); ?>
                </button>
                <button type="button" class="btn btn-primary" id="dbexporter-browse-apply">
                    <span class="icon-plus"></span>
                    <?php echo Text::_('COM_DBEXPORTER_BTN_ADD_SELECTED'); ?>
                </button>
            </div>
        </div>
    </div>
</div>