<?php

namespace App\Services;

use App\Models\ListingImage;
use Illuminate\Support\Collection;
use RuntimeException;

class HostedProductCatalog
{
    private Collection $products;

    public function __construct()
    {
        $this->products = collect(
            (require database_path('seeders/data/marketplace.php'))
            + (require database_path('seeders/data/hosted-products.php'))
        )->map(fn (array $product, string $key) => $product + [
            'image' => ListingImage::MARKETPLACE_SAMPLE_DIRECTORY.'/'.$key.'.webp',
        ])->groupBy('category');
    }

    public function categorySlugs(): array
    {
        return $this->products->keys()->all();
    }

    public function product(string $category, int $number): ?array
    {
        $products = $this->products->get($category);
        if (! $products) {
            return null;
        }

        // Move to the next product when the same category comes around again.
        $round = intdiv($number - 1, $this->products->count());

        return $products[$round % $products->count()];
    }

    public function listingDetails(array $product): array
    {
        return [
            'name' => $product['name'],
            'brand' => $product['brand'],
            'model' => $product['model'],
            'description' => $product['description'],
            'rental_rules' => $product['rules'],
            'estimated_original_price' => $product['value'],
        ];
    }

    public function photo(array $product): string
    {
        if (! is_file(public_path('images/'.$product['image']))) {
            throw new RuntimeException('Missing bundled marketplace photo '.$product['image']);
        }

        return $product['image'];
    }
}
