<?php

/*
 * DealsImport (level 87) - import deals from an Excel/CSV file, safely.
 * WithHeadingRow: the first row names the columns (title, price, active,
 * airline_id), so column ORDER in the file does not matter.
 * WithValidation + SkipsOnFailure: every row is validated like a FormRequest;
 * bad rows are skipped and collected in failures() instead of killing the
 * whole import - the controller reports them row by row. Valid rows still
 * land. (All-or-nothing would be: validate everything first, then save.)
 * ToModel: turn one valid row into one (unsaved) Deal; the package saves it.
 */

namespace App\Imports;

use App\Models\Deal;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class DealsImport implements SkipsOnFailure, ToModel, WithChunkReading, WithHeadingRow, WithValidation
{
    use SkipsFailures; // gives failures(): the skipped rows + why

    /** @var Deal[] the deals this import created (the controller tags them "imported") */
    public array $imported = [];

    // Normalise before validation: Excel may hand us true/false or 1.0,
    // a hand-edited CSV may say yes/no - turn them all into 1/0 first.
    public function prepareForValidation(array $data, int $index): array
    {
        if (array_key_exists('active', $data) && filled($data['active'])) {
            // FILTER_NULL_ON_FAILURE: unknown words stay as-is, so validation
            // can report them instead of silently becoming 0.
            $bool = filter_var($data['active'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($bool !== null) {
                $data['active'] = $bool ? 1 : 0;
            }
        }

        return $data;
    }

    public function model(array $row): Deal
    {
        $deal = new Deal([
            'title' => trim((string) $row['title']),
            'price' => (int) $row['price'],
            // Accept 1/0, true/false and yes/no from hand-edited files.
            'active' => filter_var($row['active'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'airline_id' => filled($row['airline_id'] ?? null) ? (int) $row['airline_id'] : null,
            // user_id stays null: imported deals are lab deals, owned by nobody,
            // exactly like the seeded ones - never silently owned by a user.
        ]);

        $this->imported[] = $deal;

        return $deal;
    }

    public function rules(): array
    {
        // Same rules as StoreDealRequest (level 14), per row: "*.title" etc.
        return [
            '*.title' => ['required', 'string', 'min:3', 'max:120'],
            '*.price' => ['required', 'integer', 'min:1', 'max:10000000'],
            '*.active' => ['nullable', 'in:0,1,true,false,yes,no'],
            '*.airline_id' => ['nullable', 'integer', 'exists:airlines,id'],
        ];
    }

    // Read 100 rows at a time instead of loading a huge file into memory.
    // (The controller also caps the file at 200 rows for this lab.)
    public function chunkSize(): int
    {
        return 100;
    }
}
