<?php
/**
 * Legacy Order Note Templates Handler
 *
 * Provides backward compatibility bridge to new OrderNoteTemplateService.
 *
 * @package WPDMPP
 * @deprecated 7.0.0 Use \WPDMPP\Admin\Order\OrderNoteTemplateService instead
 */

namespace WPDMPP;

use WPDMPP\Admin\Order\OrderNoteTemplateService;

if (!defined('ABSPATH')) {
    exit;
}

class OrderNoteTemplates
{
    /**
     * Get the new OrderNoteTemplateService instance
     *
     * @return OrderNoteTemplateService
     */
    public static function service(): OrderNoteTemplateService
    {
        return OrderNoteTemplateService::getInstance();
    }

    /**
     * Constructor - registers via new service
     *
     * @deprecated 7.0.0 Use OrderNoteTemplateService::register()
     */
    function __construct()
    {
        // Register the new service
        self::service()->register();
    }

    /**
     * AJAX: Get all templates
     *
     * @deprecated 7.0.0 Use OrderNoteTemplateService::ajaxGetTemplates()
     */
    function orderNoteTemplates()
    {
        self::service()->ajaxGetTemplates();
    }

    /**
     * Get all templates
     *
     * @deprecated 7.0.0 Use OrderNoteTemplateService::getTemplates()
     * @return array
     */
    function getOrderNoteTemplates()
    {
        return self::service()->getTemplates();
    }

    /**
     * AJAX: Save a template
     *
     * @deprecated 7.0.0 Use OrderNoteTemplateService::ajaxSaveTemplate()
     */
    function saveOrderNoteTemplate()
    {
        self::service()->ajaxSaveTemplate();
    }

    /**
     * AJAX: Get a template for editing
     *
     * @deprecated 7.0.0 Use OrderNoteTemplateService::ajaxGetTemplate()
     */
    function editOrderNoteTemplate()
    {
        self::service()->ajaxGetTemplate();
    }

    /**
     * AJAX: Delete a template
     *
     * @deprecated 7.0.0 Use OrderNoteTemplateService::ajaxDeleteTemplate()
     */
    function deleteOrderNoteTemplate()
    {
        self::service()->ajaxDeleteTemplate();
    }
}

new OrderNoteTemplates();
