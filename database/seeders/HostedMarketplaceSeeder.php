<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use App\Services\HostedProductCatalog;
use App\Support\ConversationNames;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use RuntimeException;

/** Explicit opt-in fixture for the user's public demonstration deployment. */
class HostedMarketplaceSeeder extends BulkDemoSeeder
{
    public const REFERENCE = 'hosted-marketplace-demo-v1';

    public const IMAGE = 'hosted-demo-placeholder';

    public static function memberName(int $number): string
    {
        return ConversationNames::filipinoName($number);
    }

    private bool $confirmed = false;

    private int $credentialLimit = 0;

    private array $newCredentials = [];

    private ?HostedProductCatalog $catalog = null;

    public function seedConfirmed(int $credentialLimit = 0): array
    {
        $this->credentialLimit = max(0, min(10, $credentialLimit));
        $this->newCredentials = [];
        $this->confirmed = true;
        try {
            $this->run();

            return $this->newCredentials;
        } finally {
            $this->confirmed = false;
            $this->newCredentials = [];
        }
    }

    protected function ensureDemoEnvironment(): void
    {
        if (! app()->runningInConsole() || ! $this->confirmed) {
            throw new RuntimeException('Use demo:seed-hosted --apply --confirm-production to create the hosted demo dataset.');
        }
    }

    protected function demoUser(array $attributes, bool $identityVerified = false): User
    {
        $this->ensureDemoEnvironment();
        $attributes['email'] = 'hosted.'.$attributes['email'];
        $existing = User::withTrashed()->where('email', $attributes['email'])->first();
        if ($existing && $existing->identity_reference !== self::REFERENCE) {
            throw new RuntimeException('A target demo email already exists outside this fixture. Existing accounts were not changed.');
        }

        // Do not expose the local seeders' well-known password on a public app.
        $attributes['password'] = Str::random(24);
        preg_match('/demo(\d+)@/', $attributes['email'], $match);
        $attributes['name'] = self::memberName((int) $match[1]);
        $attributes['role'] = UserRole::Member;
        $attributes['identity_reference'] = self::REFERENCE;

        $user = User::unguarded(fn () => parent::demoUser($attributes, $identityVerified));
        if ($user->wasRecentlyCreated && count($this->newCredentials) < $this->credentialLimit) {
            $this->newCredentials[] = [$user->email, $attributes['password']];
        }

        return $user;
    }

    protected function attachDemoImage(Listing $listing): void
    {
        $catalog = $this->catalog();
        $product = $catalog->product($listing->subcategory->slug, $listing->hosted_sample_number);
        $listing->images()->create(['path' => $catalog->photo($product), 'sort_order' => 0]);
    }

    protected function listingCategories(): Collection
    {
        return Category::whereNotNull('parent_id')->whereIn('slug', $this->catalog()->categorySlugs())
            ->orderBy('id')->get();
    }

    protected function hasListing(User $owner, int $number): bool
    {
        return Listing::withTrashed()->where('hosted_sample_number', $number)->exists()
            || parent::hasListing($owner, $number);
    }

    protected function productDetails(Category $category, int $number): array
    {
        $catalog = $this->catalog();
        $product = $catalog->product($category->slug, $number);

        return $catalog->listingDetails($product) + [
            'hosted_sample_number' => $number,
            'price_per_day' => $product['daily'],
            'price_per_week' => $product['daily'] * 6,
            'security_deposit' => $product['deposit'],
        ];
    }

    private function catalog(): HostedProductCatalog
    {
        return $this->catalog ??= app(HostedProductCatalog::class);
    }
}
