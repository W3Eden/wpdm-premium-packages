<?php
/**
 * Common Variables for Legacy Payment Methods
 *
 * Base class for legacy payment gateway implementations.
 *
 * @package WPDMPP\Libs
 * @deprecated 7.0.0 Use PaymentGatewayInterface instead
 */

namespace WPDMPP\Libs;

if (!defined('ABSPATH')) {
    exit;
}

class CommonVars
{
    /**
     * Currency code
     * @var string
     */
    public $Currency = 'USD';

    /**
     * Order title
     * @var string
     */
    public $OrderTitle;

    /**
     * Payment amount
     * @var float
     */
    public $Amount;

    /**
     * Invoice number
     * @var string
     */
    public $InvoiceNo;

    /**
     * Order ID
     * @var string
     */
    public $OrderID;

    /**
     * Gateway settings
     * @var array
     */
    public $Settings;

    /**
     * Verification error message
     * @var string
     */
    public $VerificationError;

    /**
     * Gateway display name
     * @var string
     */
    public $GatewayName;

    /**
     * Gateway URL
     * @var string
     */
    public $URL;

    /**
     * Get gateway name
     *
     * @return string
     */
    public function getName(): string
    {
        return $this->GatewayName ?? '';
    }
}
