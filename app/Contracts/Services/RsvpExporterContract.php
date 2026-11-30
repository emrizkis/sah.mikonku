<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Models\Invitation;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

interface RsvpExporterContract
{
    public function export(Invitation $invitation): BinaryFileResponse;
}
