<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_dbexporter
 *
 * @copyright   Copyright (C) 2026 DB Exporter. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

defined('_JEXEC') or die;

// Redirect to the exports view — the presets view is deprecated.
// The exports view is the main list view for this component.
$app = \Joomla\CMS\Factory::getApplication();
$app->redirect(\Joomla\CMS\Router\Route::_('index.php?option=com_dbexporter&view=exports', false));