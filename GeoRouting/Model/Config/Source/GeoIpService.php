<?php
/**
 * Haxcode GeoRouting - GeoIP Service Source Model
 *
 * @category  Haxcode
 * @package   Haxcode_GeoRouting
 * @author    Haxcode
 * @copyright Copyright (c) 2024 Haxcode
 */

namespace Haxcode\GeoRouting\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class GeoIpService implements OptionSourceInterface
{
    /**
     * Get options
     *
     * @return array
     */
    public function toOptionArray()
    {
        return [
            ['value' => 'cloudflare', 'label' => __('Cloudflare')],
            ['value' => 'server_variable', 'label' => __('Server Variable (Generic)')]
        ];
    }
}
