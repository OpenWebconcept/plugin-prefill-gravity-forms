<?php

declare(strict_types=1);

namespace OWC\PrefillGravityForms\GravityForms\Fields\Traits;

/**
 * Trait to handle prefilled values for Gravity Forms fields.
 * Provides a method to retrieve the prefilled value for a Gravity Forms field, ensuring it is controlled server-side.
 *
 * @since NEXT
 */
trait PrefilledValue
{
    /**
     * Returns the value retrieved from the BRP, set server-side on the 'gform_pre_render'
     * and 'gform_pre_validation' hooks. The submitted value is never used for the checks,
     * because it is controlled by the client.
     */
    protected function get_prefilled_value(): string
    {
        return is_string($this->defaultValue) || is_numeric($this->defaultValue) ? (string) $this->defaultValue : '';
    }
}
