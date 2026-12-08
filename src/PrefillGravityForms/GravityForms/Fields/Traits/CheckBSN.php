<?php

namespace OWC\PrefillGravityForms\GravityForms\Fields\Traits;

use OWC\PrefillGravityForms\Helpers;

trait CheckBSN
{
    protected function check_bsn_value_from_session(): string
    {
        $bsn = Helpers::currentUserHasBSN();

        if (empty($bsn)) {
            $bsn = $this->fake_session_bsn();
        }

        return $bsn;
    }

    /**
     * The BSN of DIGID_FAKE_SESSION, only in a local or development environment, like the DigiD plugin
     * does. In any other environment it would count as a DigiD login without one.
     *
     * @since NEXT
     */
    protected function fake_session_bsn(): string
    {
        if (! in_array(wp_get_environment_type(), ['local', 'development'], true)) {
            return '';
        }

        $bsn = $_ENV['DIGID_FAKE_SESSION'] ?? '';

        return is_string($bsn) ? trim($bsn) : '';
    }
}
