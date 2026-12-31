<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_dbexporter
 *
 * @copyright   Copyright (C) 2026 DB Exporter. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Component\DBExporter\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\Component\DBExporter\Administrator\Helper\DBExporterHelper;

/**
 * Default display controller.
 *
 * @since  1.0.0
 */
class DisplayController extends BaseController
{
    /**
     * The default view.
     *
     * @var    string
     * @since  1.0.0
     */
    protected $default_view = 'exports';

    /**
     * AJAX endpoint that returns the list of tables as JSON.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function ajaxTables()
    {
        $this->sendJson(function () {
            // SECURITY: Check authorization before disclosing database schema/data.
            if (!Factory::getApplication()->getIdentity()->authorise('core.manage', 'com_dbexporter')) {
                return json_encode(['error' => Text::_('JERROR_ALERTNOAUTHOR')]);
            }

            $model = $this->getModel('Tables', 'Administrator');
            return $model->getItemsAsJson();
        });
    }

    /**
     * AJAX endpoint that returns the list of fields for a table as JSON.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function ajaxFields()
    {
        $this->sendJson(function () {
            // SECURITY: Check authorization before disclosing database schema.
            if (!Factory::getApplication()->getIdentity()->authorise('core.manage', 'com_dbexporter')) {
                return json_encode(['error' => Text::_('JERROR_ALERTNOAUTHOR')]);
            }

            $model = $this->getModel('Fields', 'Administrator');
            return $model->getItemsAsJson();
        });
    }

    /**
     * Streams the export to the browser.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function download()
    {
        $app = Factory::getApplication();

        // SECURITY: Verify the CSRF token. The list view's download link embeds
        // the form token as a URL parameter (per Joomla's GET-link convention),
        // so we must check the "request" bag (GET + POST).
        if (!$app->getSession()->checkToken('request')) {
            $app->enqueueMessage(Text::_('JINVALID_TOKEN'), 'error');
            $app->redirect('index.php?option=com_dbexporter&view=exports');
            return;
        }

        // SECURITY: Check authorization before allowing any data export.
        if (!$app->getIdentity()->authorise('core.manage', 'com_dbexporter')) {
            $app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');
            $app->redirect('index.php?option=com_dbexporter&view=exports');
            return;
        }

        $model = $this->getModel('Export', 'Administrator');
        $model->download();
    }

    /**
     * Method to send a JSON response.
     *
     * @param   \Closure  $callback  The callback that returns the JSON string
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function sendJson(\Closure $callback): void
    {
        // Check the token
        if (!Factory::getApplication()->getSession()->checkToken('request')) {
            header('Content-Type: application/json');
            echo json_encode(['error' => Text::_('JINVALID_TOKEN')]);
            Factory::getApplication()->close();
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        try {
            echo $callback();
        } catch (\Throwable $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }

        Factory::getApplication()->close();
    }
}
