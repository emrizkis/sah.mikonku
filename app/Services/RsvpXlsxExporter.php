<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\RsvpRepositoryContract;
use App\Contracts\Services\RsvpExporterContract;
use App\Models\Invitation;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RsvpXlsxExporter implements RsvpExporterContract
{
    public function __construct(
        private readonly RsvpRepositoryContract $rsvps,
    ) {}

    public function export(Invitation $invitation): BinaryFileResponse
    {
        $tempDir = storage_path('app/private/exports');

        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $safeSlug = preg_replace('/[^a-z0-9-]/', '', $invitation->slug) ?: 'invitation';
        $filename = sprintf('rsvp-%s-%s.xlsx', $safeSlug, now()->format('Ymd-His'));
        $fullPath = $tempDir.DIRECTORY_SEPARATOR.$filename;

        $writer = new Writer;
        $writer->openToFile($fullPath);

        // Matches columns in docs/RSVP PERNIKAHAN.xlsx
        $writer->addRow(Row::fromValues(['Nama', 'Kehadiran', 'Ucapan', 'Waktu']));

        // Stream rows lazily in chunks to keep RAM usage flat on Shared Hosting
        foreach ($this->rsvps->lazyAllForExport($invitation) as $rsvp) {
            $writer->addRow(Row::fromValues([
                $this->sanitizeSpreadsheetCell($rsvp->guest_name),
                $rsvp->attendance->label(),
                $this->sanitizeSpreadsheetCell($rsvp->wish_text),
                $rsvp->created_at?->timezone((string) config('app.timezone'))->format('d/m/Y H:i:s') ?? '-',
            ]));
        }

        $writer->close();

        return response()
            ->download($fullPath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'X-Content-Type-Options' => 'nosniff',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Mitigate OWASP Spreadsheet / CSV Formula Injection (DDE attacks).
     */
    public function sanitizeSpreadsheetCell(string $value): string
    {
        $trimmed = ltrim($value, " \t\r\n");

        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        if ($value !== '' && in_array($value[0], ["\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
