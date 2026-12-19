<?php

namespace App\Modules\Settings\Livewire;

use App\Modules\Settings\Services\LogReader;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Sistem jurnalı: the newest entries of storage/logs, read-only. Until a real SMS provider is connected,
 * LogSmsGateway writes every SMS (login codes included) here, so staff can find a code with "Yalnız SMS".
 */
#[Title('Sistem jurnalı')]
class SystemLogs extends Component
{
    #[Url(except: '')]
    public string $file = '';

    #[Url(except: '')]
    public string $level = '';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: false)]
    public bool $sms = false;

    public function resetFilters(): void
    {
        $this->reset('level', 'search', 'sms');
    }

    public function render(LogReader $reader)
    {
        $files = $reader->files();
        $smsFiles = array_values(array_filter($files, fn (string $f) => str_starts_with($f, 'sms')));
        if ($this->sms && $smsFiles && ! in_array($this->file, $smsFiles, true)) {
            // SMS are written to their own channel (storage/logs/sms-*.log): open its newest file.
            $this->file = $smsFiles[0];
        } elseif (! in_array($this->file, $files, true)) {
            $appFiles = array_values(array_diff($files, $smsFiles));
            $this->file = $appFiles[0] ?? $files[0] ?? '';
        }

        return view('settings::system-logs', [
            'files' => $files,
            'levels' => LogReader::LEVELS,
            'entries' => $this->file === '' ? [] : $reader->entries(
                $this->file,
                in_array($this->level, LogReader::LEVELS, true) ? $this->level : '',
                trim($this->search),
                $this->sms,
            ),
            'limit' => LogReader::LIMIT,
        ]);
    }
}
