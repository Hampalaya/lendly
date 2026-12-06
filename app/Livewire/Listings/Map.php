<?php

namespace App\Livewire\Listings;

use App\Models\Category;
use App\Models\Listing;
use App\Support\Geo;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.marketplace')]
class Map extends Component
{
    public string $keyword = '';

    public string $category = '';

    public ?float $centerLat = null;

    public ?float $centerLng = null;

    public ?int $radiusKm = null;

    /**
     * Map pin data, kept as a public property (not a computed value) so the
     * Alpine map component can reactively watch it via the Livewire wire object.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $markers = [];

    public function hasLocation(): bool
    {
        return $this->centerLat !== null && $this->centerLng !== null;
    }

    public function clearLocation(): void
    {
        $this->reset('centerLat', 'centerLng', 'radiusKm');
    }

    protected function computeMarkers(): array
    {
        $listings = Listing::query()
            ->published()
            ->acceptingRequests()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->with('images')
            ->when($this->keyword, fn ($query) => $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$this->keyword}%")
                ->orWhere('description', 'like', "%{$this->keyword}%")
                ->orWhere('brand', 'like', "%{$this->keyword}%")
            ))
            ->when($this->category, fn ($query) => $query->where(fn ($q) => $q
                ->where('category_id', $this->category)
                ->orWhere('subcategory_id', $this->category)
            ))
            ->latest()
            ->orderByDesc('id')
            ->get();

        $markers = $listings->map(function (Listing $listing) {
            $distanceKm = $this->hasLocation()
                ? Geo::distanceKm($this->centerLat, $this->centerLng, (float) $listing->latitude, (float) $listing->longitude)
                : null;

            return [
                'id' => $listing->id,
                'name' => $listing->name,
                'price' => number_format($listing->allows_daily_rentals ? $listing->price_per_day : $listing->price_per_hour, 2),
                'priceUnit' => $listing->allows_daily_rentals ? 'day' : 'hour',
                'image' => $listing->images->first()?->url(),
                'lat' => (float) $listing->latitude,
                'lng' => (float) $listing->longitude,
                'url' => route('listings.show', $listing),
                'distanceKm' => $distanceKm,
                'distance' => $distanceKm !== null ? number_format($distanceKm, 1).' km away' : null,
            ];
        });

        if ($this->radiusKm !== null && $this->hasLocation()) {
            $markers = $markers->filter(fn (array $marker) => $marker['distanceKm'] <= $this->radiusKm);
        }

        if ($this->hasLocation()) {
            $markers = $markers->sortBy([
                ['distanceKm', 'asc'],
                ['id', 'asc'],
            ]);
        }

        return $markers->values()->all();
    }

    public function render(): View
    {
        $this->markers = $this->computeMarkers();

        return view('livewire.listings.map', [
            'categories' => Category::marketplaceRoots()->orderBy('name')->get(),
        ]);
    }
}
