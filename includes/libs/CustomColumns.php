<?php
/**
 * Legacy Custom Columns Handler
 *
 * Provides backward compatibility bridge to new PackageColumnsService.
 *
 * @package WPDMPP\Libs
 * @deprecated 7.0.0 Use \WPDMPP\Admin\Package\PackageColumnsService instead
 */

namespace WPDMPP\Libs;

use WPDMPP\Admin\Package\PackageColumnsService;

if (!defined('ABSPATH')) {
    exit;
}

class CustomColumns
{
    /**
     * Get the new PackageColumnsService instance
     *
     * @return PackageColumnsService
     */
    public static function service(): PackageColumnsService
    {
        return PackageColumnsService::getInstance();
    }

    /**
     * Constructor - registers via new service
     *
     * @deprecated 7.0.0 Use PackageColumnsService::register()
     */
    function __construct()
    {
        // Register the new service
        self::service()->register();
    }

    /**
     * Add column headers
     *
     * @deprecated 7.0.0 Use PackageColumnsService::addColumnHeaders()
     * @param array $defaults Existing columns
     * @return array
     */
    function ColumnsTH($defaults)
    {
        return self::service()->addColumnHeaders($defaults);
    }

    /**
     * Render column content
     *
     * @deprecated 7.0.0 Use PackageColumnsService::renderColumnContent()
     * @param string $column_name Column identifier
     * @param int    $post_ID     Post ID
     */
    function ColumnsTD($column_name, $post_ID)
    {
        self::service()->renderColumnContent($column_name, $post_ID);
    }

    /**
     * Add sortable columns
     *
     * @deprecated 7.0.0 Use PackageColumnsService::addSortableColumns()
     * @param array $columns Existing columns
     * @return array
     */
    function Sortable($columns)
    {
        return self::service()->addSortableColumns($columns);
    }

    /**
     * Handle orderby
     *
     * @deprecated 7.0.0 Use PackageColumnsService::handleOrderBy()
     * @param array $vars Query vars
     * @return array
     */
    function OrderBy($vars)
    {
        return self::service()->handleOrderBy($vars);
    }
}

new CustomColumns();
