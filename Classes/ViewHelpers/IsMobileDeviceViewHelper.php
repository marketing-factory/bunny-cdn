<?php

declare(strict_types=1);

namespace Mfd\BunnyCdn\ViewHelpers;

use TYPO3\CMS\Core\Context\Context;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Whether the client is using a mobile device.
 *
 * ```
 * <f:if condition="{bunny:isMobileDevice()}">...</f:if>
 * ```
 */
final class IsMobileDeviceViewHelper extends AbstractViewHelper
{
    public function __construct(private readonly Context $context) {}

    public function render(): bool
    {
        return (bool)$this->context->getPropertyFromAspect('bunnyCdn', 'mobileDevice', false);
    }
}
