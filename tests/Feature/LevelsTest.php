<?php

/*
 * Tests for resources/levels/levels.json and GET /api/levels.
 * They fail when a level points at a file or a line of code that no longer exists — so the
 * "How this works" boxes can never silently go out of date.
 */

namespace Tests\Feature;

use App\Support\Levels;
use Tests\TestCase;

class LevelsTest extends TestCase
{
    public function test_there_are_exactly_100_levels_numbered_in_order(): void
    {
        $numbers = array_column(Levels::all(), 'number');

        $this->assertSame(range(1, 100), $numbers);
    }

    public function test_every_level_belongs_to_the_module_whose_range_contains_it(): void
    {
        foreach (Levels::all() as $level) {
            $module = collect(Levels::modules())->firstWhere('number', $level['module']);
            $this->assertNotNull($module, "Level {$level['number']} has an unknown module");
            $this->assertTrue($level['number'] >= $module['from'] && $level['number'] <= $module['to'], "Level {$level['number']} is outside its module");
        }
    }

    public function test_every_built_level_has_a_demo_and_working_file_references(): void
    {
        foreach (Levels::all() as $level) {
            if (! $level['built']) {
                continue;
            }

            $demo = resource_path(sprintf('js/levels/Level%02d.vue', $level['number']));
            $this->assertFileExists($demo, "Level {$level['number']} has no demo component");

            foreach (['title', 'goal', 'challenge'] as $key) {
                $this->assertNotEmpty($level[$key] ?? null, "Level {$level['number']} is missing {$key}");
            }

            $this->assertNotEmpty($level['files']);
            foreach ($level['files'] as $file) {
                $this->assertTrue($file['exists'], "Level {$level['number']}: {$file['file']} does not exist");
                if (isset($file['find'])) {
                    $this->assertNotNull($file['line'], "Level {$level['number']}: \"{$file['find']}\" not found in {$file['file']}");
                }
            }
        }
    }

    public function test_built_package_levels_say_how_to_install_the_package(): void
    {
        $packages = array_filter(Levels::all(), fn ($level) => $level['built'] && isset($level['package']));

        $this->assertCount(17, $packages); // VueUse, Day.js, vee-validate + Zod, Debugbar, Telescope, TanStack Query, Sanctum, spatie/permission, Socialite, query-builder, Scout, Intervention Image, medialibrary, vuedraggable, activitylog, Reverb, Echo + pusher-js
        foreach ($packages as $level) {
            $this->assertNotEmpty($level['package']['install'], "Level {$level['number']} has no install line");
        }
    }

    public function test_api_returns_modules_and_levels_with_line_numbers(): void
    {
        $response = $this->getJson('/api/levels')->assertOk();

        $response->assertJsonCount(12, 'modules')->assertJsonCount(100, 'levels');
        $first = $response->json('levels.0.files.0');
        $this->assertSame('resources/js/levels/Level01.vue', $first['file']);
        $this->assertIsInt($first['line']);
        $this->assertStringContainsString('const name', $first['code']);
        $this->assertStringStartsWith('vscode://file/', $first['url']);
    }

    // The VS Code links must work on Windows (D:\...) and Linux (/home/...), even with spaces in a folder name.
    public function test_editor_links_work_for_windows_and_linux_paths(): void
    {
        $this->assertSame(
            'vscode://file/D:/SAMRAT/PROJECTS/laravel-vue-lab/routes/api.php:12',
            Levels::editorUrl('D:\\SAMRAT\\PROJECTS\\laravel-vue-lab\\routes\\api.php', 12),
        );
        $this->assertSame(
            'vscode://file/home/samrat/www/laravel-vue-lab/routes/api.php:12',
            Levels::editorUrl('/home/samrat/www/laravel-vue-lab/routes/api.php', 12),
        );
        $this->assertSame(
            'vscode://file/D:/My%20Projects/lab/app.js',
            Levels::editorUrl('D:\\My Projects\\lab\\app.js'),
        );
    }
}
