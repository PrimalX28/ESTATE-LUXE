<?php

namespace App\Contracts;

use App\Models\AgencySetting;

interface AgencySettingInterface
{
    public function getSingleton(): ?AgencySetting;

    public function getTimezone(): ?string;

    public function persist(array $attributes): AgencySetting;
}
