<?php

namespace App\Modules\Website\Livewire;

use App\Modules\Website\Models\AboutBlock;
use App\Modules\Website\Services\AboutPage;
use App\Shared\Livewire\Concerns\ConfirmsDeletion;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\Toasts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** "Haqqımızda" page of the website (/about, GET /api/v1/about): heading plus ordered text, image and YouTube blocks. */
#[Title('Haqqımızda')]
class AboutPageEditor extends Component
{
    use ConfirmsDeletion, HasAbilities, Toasts, WithFileUploads;

    public string $pageTitle = '';

    public string $pageLead = '';

    public bool $showForm = false;

    #[Locked]
    public ?int $blockId = null;

    public string $type = 'text';

    public string $title = '';

    public string $body = '';

    public string $youtube = '';

    public string $layout = 'full';

    public bool $status = true;

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $image = null;

    public ?string $currentImage = null;

    public function mount(AboutPage $page): void
    {
        $heading = $page->heading();
        $this->pageTitle = $heading['about_title'];
        $this->pageLead = $heading['about_lead'];
    }

    protected function abilities(): array
    {
        return ['create' => 'website_content_create', 'update' => 'website_content_update', 'delete' => 'website_content_delete'];
    }

    protected function deletableQuery(): Builder
    {
        return AboutBlock::query();
    }

    protected function performDelete(Model $record): void
    {
        if ($record->image_path) {
            Storage::disk(AboutBlock::DISK)->delete($record->image_path);
        }

        $record->delete();
    }

    public function saveHeading(AboutPage $page): void
    {
        $this->authorizeAction('update');
        $data = $this->validate([
            'pageTitle' => ['required', 'string', 'max:120'],
            'pageLead' => ['nullable', 'string', 'max:300'],
        ], attributes: ['pageTitle' => 'Başlıq', 'pageLead' => 'Giriş mətni']);

        $page->saveHeading(trim($data['pageTitle']), trim((string) $data['pageLead']));
        $this->toast('Başlıq yadda saxlanıldı.');
    }

    public function create(string $type = 'text'): void
    {
        $this->authorizeAction('create');
        $this->resetForm();
        $this->type = array_key_exists($type, AboutBlock::TYPES) ? $type : 'text';
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeAction('update');
        $this->resetForm();
        $block = AboutBlock::findOrFail($id);
        $this->blockId = $block->id;
        $this->type = $block->type;
        $this->title = (string) $block->title;
        $this->body = (string) $block->body;
        $this->youtube = $block->youtube_id ? "https://www.youtube.com/watch?v={$block->youtube_id}" : '';
        $this->layout = $block->layout;
        $this->status = $block->status;
        $this->currentImage = $block->imageUrl();
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeAction($this->blockId ? 'update' : 'create');
        $block = $this->blockId ? AboutBlock::findOrFail($this->blockId) : new AboutBlock(['position' => (int) AboutBlock::max('position') + 1]);

        $this->validate([
            'type' => ['required', Rule::in(array_keys(AboutBlock::TYPES))],
            'title' => ['nullable', 'string', 'max:150', Rule::requiredIf($this->type === 'text' && trim($this->body) === '')],
            'body' => ['nullable', 'string', 'max:10000'],
            'image' => [Rule::requiredIf($this->type === 'image' && ! $block->image_path), 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'youtube' => [Rule::requiredIf($this->type === 'video'), 'nullable', 'string', 'max:300'],
            'layout' => ['required', Rule::in(array_keys(AboutBlock::LAYOUTS))],
            'status' => ['boolean'],
        ], [
            'title.required' => 'Mətn blokunda başlıq və ya mətn olmalıdır.',
            'image.required' => 'Şəkil seçin.',
        ], ['title' => 'Başlıq', 'body' => 'Mətn', 'image' => 'Şəkil', 'youtube' => 'YouTube linki', 'layout' => 'Yerləşmə']);

        $youtubeId = null;
        if ($this->type === 'video') {
            $youtubeId = AboutBlock::youtubeId($this->youtube);
            if ($youtubeId === null) {
                $this->addError('youtube', 'Bu YouTube video linki deyil (məs. https://www.youtube.com/watch?v=… və ya https://youtu.be/…).');

                return;
            }
        }

        $oldImage = $block->image_path;
        $newImage = null;
        if ($this->type === 'image' && $this->image) {
            $newImage = $this->image->storeAs('about', Str::uuid().'.'.$this->image->extension(), AboutBlock::DISK);
        }

        $block->fill([
            'type' => $this->type,
            'title' => trim($this->title) ?: null,
            'body' => trim($this->body) ?: null,
            'youtube_id' => $youtubeId,
            'image_path' => $this->type === 'image' ? ($newImage ?? $oldImage) : null,
            // a text block has nothing to put beside it
            'layout' => $this->type === 'text' ? 'full' : $this->layout,
            'status' => $this->status,
        ])->save();

        if ($oldImage && $oldImage !== $block->image_path) {
            Storage::disk(AboutBlock::DISK)->delete($oldImage);
        }

        $this->showForm = false;
        $this->toast($this->blockId ? 'Blok yeniləndi.' : 'Blok əlavə edildi.');
        $this->resetForm();
    }

    /** Swaps the block with its neighbour above (-1) or below (+1); positions are renumbered 1…n. */
    public function move(int $id, int $direction): void
    {
        $this->authorizeAction('update');
        $ids = AboutBlock::query()->ordered()->pluck('id')->all();
        $i = array_search($id, $ids, true);
        $j = $i === false ? false : $i + ($direction < 0 ? -1 : 1);

        if ($i === false || $j < 0 || $j >= count($ids)) {
            return;
        }

        [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];

        DB::transaction(function () use ($ids) {
            foreach ($ids as $position => $blockId) {
                AboutBlock::whereKey($blockId)->update(['position' => $position + 1]);
            }
        });
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->reset('blockId', 'type', 'title', 'body', 'youtube', 'layout', 'status', 'image', 'currentImage');
    }

    public function render()
    {
        return view('website::about-page', [
            'blocks' => AboutBlock::query()->ordered()->get(),
            'types' => AboutBlock::TYPES,
            'layouts' => AboutBlock::LAYOUTS,
        ]);
    }
}
