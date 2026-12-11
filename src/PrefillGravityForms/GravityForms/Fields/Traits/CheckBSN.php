<?php

namespace OWC\PrefillGravityForms\GravityForms\Fields\Traits;

use OWC\PrefillGravityForms\Helpers;

trait CheckBSN
{
    protected function bsnValueFromSession(): string
    {
        return Helpers::currentUserHasBSN();
    }
}
