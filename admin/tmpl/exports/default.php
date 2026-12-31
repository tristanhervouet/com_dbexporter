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

/** @var \Joomla\Component\DBExporter\Administrator\View\Exports\HtmlView $this */
HTMLHelper::_('bootstrap.tooltip');
HTMLHelper::_('behavior.multiselect');
HTMLHelper::_('bootstrap.popover', '.hasPopover', ['trigger' => 'hover focus']);

$user      = Factory::getUser();
$userId    = $user->id;
$listOrder = $this->state->get('list.ordering', 'a.id');
$listDirn  = $this->state->get('list.direction', 'DESC');
$canOrder  = $user->authorise('core.edit.state', 'com_dbexporter');
$saveOrder = $listOrder === 'a.ordering';

$urlBase = Uri::base() . 'index.php?option=com_dbexporter';
$downloadUrl = $urlBase . '&task=display.download&' . Factory::getSession()->getFormToken() . '=1';
?>
<form action="<?php echo Route::_($urlBase . '&view=exports'); ?>" method="post" name="adminForm" id="adminForm">
    <div class="row">
        <div class="col-md-12">
            <div id="j-main-container" class="j-main-container">
                <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
                <?php if (empty($this->items)) : ?>
                    <div class="alert alert-info">
                        <span class="icon-info-circle" aria-hidden="true"></span>
                        <?php echo Text::_('COM_DBEXPORTER_NO_ITEMS'); ?>
                    </div>
                <?php else : ?>
                    <table class="table table-striped" id="dbexporterList">
                        <thead>
                            <tr>
                                <td class="w-1 text-center">
                                    <?php echo HTMLHelper::_('grid.checkall'); ?>
                                </td>
                                <th scope="col" class="w-1 text-center">
                                    <?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?>
                                </th>
                                <th scope="col" class="w-30">
                                    <?php echo HTMLHelper::_('searchtools.sort', 'JGLOBAL_TITLE', 'a.title', $listDirn, $listOrder); ?>
                                </th>
                                <th scope="col" class="w-10 text-center">
                                    <?php echo Text::_('COM_DBEXPORTER_HEADING_FORMAT'); ?>
                                </th>
                                <th scope="col" class="w-10 text-center">
                                    <?php echo Text::_('COM_DBEXPORTER_HEADING_FILENAME'); ?>
                                </th>
                                <th scope="col" class="w-10 text-center">
                                    <?php echo HTMLHelper::_('searchtools.sort', 'JSTATUS', 'a.state', $listDirn, $listOrder); ?>
                                </th>
                                <th scope="col" class="w-15">
                                    <?php echo HTMLHelper::_('searchtools.sort', 'JDATE', 'a.created', $listDirn, $listOrder); ?>
                                </th>
                                <th scope="col" class="w-5 d-none d-md-table-cell">
                                    <?php echo Text::_('COM_DBEXPORTER_HEADING_SIZE'); ?>
                                </th>
                                <th scope="col" class="w-5 d-none d-md-table-cell">
                                    <?php echo Text::_('COM_DBEXPORTER_HEADING_TABLES_COUNT'); ?>
                                </th>
                                <th scope="col" class="w-1 d-none d-md-table-cell">
                                    <?php echo Text::_('COM_DBEXPORTER_HEADING_DOWNLOAD'); ?>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($this->items as $i => $item) :
                                $canEdit    = $user->authorise('core.edit', 'com_dbexporter.preset.' . $item->id);
                                $canCheckin = $user->authorise('core.manage', 'com_checkin') || $item->checked_out == $userId || is_null($item->checked_out);
                                $canChange  = $user->authorise('core.edit.state', 'com_dbexporter.preset.' . $item->id) && $canCheckin;

                                $decoded = json_decode($item->tables ?? '[]', true) ?: [];
                                $tableCount = count($decoded);
                            ?>
                                <tr class="row<?php echo $i % 2; ?>">
                                    <td class="text-center">
                                        <?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $item->title); ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($canEdit) : ?>
                                            <a href="<?php echo Route::_($urlBase . '&task=preset.edit&id=' . (int) $item->id); ?>">
                                                <?php echo (int) $item->id; ?>
                                            </a>
                                        <?php else : ?>
                                            <?php echo (int) $item->id; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($canEdit) : ?>
                                            <a href="<?php echo Route::_($urlBase . '&task=preset.edit&id=' . (int) $item->id); ?>">
                                                <?php echo $this->escape($item->title); ?>
                                            </a>
                                        <?php else : ?>
                                            <?php echo $this->escape($item->title); ?>
                                        <?php endif; ?>
                                        <div class="small">
                                            <?php echo $this->escape($item->alias); ?>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-info text-uppercase"><?php echo $this->escape($item->format); ?></span>
                                    </td>
                                    <td class="text-center">
                                        <code><?php echo $this->escape($item->filename); ?></code>
                                    </td>
                                    <td class="text-center">
                                        <?php echo HTMLHelper::_('jgrid.published', $item->state, $i, 'exports.', $canChange, 'cb'); ?>
                                    </td>
                                    <td class="small">
                                        <?php echo HTMLHelper::_('date', $item->created, Text::_('DATE_FORMAT_LC4')); ?>
                                    </td>
                                    <td class="small d-none d-md-table-cell" title="<?php echo Text::_('COM_DBEXPORTER_HEADING_SIZE'); ?>">
                                        <?php echo $this->escape($this->estimateExportSize($decoded)); ?>
                                    </td>
                                    <td class="text-center small d-none d-md-table-cell">
                                        <?php echo $tableCount; ?>
                                    </td>
                                    <td class="text-center d-none d-md-table-cell">
                                        <a href="<?php echo $downloadUrl; ?>&preset_id=<?php echo (int) $item->id; ?>&export_format=<?php echo urlencode($item->format); ?>&filename=<?php echo urlencode($item->filename); ?>"
                                           class="btn btn-mini btn-success"
                                           title="<?php echo Text::_('COM_DBEXPORTER_ACTION_DOWNLOAD'); ?>">
                                            <span class="icon-download" aria-hidden="true"></span>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <?php echo $this->pagination->getListFooter(); ?>
                <?php endif; ?>

                <input type="hidden" name="task" value="" />
                <input type="hidden" name="boxchecked" value="0" />
                <?php echo HTMLHelper::_('form.token'); ?>
            </div>
        </div>
    </div>
</form>
