<?php

namespace App\Modules\Orders\Livewire;

use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Orders\Http\Requests\PlaceOrderRequest;
use App\Modules\Orders\Services\OrderPlacement;
use App\Modules\Pricing\Services\QuoteService;
use App\Modules\Website\Enums\Vehicle;
use App\Shared\Maps\AddressSearch;
use App\Shared\Maps\Place;
use App\Shared\Maps\PlaceToken;
use App\Shared\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Yeni sifariş (phone order): an operator enters a website order for a client who called. The client account is
 * found by phone or created; addresses come from the same suggestions as the website, or a pin on the map when the
 * house number is not on it. Priced and placed by the same services as the website (QuoteService, OrderPlacement),
 * with the same validation (PlaceOrderRequest); the first event names the operator.
 */
#[Title('Yeni sifariş')]
class OrderCreate extends Component
{
    public string $clientPhone = '';

    public string $clientName = '';

    public string $vehicle = 'car';

    public string $mode = 'fast';

    public string $weight = '1';

    public string $contents = '';

    public string $declaredValue = '';

    public bool $fragile = false;

    public bool $oversize = false;

    public bool $doorToDoor = false;

    public int $loaders = 0;

    public bool $thermalBag = false;

    public bool $sms = true;

    public string $paymentMethod = 'cash';

    /** @var list<array<string, mixed>> */
    public array $stops = [];

    /** Suggestions per stop index. @var array<int, list<array<string, mixed>>> */
    public array $suggestions = [];

    /** One key per filled-in form: a double click does not create a second order. */
    #[Locked]
    public string $idempotencyKey = '';

    public function mount(): void
    {
        $this->stops = [$this->emptyStop(), $this->emptyStop()];
        $this->idempotencyKey = (string) Str::uuid();
    }

    private function emptyStop(): array
    {
        return [
            'address' => '', 'place_id' => null, 'lat' => null, 'lng' => null, 'approximate' => false,
            'time_window' => '', 'contact_name' => '', 'contact_phone' => '', 'entrance' => '', 'note' => '', 'cash_amount' => '',
        ];
    }

    public function addStop(): void
    {
        if (count($this->stops) < 10) {
            $this->stops[] = $this->emptyStop();
        }
    }

    public function removeStop(int $i): void
    {
        if ($i > 0 && count($this->stops) > 2) {
            unset($this->stops[$i], $this->suggestions[$i]);
            $this->stops = array_values($this->stops);
            $this->suggestions = [];
        }
    }

    /** Typing an address forgets the chosen point and looks for suggestions. */
    public function updated(string $property): void
    {
        if (preg_match('/^stops\.(\d+)\.address$/', $property, $m)) {
            $i = (int) $m[1];
            $this->stops[$i] = [...$this->stops[$i], 'place_id' => null, 'lat' => null, 'lng' => null, 'approximate' => false];
            $query = trim((string) $this->stops[$i]['address']);
            $this->suggestions[$i] = mb_strlen($query) < 3 ? [] : array_map(fn (Place $p) => [
                'label' => $p->label(), 'title' => $p->title, 'subtitle' => $p->subtitle, 'lat' => $p->lat, 'lng' => $p->lng, 'approximate' => $p->approximate,
            ], app(AddressSearch::class)->suggest($query));
        }

        if ($property === 'vehicle' && ! in_array($this->vehicle, ['car', 'truck'], true)) {
            $this->loaders = 0;
        }
    }

    public function choose(int $i, int $k): void
    {
        $s = $this->suggestions[$i][$k] ?? null;
        if ($s === null) {
            return;
        }
        $place = new Place($s['title'], $s['subtitle'], (float) $s['lat'], (float) $s['lng'], (bool) $s['approximate']);
        $this->stops[$i] = [...$this->stops[$i], 'address' => $place->label(), 'place_id' => PlaceToken::issue($place),
            'lat' => $place->lat, 'lng' => $place->lng, 'approximate' => $place->approximate];
        $this->suggestions[$i] = [];
    }

    /** The operator put the pin on the building: the typed text stays, the price follows the pin. */
    public function setPin(int $i, float $lat, float $lng): void
    {
        if (! isset($this->stops[$i]) || $lat < 38.39 || $lat > 41.91 || $lng < 44.76 || $lng > 50.63) {
            return;
        }
        $lat = round($lat, 6);
        $lng = round($lng, 6);
        $address = trim((string) $this->stops[$i]['address']);

        if ($address === '') {
            $found = app(AddressSearch::class)->reverse($lat, $lng);
            $address = $found?->label() ?? sprintf('Xəritədə seçilmiş nöqtə (%.5f, %.5f)', $lat, $lng);
        }

        $place = new Place($address, null, $lat, $lng);
        $this->stops[$i] = [...$this->stops[$i], 'address' => $address, 'place_id' => PlaceToken::issue($place), 'lat' => $lat, 'lng' => $lng, 'approximate' => false];
        $this->suggestions[$i] = [];
    }

    /** The order as the website sends it to POST /api/v1/orders. */
    private function input(): array
    {
        $decimal = fn ($v) => ($v = str_replace(',', '.', trim((string) $v))) === '' ? null : $v;

        return [
            'vehicle' => $this->vehicle,
            'mode' => $this->mode,
            'weight' => $decimal($this->weight) ?? 0,
            'contents' => trim($this->contents) ?: null,
            'fragile' => $this->fragile,
            'oversize' => $this->oversize,
            'declared_value' => $decimal($this->declaredValue) ?? 0,
            'payment_method' => $this->paymentMethod,
            'extras' => ['door_to_door' => $this->doorToDoor, 'loaders' => $this->loaders, 'thermal_bag' => $this->thermalBag, 'sms' => $this->sms],
            'stops' => array_map(fn (array $s) => [
                'address' => trim((string) $s['address']),
                'place_id' => $s['place_id'],
                'time_window' => trim((string) $s['time_window']) ?: null,
                'contact_name' => trim((string) $s['contact_name']) ?: null,
                'contact_phone' => filled($s['contact_phone']) ? Phone::normalize($s['contact_phone']) : null,
                'entrance' => trim((string) $s['entrance']) ?: null,
                'note' => trim((string) $s['note']) ?: null,
                'cash_amount' => $decimal($s['cash_amount']) ?? 0,
                'contactless' => false,
            ], $this->stops),
        ];
    }

    public function save(OrderPlacement $placement)
    {
        Gate::authorize('website_order_create');
        $this->clientPhone = Phone::normalize($this->clientPhone);
        $this->resetErrorBag();

        $this->validate(['clientPhone' => ['required', 'regex:'.Phone::PATTERN], 'clientName' => ['nullable', 'string', 'max:100']], [
            'clientPhone.regex' => __('Telefon +994XXXXXXXXX formatında olmalıdır.'),
        ], ['clientPhone' => 'Müştərinin telefonu', 'clientName' => 'Müştərinin adı']);

        $input = $this->input();
        // The website's own rules (PlaceOrderRequest), so a phone order cannot skip any of them.
        $request = PlaceOrderRequest::createFrom(Request::create('/', 'POST', $input));
        $validator = Validator::make($input, $request->rules(), $request->messages(), $request->attributes());
        $request->withValidator($validator);
        if ($validator->fails()) {
            throw ValidationException::withMessages($this->prefixed($validator->errors()->toArray()));
        }

        $client = ClientAccount::query()->where('phone', $this->clientPhone)->first();
        if ($client !== null && ! $client->status) {
            throw ValidationException::withMessages(['clientPhone' => __('Bu müştərinin hesabı deaktivdir.')]);
        }
        if ($client === null) {
            if ($this->paymentMethod === 'balance') {
                throw ValidationException::withMessages(['paymentMethod' => __('Yeni müştərinin balansı yoxdur.')]);
            }
            $client = ClientAccount::create(['phone' => $this->clientPhone, 'name' => trim($this->clientName) ?: null, 'type' => 'individual']);
        }

        try {
            [$order] = $placement->place($client, $validator->validated(), $this->idempotencyKey, auth()->user());
        } catch (ValidationException $e) {
            throw ValidationException::withMessages($this->prefixed($e->errors()));
        }

        session()->flash('toast', "Sifariş yaradıldı: #{$order->tracking_id}.");

        return $this->redirectRoute('admin.website-orders.show', $order, navigate: true);
    }

    /** API field names → this form's properties, so each error shows under its field. */
    private function prefixed(array $errors): array
    {
        $map = ['payment_method' => 'paymentMethod', 'declared_value' => 'declaredValue', 'extras.loaders' => 'loaders'];
        $out = [];
        foreach ($errors as $key => $messages) {
            $out[$map[$key] ?? (str_starts_with($key, 'stops') || in_array($key, ['vehicle', 'mode', 'weight', 'contents'], true) ? $key : 'form')] = $messages;
        }

        return $out;
    }

    public function render(QuoteService $quotes)
    {
        $quote = null;
        $quoteError = null;
        $input = $this->input();

        if (collect($input['stops'])->every(fn ($s) => $s['address'] !== '')) {
            try {
                $quote = $quotes->quote($input);
            } catch (ValidationException $e) {
                $quoteError = collect($e->errors())->flatten()->first();
            }
        }

        $existing = Phone::normalize($this->clientPhone);
        $client = preg_match(Phone::PATTERN, $existing) ? ClientAccount::query()->where('phone', $existing)->first(['id', 'name', 'phone', 'status', 'balance']) : null;

        return view('orders::order-create', [
            'vehicles' => Vehicle::cases(),
            'quote' => $quote,
            'quoteError' => $quoteError,
            'client' => $client,
            'phoneComplete' => (bool) preg_match(Phone::PATTERN, $existing),
        ]);
    }
}
