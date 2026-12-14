<?php

/*
 * DealsExport (level 86) - maatwebsite/excel export of the lab deals.
 * Install: composer require maatwebsite/excel   (needs PHP zip + gd extensions)
 * The package asks three questions, one interface each:
 *   FromCollection  -> "which rows?"      collection()
 *   WithHeadings    -> "first row text?"  headings()
 *   WithMapping     -> "shape each row?"  map()
 * Excel::download(new DealsExport, 'deals.xlsx') does the rest - and the same
 * class makes a .csv, only the file name (and writer) changes.
 */

namespace App\Exports;

use App\Models\Deal;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class DealsExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection(): Collection
    {
        // Lab deals only (user_id null), with the airline name eager-loaded (level 68).
        return Deal::query()->whereNull('user_id')->with('airline:id,name')->orderBy('id')->get();
    }

    public function headings(): array
    {
        // title/price/active/airline_id match level 87's import, so this file
        // can be edited and imported straight back. id/airline/created_at are
        // extra information; the importer ignores columns it does not know.
        return ['id', 'title', 'price', 'active', 'airline', 'airline_id', 'created_at'];
    }

    public function map($deal): array
    {
        return [
            $deal->id,
            $deal->title,
            $deal->price,
            $deal->active ? 1 : 0, // 1/0 (not yes/no) so the import validation accepts it back
            $deal->airline?->name,
            $deal->airline_id,
            $deal->created_at?->toDateTimeString(),
        ];
    }
}
