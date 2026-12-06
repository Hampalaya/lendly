<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingConversation;
use App\Models\ListingImage;
use App\Models\RentalRequest;
use App\Models\User;
use App\Support\ConversationNames;
use Database\Seeders\HostedMarketplaceSeeder;
use Database\Seeders\MarketplaceWorkflowSeeder;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HostedMarketplaceCleanup
{
    public function __construct(private HostedProductCatalog $catalog) {}

    public function run(): void
    {
        DB::transaction(function () {
            $this->replaceLegacyProducts();
            $this->archiveQaListings();
            $this->nameWorkflowThreads();
            $this->renameHostedAccounts(true);
        });
    }

    public function renameHostedAccounts(bool $apply): int
    {
        return DB::transaction(function () use ($apply) {
            $count = 0;
            $members = User::where('email', 'like', 'hosted.demo%@tala.test')->lockForUpdate()->get();
            foreach ($members as $member) {
                if (! preg_match('/^hosted\.demo([1-9][0-9]?|100)@tala\.test$/iD', $member->email, $match)) {
                    continue;
                }

                $number = (int) $match[1];
                $knownNames = ["Hosted Demo Member {$number}", "Demo Member {$number}", $member->email, Str::before($member->email, '@')];
                if (! in_array($member->name, $knownNames, true)) {
                    continue;
                }
                try {
                    if ($member->identity_reference !== HostedMarketplaceSeeder::REFERENCE) {
                        continue;
                    }
                } catch (DecryptException) {
                    continue;
                }

                $count++;
                if ($apply) {
                    // Ordinary profile name edits reset identity. This only repairs synthetic names.
                    DB::table('users')->where('id', $member->id)->where('name', $member->name)->update([
                        'name' => HostedMarketplaceSeeder::memberName($number),
                        'updated_at' => now(),
                    ]);
                }
            }

            return $count;
        });
    }

    private function replaceLegacyProducts(): void
    {
        Listing::withTrashed()->whereNull('hosted_sample_number')->where('name', 'like', 'Demo Item %')
            ->with(['owner', 'subcategory', 'images'])->chunkById(100, function ($listings) {
                foreach ($listings as $listing) {
                    $this->replaceLegacyProduct($listing);
                }
            });
    }

    private function replaceLegacyProduct(Listing $listing): void
    {
        if (! preg_match('/^Demo Item ([1-9]\d{0,2}) - (.+)$/D', $listing->name, $match)) {
            return;
        }
        $number = (int) $match[1];
        $memberNumber = ($number - 1) % 100 + 1;
        if ($number > 250 || strcasecmp($listing->owner?->email ?? '', "hosted.demo{$memberNumber}@tala.test") !== 0
            || $listing->description !== "Demo listing {$number} for testing search, browsing, listing details, and rental workflows.") {
            return;
        }

        if (Listing::withTrashed()->where('hosted_sample_number', $number)->exists()) {
            $listing->update(['status' => ListingStatus::Inactive, 'is_available' => false]);

            return;
        }

        $category = $listing->subcategory?->slug ?? Str::slug($match[2]);
        $product = $this->catalog->product($category, $number);
        if (! $product) {
            $listing->update(['status' => ListingStatus::Inactive, 'is_available' => false, 'hosted_sample_number' => $number]);

            return;
        }

        // Keep IDs, existing bookings, saved terms, prices, and owner uploads.
        $listing->update($this->catalog->listingDetails($product) + ['hosted_sample_number' => $number]);
        $photo = $this->catalog->photo($product);
        if ($listing->images->isEmpty()) {
            $listing->images()->create(['path' => $photo, 'sort_order' => 0]);
        } else {
            $listing->images()->where('path', HostedMarketplaceSeeder::IMAGE)->update(['path' => $photo]);
        }
    }

    private function archiveQaListings(): void
    {
        Listing::withTrashed()->where('name', 'like', 'QA%')->with(['owner', 'category'])
            ->chunkById(100, function ($listings) {
                foreach ($listings as $listing) {
                    if (! $this->isQaListing($listing)) {
                        continue;
                    }
                    if ($listing->status !== ListingStatus::Inactive || $listing->is_available) {
                        $listing->update(['status' => ListingStatus::Inactive, 'is_available' => false]);
                    }
                    $this->nameThreads($listing);
                }
            });
    }

    private function isQaListing(Listing $listing): bool
    {
        if (preg_match('/^QA[A-Z0-9]{4,10} \S.+$/D', $listing->name)
            && $listing->description === "QA item {$listing->name}.") {
            return true;
        }

        if (preg_match('/^QA Camera ([a-z0-9]{8})$/D', $listing->name, $match)
            && $listing->description === 'Mirrorless camera with 15-45mm kit lens, 2 batteries, charger and bag. QA run item.'
            && strcasecmp($listing->owner?->email ?? '', "qa.owner.{$match[1]}@gmail.com") === 0) {
            return true;
        }

        return in_array($listing->name, ['QA Hedge Trimmer A', 'QA Hedge Trimmer B'], true)
            && $listing->description === 'Fixture for the Other category test.'
            && $listing->category?->slug === Category::QA_GARDEN_SLUG;
    }

    private function nameWorkflowThreads(): void
    {
        $products = require database_path('seeders/data/marketplace.php');
        foreach ($products as $key => $product) {
            if (! isset($product['messages'])) {
                continue;
            }
            $path = ListingImage::MARKETPLACE_SAMPLE_DIRECTORY.'/'.$key.'.webp';
            $bookings = MarketplaceWorkflowSeeder::bookingConversation($product['scenario']);
            Listing::withTrashed()->where('name', $product['name'])->where('model', $product['model'])
                ->whereNull('hosted_sample_number')->whereHas('images', fn ($images) => $images->where('path', $path))
                ->each(fn (Listing $listing) => $this->nameThreads($listing, $product['messages'], $bookings));
        }
    }

    private function nameThreads(Listing $listing, ?array $inquiries = null, ?array $bookings = null): void
    {
        $threads = [
            [ListingConversation::where('listing_id', $listing->id), $inquiries],
            [$listing->rentalRequests(), $bookings],
        ];
        foreach ($threads as [$query, $expectedMessages]) {
            if ($expectedMessages === []) {
                continue;
            }
            $query->whereNull('conversation_names')->whereHas('messages')->each(
                function (ListingConversation|RentalRequest $thread) use ($listing, $expectedMessages) {
                    if ($expectedMessages !== null && $thread->messages()->limit(2)->pluck('body')->all() !== $expectedMessages) {
                        return;
                    }
                    $thread->update(['conversation_names' => ConversationNames::sample($listing->owner_id, $thread->renter_id)]);
                }
            );
        }
    }
}
