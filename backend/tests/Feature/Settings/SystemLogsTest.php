<?php

namespace Tests\Feature\Settings;

use App\Modules\Access\Models\User;
use App\Modules\Settings\Livewire\SystemLogs;
use App\Modules\Settings\Services\LogReader;
use App\Shared\Sms\LogSmsGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class SystemLogsTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = storage_path('framework/testing/logs-'.uniqid());
        File::ensureDirectoryExists($this->dir);
        File::put($this->dir.'/laravel.log', implode("\n", [
            '[2026-12-19 16:20:01] local.INFO: SMS {"to":"+99477510****","message":"Kuryer.net təsdiq kodu: 482915. Kodu heç kimə deməyin."} ',
            '[2026-12-19 16:21:00] local.ERROR: Something broke {"exception":"[object] (RuntimeException(code: 0): Something broke at /var/www/html/app/X.php:10)"}',
            '[stacktrace]',
            '#0 {main}',
            '[2026-12-19 16:22:00] local.WARNING: Slow quote request  ',
            '',
        ]));
        File::put($this->dir.'/.env.log.bak', 'APP_KEY=secret');
        $this->app->instance(LogReader::class, new LogReader($this->dir));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_reader_parses_entries_newest_first(): void
    {
        $entries = (new LogReader($this->dir))->entries('laravel.log');

        $this->assertCount(3, $entries);
        $this->assertSame(['warning', 'error', 'info'], array_column($entries, 'level'));
        $this->assertSame('Something broke', $entries[1]['message']);
        $this->assertStringContainsString('#0 {main}', $entries[1]['context']);
        $this->assertSame(['to' => '+99477510****', 'text' => 'Kuryer.net təsdiq kodu: 482915. Kodu heç kimə deməyin.'], $entries[2]['sms']);
    }

    public function test_reader_filters_and_refuses_unknown_files(): void
    {
        $reader = new LogReader($this->dir);

        $this->assertCount(1, $reader->entries('laravel.log', smsOnly: true));
        $this->assertCount(1, $reader->entries('laravel.log', level: 'error'));
        $this->assertCount(1, $reader->entries('laravel.log', search: 'slow QUOTE'));
        $this->assertSame([], $reader->entries('../../.env'));
        $this->assertSame([], $reader->entries('.env.log.bak'.'/../laravel.log'));
    }

    public function test_page_shows_sms_codes_to_permitted_staff(): void
    {
        $this->actingAs(User::factory()->withPermissions(['system_log_read'])->create());

        $this->get('/admin/settings/logs')->assertOk()->assertSee('482915');

        Livewire::test(SystemLogs::class)
            ->set('sms', true)
            ->assertSee('482915')
            ->assertDontSee('Something broke');
    }

    public function test_page_needs_the_permission(): void
    {
        $this->get('/admin/settings/logs')->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->withPermissions(['general_settings_read'])->create());
        $this->get('/admin/settings/logs')->assertForbidden();
    }

    public function test_log_sms_gateway_entries_are_recognised(): void
    {
        // The sms channel logs at debug level whatever LOG_LEVEL says (production uses warning).
        config(['logging.channels.sms' => ['driver' => 'single', 'path' => $this->dir.'/sms.log', 'level' => 'debug']]);
        config(['logging.channels.stack.level' => 'warning', 'logging.default' => 'stack']);

        (new LogSmsGateway)->send('+994775107789', 'Kuryer.net təsdiq kodu: 123456. Kodu heç kimə deməyin.');

        $this->assertStringNotContainsString('123456', File::get($this->dir.'/laravel.log'));
        $sms = (new LogReader($this->dir))->entries('sms.log', smsOnly: true);
        $this->assertCount(1, $sms);
        $this->assertSame('+99477510****', $sms[0]['sms']['to']);
        $this->assertStringContainsString('123456', $sms[0]['sms']['text']);
    }

    public function test_sms_switch_opens_the_sms_log(): void
    {
        File::put($this->dir.'/sms.log', '[2026-12-19 16:40:00] production.INFO: SMS {"to":"+99477510****","message":"Kuryer.net təsdiq kodu: 777111. Kodu heç kimə deməyin."} ');
        touch($this->dir.'/laravel.log', time() + 10);
        $this->actingAs(User::factory()->withPermissions(['system_log_read'])->create());

        Livewire::test(SystemLogs::class)
            ->assertSet('file', 'laravel.log')
            ->set('sms', true)
            ->assertSet('file', 'sms.log')
            ->assertSee('777111');
    }
}
