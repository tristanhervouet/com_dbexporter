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

/**
 * Presets list model.
 *
 * This is an alias for the ExportsModel used to display presets listing.
 *
 * @since  1.0.0
 */
class PresetsModel extends ExportsModel
{
    /**
     * The model context
     *
     * @var    string
     * @since  1.0.0
     */
    protected $context = 'com_dbexporter.presets';
}
