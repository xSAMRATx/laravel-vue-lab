<?php

/*
 * Levels — reads resources/levels/levels.json, the ONE file that describes every level.
 * To add a level later: add an entry to levels.json and a Vue file resources/js/levels/LevelNN.vue.
 *
 * For each file listed under "How this works" we look up the line that contains the "find" text,
 * so the line numbers shown in the app are always correct, even after the code changes.
 */

namespace App\Support;

use Illuminate\Support\Facades\File;

class Levels
{
    // Read and decode the JSON file (cached for the rest of this request).
    public static function data(): array
    {
        static $data = null;

        return $data ??= json_decode(File::get(resource_path('levels/levels.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public static function modules(): array
    {
        return self::data()['modules'];
    }

    // All levels; built levels get their file list resolved to real line numbers + a short code excerpt.
    public static function all(): array
    {
        return array_map(function (array $level) {
            $level['files'] = array_map([self::class, 'resolveFile'], $level['files'] ?? []);

            return $level;
        }, self::data()['levels']);
    }

    public static function isBuilt(int $number): bool
    {
        foreach (self::data()['levels'] as $level) {
            if ($level['number'] === $number) {
                return $level['built'] ?? false;
            }
        }

        return false;
    }

    // {"file": "...", "find": "public function index", "note": "..."} → adds "line", "code", "exists" and "url".
    private static function resolveFile(array $entry): array
    {
        $path = base_path($entry['file']);
        $entry['exists'] = is_file($path);
        $entry['line'] = null;
        $entry['code'] = null;

        if ($entry['exists'] && isset($entry['find'])) {
            $lines = file($path, FILE_IGNORE_NEW_LINES);

            foreach ($lines as $index => $text) {
                if (str_contains($text, $entry['find'])) {
                    $entry['line'] = $index + 1; // humans count lines from 1
                    $entry['code'] = implode("\n", array_slice($lines, $index, $entry['show'] ?? 6));
                    break;
                }
            }
        }

        // Clickable link that opens the exact line in VS Code (same idea as Flow Tracer).
        $entry['url'] = 'vscode://file/'.str_replace('\\', '/', $path).($entry['line'] ? ':'.$entry['line'] : '');

        return $entry;
    }
}
