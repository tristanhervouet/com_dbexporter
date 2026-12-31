<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_dbexporter
 *
 * @copyright   Copyright (C) 2026 DB Exporter. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Component\DBExporter\Administrator\Extension;

use Joomla\CMS\Component\Router\RouterServiceInterface;
use Joomla\CMS\Component\Router\RouterServiceTrait;
use Joomla\CMS\Extension\MVCComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Component class for com_dbexporter.
 *
 * Extends MVCComponent so the framework knows how to resolve controllers,
 * models and views from the Joomla\Component\DBExporter\Administrator
 * namespace through the MVC factory that the service provider registers.
 *
 * The RouterServiceInterface + RouterServiceTrait are required so the
 * service provider can inject the router factory via setRouterFactory().
 *
 * @since  1.0.0
 */
class DBExporterComponent extends MVCComponent implements RouterServiceInterface
{
    use RouterServiceTrait;
}