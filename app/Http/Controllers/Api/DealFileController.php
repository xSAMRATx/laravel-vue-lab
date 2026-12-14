<?php

/*
 * DealFileController (levels 86-88) - deals as files: Excel/CSV out, Excel/CSV
 * in, and a PDF. Downloads are plain links in Vue (<a href="/api/...">), not
 * axios: the browser handles "save file" itself when the response says
 * Content-Disposition: attachment. Only the import (a file UPLOAD) uses
 * axios + FormData, like module 8.
 */

namespace App\Http\Controllers\Api;

use App\Exports\DealsExport;
use App\Http\Controllers\Controller;
use App\Imports\DealsImport;
use App\Models\Deal;
use App\Models\Tag;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DealFileController extends Controller
{
    public const MAX_IMPORT_ROWS = 200;

    // GET /api/deals-export/xlsx  (level 86) - same class, two file types.
    public function exportXlsx(): BinaryFileResponse
    {
        return Excel::download(new DealsExport, 'deals.xlsx');
    }

    // GET /api/deals-export/csv
    public function exportCsv(): BinaryFileResponse
    {
        return Excel::download(new DealsExport, 'deals.csv', \Maatwebsite\Excel\Excel::CSV);
    }

    // GET /api/deals-import/sample (level 87) - a tiny CSV to edit and re-upload.
    // The last row is invalid on purpose, so you can see a row error reported.
    public function sample(): Response
    {
        $csv = "title,price,active,airline_id\n"
            ."Imported Dhaka to Cox's Bazar,4500,1,\n"
            ."Imported Sylhet tea garden trip,6200,1,\n"
            .",not-a-price,1,\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="deals-import-sample.csv"',
        ]);
    }

    // POST /api/deals-import (level 87) - upload, validate per row, report back.
    public function import(Request $request): JsonResponse
    {
        // Same upload-validation idea as module 8 (level 64): type + size first.
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:1024'], // max = KB: 1 MB
        ]);

        $file = $request->file('file');

        // Count rows before importing so a giant file is refused up front.
        $rows = Excel::toArray(new DealsImport, $file)[0] ?? [];
        if (count($rows) > self::MAX_IMPORT_ROWS) {
            return response()->json([
                'message' => 'That file has '.count($rows).' rows; this lab imports at most '.self::MAX_IMPORT_ROWS.' at a time.',
            ], 422);
        }

        $import = new DealsImport;

        // One transaction: valid rows land together; an unexpected crash rolls
        // everything back instead of leaving a half-imported file behind.
        // (Rows that fail VALIDATION are skipped and reported, not fatal.)
        DB::transaction(function () use ($import, $file) {
            Excel::import($import, $file);

            // Tag what arrived, so imported deals are easy to find (and delete) later.
            if ($import->imported) {
                $tag = Tag::firstOrCreate(['slug' => 'imported'], ['name' => 'Imported']);
                foreach ($import->imported as $deal) {
                    $deal->tags()->syncWithoutDetaching([$tag->id]);
                }
            }
        });

        return response()->json([
            'imported' => count($import->imported),
            'titles' => array_map(fn (Deal $deal) => $deal->title, $import->imported),
            // failures(): one entry per broken rule - group them by spreadsheet
            // row, so Vue shows one line per bad row with all its problems.
            'errors' => $import->failures()
                ->groupBy(fn ($failure) => $failure->row())
                ->map(fn ($failures, $row) => [
                    'row' => $row,
                    'errors' => $failures->flatMap(fn ($failure) => $failure->errors())->all(),
                ])->values()->all(),
        ]);
    }

    // GET /api/deals-pdf (level 88) - Blade view -> PDF download via dompdf.
    // ?stream=1 opens it in the browser tab instead of downloading.
    public function pdf(Request $request): Response
    {
        $deals = Deal::query()->whereNull('user_id')->with('airline:id,name')->orderBy('id')->get();

        $pdf = Pdf::loadView('pdf.deals', ['deals' => $deals, 'generatedAt' => now()]);

        return $request->boolean('stream')
            ? $pdf->stream('deals.pdf')   // inline: view in the tab
            : $pdf->download('deals.pdf'); // attachment: save the file
    }
}
