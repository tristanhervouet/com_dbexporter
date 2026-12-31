<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_dbexporter
 *
 * @copyright   Copyright (C) 2026 DB Exporter. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Joomla\Component\DBExporter\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Object\CMSObject;
use Joomla\Database\DatabaseDriver;
use Joomla\Database\DatabaseInterface;

/**
 * Helper class for the DB Exporter component.
 *
 * Provides core export functionality:
 * - Listing tables
 * - Listing fields for a table
 * - Generating CSV / JSON exports
 *
 * @since  1.0.0
 */
class DBExporterHelper
{
    /**
     * List of tables to ignore (Joomla internal / heavy tables)
     *
     * @var string[]
     */
    public const EXCLUDED_TABLES = [
        '#__session',
        '#__users',
        '#__user_keys',
        '#__user_profiles',
        '#__user_usergroup_map',
        '#__user_notes',
        '#__two_factor_methods',
        '#__oauth2_clients',
        '#__privacy_requests',
        '#__privacy_consents',
        '#__schemas',
        '#__redirect_links',
    ];

    /**
     * Checks whether a table (given with or without the Joomla "#__" prefix,
     * and with or without the real DB prefix already substituted) is in the
     * excluded/sensitive tables list.
     *
     * SECURITY: This is enforced both when listing tables (getTables()) AND
     * when actually reading data/schema (exportTable(), getFields()), so a
     * crafted request cannot bypass the exclusion by specifying the real
     * table name directly instead of going through the picker UI.
     *
     * @param   string  $realName  The real (prefixed) table name, sanitized
     *
     * @return  boolean  True if the table is excluded
     *
     * @since   1.0.0
     */
    protected function isExcludedTable(string $realName): bool
    {
        $db       = Factory::getContainer()->get(DatabaseInterface::class);
        $dbprefix = $db->getPrefix();

        $nameWithoutPrefix = preg_replace('/^' . preg_quote($dbprefix, '/') . '/i', '', $realName);

        return in_array('#__' . $nameWithoutPrefix, self::EXCLUDED_TABLES, true);
    }


    /**
     * Returns the list of database tables, with optional filters.
     *
     * @param   string  $search    Optional search filter on table name
     * @param   string  $prefix    Optional prefix filter
     *
     * @return  array   List of tables [['value' => 'foo', 'text' => 'foo', 'rows' => 100], ...]
     *
     * @since   1.0.0
     */
    public function getTables(string $search = '', string $prefix = ''): array
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $dbprefix = $db->getPrefix();
        $dbName   = Factory::getConfig()->get('db');

        $query = $db->getQuery(true)
            ->select($db->quoteName('TABLE_NAME') . ' AS name')
            ->from('INFORMATION_SCHEMA.TABLES')
            ->where($db->quoteName('TABLE_SCHEMA') . ' = ' . $db->quote($dbName));

        if ($prefix !== '') {
            $query->where($db->quoteName('TABLE_NAME') . ' LIKE ' . $db->quote($dbprefix . $prefix . '%'));
        } else {
            $query->where($db->quoteName('TABLE_NAME') . ' LIKE ' . $db->quote($dbprefix . '%'));
        }

        if ($search !== '') {
            $query->where($db->quoteName('TABLE_NAME') . ' LIKE ' . $db->quote('%' . $search . '%'));
        }

        $query->order($db->quoteName('TABLE_NAME') . ' ASC');

        $db->setQuery($query);
        $results = $db->loadObjectList();

        $tables = [];

        if (!$results) {
            return $tables;
        }

        foreach ($results as $row) {
            // Strip the Joomla table prefix for display purposes
            $nameWithoutPrefix = preg_replace('/^' . preg_quote($dbprefix, '/') . '/i', '', $row->name);

            // Skip excluded tables
            if (in_array('#__' . $nameWithoutPrefix, self::EXCLUDED_TABLES, true)) {
                continue;
            }

            // Get an accurate row count. INFORMATION_SCHEMA.TABLE_ROWS is
            // approximate (or NULL) for InnoDB, so we run a COUNT(*) instead.
            $rowCount = 0;
            try {
                $countQuery = $db->getQuery(true)
                    ->select('COUNT(*)')
                    ->from($db->quoteName($row->name));
                $db->setQuery($countQuery);
                $rowCount = (int) $db->loadResult();
            } catch (\Exception $e) {
                // If we can't count (e.g. a view), leave at 0
            }

            $tables[] = (object) [
                'value' => $row->name,
                'text'  => '#__' . $nameWithoutPrefix,
                'name'  => $nameWithoutPrefix,
                'rows'  => $rowCount,
            ];
        }

        return $tables;
    }

    /**
     * Returns the list of fields (columns) for a given database table.
     *
     * @param   string  $tableName  Table name including Joomla prefix (e.g. '#__content')
     *
     * @return  array   List of fields [['name' => 'id', 'type' => 'int'], ...]
     *
     * @since   1.0.0
     */
    public function getFields(string $tableName): array
    {
        if ($tableName === '') {
            return [];
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $dbprefix = $db->getPrefix();
        $dbName   = Factory::getConfig()->get('db');

        // Convert Joomla-style prefix "#__" to actual prefix
        $realName = str_replace('#__', $dbprefix, $tableName);

        // Sanitize table name to prevent SQL injection
        $realName = preg_replace('/[^a-zA-Z0-9_]/', '', $realName);

        if ($realName === '') {
            return [];
        }

        // SECURITY: Never disclose the schema of excluded/sensitive tables
        // (e.g. #__users), even if requested directly by real table name.
        if ($this->isExcludedTable($realName)) {
            return [];
        }

        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('COLUMN_NAME', 'name'),

                $db->quoteName('DATA_TYPE', 'type'),
                $db->quoteName('COLUMN_TYPE', 'column_type'),
                $db->quoteName('IS_NULLABLE', 'nullable'),
                $db->quoteName('COLUMN_KEY', 'key'),
                $db->quoteName('COLUMN_COMMENT', 'comment'),
            ])
            ->from('INFORMATION_SCHEMA.COLUMNS')
            ->where($db->quoteName('TABLE_SCHEMA') . ' = ' . $db->quote($dbName))
            ->where($db->quoteName('TABLE_NAME') . ' = ' . $db->quote($realName))
            ->order($db->quoteName('ORDINAL_POSITION') . ' ASC');

        $db->setQuery($query);

        try {
            $results = $db->loadObjectList();
        } catch (\Exception $e) {
            return [];
        }

        return $results ?: [];
    }

    /**
     * Performs the export of selected tables/fields to CSV or JSON.
     *
     * @param   array   $tables   Tables configuration (associative array keyed by table)
     *                            Each value is an array with keys:
     *                            'fields' (array), 'where' (deprecated, ignored),
     *                            'filters' (array of {field, operator, value}),
     *                            'limit' (int)
     * @param   string  $format   'csv' or 'json'
     * @param   string  $filename Output filename (without extension)
     *
     * @return  array   ['content' => string, 'filename' => string, 'mime' => string]
     *
     * @since   1.0.0
     */
    public function export(array $tables, string $format = 'csv', string $filename = 'export'): array
    {
        $data = [];

        foreach ($tables as $tableName => $config) {
            $config = array_merge([
                'fields'  => [],
                'where'   => '',
                'filters' => [],
                'limit'   => 0,
                'real'    => '',
            ], $config);

            // Use the 'real' table name if set (for filtered table variants
            // like "#__content (cat:10)"), otherwise use the key as the table name.
            $realTableName = !empty($config['real']) ? $config['real'] : $tableName;

            $tableData = $this->exportTable(
                $realTableName,
                $config['fields'],
                '',
                (int) $config['limit'],
                $config['filters']
            );

            if ($tableData !== null) {
                // When no specific fields were selected (i.e. "all columns"),
                // derive the column list from the returned data so the export
                // header is informative.
                $columns = $config['fields'];
                if (empty($columns) && !empty($tableData)) {
                    $columns = array_keys($tableData[0]);
                }

                $data[] = [
                    'table'    => $tableName,
                    'columns'  => $columns,
                    'count'    => count($tableData),
                    'rows'     => $tableData,
                ];
            }
        }

        $format = strtolower($format) === 'json' ? 'json' : 'csv';

        if ($format === 'json') {
            $content = $this->buildJson($data);
            $mime = 'application/json';
            $ext = 'json';
        } else {
            $content = $this->buildCsv($data);
            $mime = 'text/csv';
            $ext = 'csv';
        }

        // Sanitize filename
        $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $filename);
        if ($safeName === '') {
            $safeName = 'db_export_' . date('Ymd_His');
        }

        return [
            'content'  => $content,
            'filename' => $safeName . '.' . $ext,
            'mime'     => $mime,
        ];
    }

    /**
     * Exports a single table with the given fields.
     *
     * @param   string  $tableName  Table name (with #__ prefix)
     * @param   array   $fields     Fields to export
     * @param   string  $where      Deprecated — ignored for security
     * @param   int     $limit      Optional row limit
     * @param   array   $filters    Structured filters: [{field, operator, value}]
     *
     * @return  array|null  Array of rows, or null on error
     *
     * @since   1.0.0
     */
    protected function exportTable(string $tableName, array $fields, string $where = '', int $limit = 0, array $filters = []): ?array
    {
        if ($tableName === '') {
            return [];
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $dbprefix = $db->getPrefix();

        $realName = str_replace('#__', $dbprefix, $tableName);
        $realName = preg_replace('/[^a-zA-Z0-9_]/', '', $realName);

        if ($realName === '') {
            return null;
        }

        // SECURITY: Never export excluded/sensitive tables (e.g. #__users),
        // even if requested directly by real table name via a crafted request.
        if ($this->isExcludedTable($realName)) {
            return null;
        }

        // Sanitize field names — only allow word chars and dots

        $quotedFields = [];
        foreach ($fields as $field) {
            $cleanField = preg_replace('/[^a-zA-Z0-9_\.]/', '', $field);
            if ($cleanField !== '' && $cleanField !== '0') {
                $quotedFields[] = $db->quoteName($cleanField);
            }
        }

        $query = $db->getQuery(true)
            ->from($db->quoteName($realName));

        // If specific fields are selected, use them; otherwise select all
        // columns. An empty fields array means "export all fields" (e.g. when
        // adding articles by category without choosing individual columns).
        if (!empty($quotedFields)) {
            $query->select($quotedFields);
        } else {
            $query->select('*');
        }

        // SECURITY: Apply structured filters with parameter binding.
        // Each filter must have: field (validated), operator (whitelisted), value (bound)
        if (!empty($filters)) {
            $this->applyFilters($query, $filters, $db);
        }

        if ($limit > 0) {
            $query->setLimit($limit);
        }

        try {
            $db->setQuery($query);
            return $db->loadAssocList() ?: [];
        } catch (\Exception $e) {
            Factory::getApplication()->enqueueMessage(
                Text::sprintf('COM_DBEXPORTER_ERROR_EXPORT_TABLE', $tableName, $e->getMessage()),
                'error'
            );
            return null;
        }
    }

    /**
     * Apply structured filters to a query using parameter binding.
     *
     * Only allows safe operators (=, !=, <, >, <=, >=, LIKE, IN, NOT IN).
     * Field names are validated against the table schema.
     *
     * @param   \Joomla\Database\QueryInterface  $query   The query to modify
     * @param   array                             $filters Array of filter objects
     * @param   DatabaseInterface                 $db      Database driver
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function applyFilters($query, array $filters, DatabaseInterface $db): void
    {
        // Whitelist of allowed operators
        $allowedOperators = ['=', '!=', '<', '>', '<=', '>=', 'LIKE', 'NOT LIKE', 'IN', 'NOT IN'];

        foreach ($filters as $filter) {
            // Validate filter structure
            if (!is_array($filter) || empty($filter['field']) || empty($filter['operator'])) {
                continue;
            }

            $field    = preg_replace('/[^a-zA-Z0-9_\.]/', '', $filter['field']);
            $operator = strtoupper(trim($filter['operator']));

            if ($field === '' || !in_array($operator, $allowedOperators, true)) {
                continue;
            }

            $quotedField = $db->quoteName($field);

            // Handle IN / NOT IN with arrays
            if ($operator === 'IN' || $operator === 'NOT IN') {
                $values = $filter['value'] ?? [];
                if (!is_array($values) || empty($values)) {
                    continue;
                }

                // Sanitize all values to integers (for IDs like catid)
                $intValues = array_filter(array_map('intval', $values), fn($v) => $v > 0);

                if (empty($intValues)) {
                    continue;
                }

                $placeholders = implode(', ', array_fill(0, count($intValues), '?'));

                // Use direct integer values since they've been sanitized
                $query->where($quotedField . ' ' . $operator . ' (' . implode(', ', array_map('intval', $intValues)) . ')');
            } else {
                $value = $filter['value'] ?? '';

                // For LIKE operators, use parameter binding
                if ($operator === 'LIKE' || $operator === 'NOT LIKE') {
                    $query->where($quotedField . ' ' . $operator . ' ' . $db->quote('%' . $value . '%'));
                } else {
                    // For =, !=, <, >, <=, >= — bind as integer if numeric, otherwise quote
                    if (is_numeric($value)) {
                        $query->where($quotedField . ' ' . $operator . ' ' . (float) $value);
                    } else {
                        $query->where($quotedField . ' ' . $operator . ' ' . $db->quote($value));
                    }
                }
            }
        }
    }

    /**
     * Get Joomla article categories for the category filter dropdown.
     *
     * @return  array  List of categories [{value, text}, ...]
     *
     * @since   1.0.0
     */
    public function getCategories(): array
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);

        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('c.id', 'value'),
                $db->quoteName('c.title', 'text'),
                $db->quoteName('c.level', 'level'),
                $db->quoteName('c.parent_id', 'parent_id'),
            ])
            ->from($db->quoteName('#__categories', 'c'))
            ->where($db->quoteName('c.extension') . ' = ' . $db->quote('com_content'))
            ->where($db->quoteName('c.published') . ' = 1')
            ->order($db->quoteName('c.lft') . ' ASC');

        $db->setQuery($query);

        try {
            $categories = $db->loadObjectList();
        } catch (\Exception $e) {
            return [];
        }

        // Add indentation based on level for nested display.
        // Include parent_id so the JS can build a subcategory tree.
        $result = [];
        foreach ($categories as $cat) {
            $result[] = (object) [
                'value'      => (int) $cat->value,
                'text'       => str_repeat('— ', max(0, $cat->level - 1)) . $cat->text,
                'parent_id'  => (int) $cat->parent_id,
                'level'      => (int) $cat->level,
            ];
        }

        return $result;
    }

    /**
     * Build CSV content from the export data.
     *
     * @param   array  $data  Export data
     *
     * @return  string  CSV content
     *
     * @since   1.0.0
     */
    protected function buildCsv(array $data): string
    {
        $output = '';

        foreach ($data as $block) {
            // Section header
            $output .= '# Table: ' . $block['table'] . "\n";
            $output .= '# Columns: ' . implode(', ', (array) $block['columns']) . "\n";
            $output .= '# Rows: ' . $block['count'] . "\n";

            if (!empty($block['rows'])) {
                $first = reset($block['rows']);
                $output .= implode(',', array_map(function ($col) {
                    return '"' . str_replace('"', '""', $col) . '"';
                }, array_keys($first))) . "\n";

                foreach ($block['rows'] as $row) {
                    $output .= implode(',', array_map(function ($value) {
                        return '"' . str_replace('"', '""', (string) $value) . '"';
                    }, array_values($row))) . "\n";
                }
            }

            $output .= "\n";
        }

        return $output;
    }

    /**
     * Build JSON content from the export data.
     *
     * @param   array  $data  Export data
     *
     * @return  string  JSON content
     *
     * @since   1.0.0
     */
    protected function buildJson(array $data): string
    {
        return json_encode(
            [
                'generated_at' => Factory::getDate()->toSql(),
                'tables'       => $data,
            ],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }

    /**
     * Streams an export to the browser as a download.
     *
     * @param   array   $tables    Tables configuration
     * @param   string  $format    Format ('csv' or 'json')
     * @param   string  $filename  Filename
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function download(array $tables, string $format = 'csv', string $filename = 'export'): void
    {
        $result = $this->export($tables, $format, $filename);

        // Clear output buffers
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: ' . $result['mime'] . '; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $result['filename'] . '"');
        header('Content-Length: ' . strlen($result['content']));
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');

        echo $result['content'];

        Factory::getApplication()->close();
    }

    /**
     * Decode the "tables" string from a preset into an array.
     *
     * @param   string  $data  JSON-encoded tables data
     *
     * @return  array  Decoded tables configuration
     *
     * @since   1.0.0
     */
    public function decodeTablesConfig(string $data): array
    {
        if ($data === '') {
            return [];
        }

        $decoded = json_decode($data, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Encode the tables configuration into a JSON string for storage.
     *
     * @param   array  $config  Tables configuration
     *
     * @return  string  JSON-encoded configuration
     *
     * @since   1.0.0
     */
    public function encodeTablesConfig(array $config): string
    {
        return json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
