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
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\Utilities\ArrayHelper;

/**
 * Preset edit controller.
 *
 * @since  1.0.0
 */
class PresetController extends FormController
{
    /**
     * The prefix to use with controller messages.
     *
     * @var    string
     * @since  1.0.0
     */
    protected $text_prefix = 'COM_DBEXPORTER';

    /**
     * The URL view list variable.
     * Override to redirect to 'exports' instead of 'presets' on cancel/save.
     *
     * @var    string
     * @since  1.0.0
     */
    protected $view_list = 'exports';

    /**
     * The saved record ID (captured by postSaveHook).
     *
     * @var    integer
     * @since  1.0.0
     */
    protected $savedRecordId = 0;

    /**
     * Method to get a model object, loading it if required.
     *
     * @param   string  $name    The model name.
     * @param   string  $prefix  The class prefix.
     * @param   array   $config  Configuration array for model.
     *
     * @return  \Joomla\CMS\MVC\Model\BaseDatabaseModel
     *
     * @since   1.0.0
     */
    public function getModel($name = 'Preset', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }

    /**
     * Captures the record ID after save.
     *
     * postSaveHook() is called INSIDE parent::save(), AFTER the model's save()
     * has completed (which should have set the state), but BEFORE parent::save()
     * returns to our override. This is the ONLY place where we can access the
     * same model instance that was used during the save.
     *
     * @param   \Joomla\CMS\MVC\Model\BaseDatabaseModel  $model      The data model object.
     * @param   array                                      $validData  The validated data.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function postSaveHook(\Joomla\CMS\MVC\Model\BaseDatabaseModel $model, $validData = [])
    {
        // Try the model state first (set by AdminModel::save)
        $id = (int) $model->getState($model->getName() . '.id');

        // Fallback 1: use the database last insert ID
        if (!$id) {
            try {
                $db = Factory::getDbo();
                $id = (int) $db->insertid();
            } catch (\Throwable $e) {
                // Ignore
            }
        }

        // Fallback 2: query by title (for new records)
        if (!$id && !empty($validData['title'])) {
            try {
                $db    = Factory::getDbo();
                $query = $db->createQuery()
                    ->select($db->quoteName('id'))
                    ->from($db->quoteName('#__dbexporter_presets'))
                    ->where($db->quoteName('title') . ' = :title')
                    ->order($db->quoteName('id') . ' DESC')
                    ->bind(':title', $validData['title'])
                    ->setLimit(1);
                $id = (int) $db->setQuery($query)->loadResult();
            } catch (\Throwable $e) {
                // Ignore
            }
        }

        $this->savedRecordId = $id;
    }

    /**
     * Override save to ensure correct redirect after saving a new record.
     *
     * The tables data injection is handled by PresetModel::save() which reads
     * from the raw request (jform_tables_json). We only override save() here
     * to fix the redirect URL for new records.
     *
     * @param   string|null  $key     The name of the primary key of the URL variable.
     * @param   string|null  $urlVar  The name of the URL variable if different from the primary key.
     *
     * @return  boolean  True if successful, false otherwise.
     *
     * @since   1.0.0
     */
    public function save($key = null, $urlVar = null)
    {
        // Remember the task before calling parent
        $task = $this->getTask();

        // Call the parent save — this will call postSaveHook() internally
        // which captures the new record ID.
        $result = parent::save($key, $urlVar);

        if (!$result) {
            return false;
        }

        // Override the redirect for 'apply' task to ensure the new ID is in the URL.
        // parent::save() may have set a redirect without the ID (if the model state
        // wasn't properly propagated), so we override it here.
        if ($task === 'apply' && $this->savedRecordId) {
            $this->setRedirect(
                Route::_(
                    'index.php?option=com_dbexporter&view=preset&layout=edit&id=' . $this->savedRecordId,
                    false
                )
            );
        }

        return true;
    }

    /**
     * AJAX endpoint: returns the list of database tables as JSON.
     *
     * Used by the preset edit UI to populate the "Load all tables" picker
     * and the autocomplete suggestion list.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function ajaxTables()
    {
        $app = Factory::getApplication();

        // Session::checkToken() also exits on failure.
        if (!$app->checkToken()) {
            echo json_encode(['error' => Text::_('JINVALID_TOKEN')]);
            $app->close();
        }

        // SECURITY: Check authorization
        if (!$app->getIdentity()->authorise('core.manage', 'com_dbexporter')) {
            echo json_encode(['error' => Text::_('JERROR_ALERTNOAUTHOR')]);
            $app->close();
        }

        try {
            $model = $this->getModel('Tables', 'Administrator');
            echo $model->getItemsAsJson();
        } catch (\Throwable $e) {
            echo '[]';
        }

        $app->close();
    }

    /**
     * AJAX endpoint: returns the row count for a table filtered by category.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function ajaxRowCount()
    {
        $app = Factory::getApplication();

        // The JS sends the token as a URL parameter on a GET request, so we
        // must check the "request" bag (GET + POST), not just POST.
        if (!$app->getSession()->checkToken('request')) {
            echo json_encode(['error' => Text::_('JINVALID_TOKEN')]);
            $app->close();
        }

        // SECURITY: Check authorization
        if (!$app->getIdentity()->authorise('core.manage', 'com_dbexporter')) {
            echo json_encode(['error' => Text::_('JERROR_ALERTNOAUTHOR')]);
            $app->close();
        }

        $tableName = $app->input->getString('table', '');
        // Support both single catid (int) and multiple catids (comma-separated)
        $catidsRaw = $app->input->getString('catid', '');

        // Parse catids into an array of integers
        $catids = array_filter(array_map('intval', explode(',', $catidsRaw)), function ($v) { return $v > 0; });

        if ($tableName === '' || empty($catids)) {
            echo json_encode(['count' => 0]);
            $app->close();
        }

        try {
            $db       = Factory::getDbo();
            $dbprefix = $db->getPrefix();
            $realName = str_replace('#__', $dbprefix, $tableName);
            $realName = preg_replace('/[^a-zA-Z0-9_]/', '', $realName);

            if ($realName === '') {
                echo json_encode(['count' => 0]);
                $app->close();
            }

            $query = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName($realName))
                ->where($db->quoteName('catid') . ' IN (' . implode(', ', array_map('intval', $catids)) . ')');

            $db->setQuery($query);
            $count = (int) $db->loadResult();

            echo json_encode(['count' => $count]);
        } catch (\Throwable $e) {
            echo json_encode(['count' => 0]);
        }

        $app->close();
    }

    /**
     * AJAX endpoint: returns the list of fields for a given table as JSON.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function ajaxFields()
    {
        $app = Factory::getApplication();

        if (!$app->checkToken()) {
            echo json_encode(['error' => Text::_('JINVALID_TOKEN')]);
            $app->close();
        }

        // SECURITY: Check authorization
        if (!$app->getIdentity()->authorise('core.manage', 'com_dbexporter')) {
            echo json_encode(['error' => Text::_('JERROR_ALERTNOAUTHOR')]);
            $app->close();
        }

        try {
            $model = $this->getModel('Fields', 'Administrator');
            echo $model->getItemsAsJson();
        } catch (\Throwable $e) {
            echo '[]';
        }

        $app->close();
    }
}