<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingImage extends Model
{
    public const MARKETPLACE_SAMPLE_DIRECTORY = 'marketplace-samples';

    protected $fillable = [
        'listing_id',
        'path',
        'sort_order',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function url(): string
    {
        if ($this->path === 'hosted-demo-placeholder') {
            return asset('images/hosted-demo-placeholder.svg');
        }

        if ($this->isMarketplaceSample()) {
            return asset('images/'.$this->path);
        }

        return asset('storage/'.$this->path);
    }

    public function isMarketplaceSample(): bool
    {
        return str_starts_with($this->path, self::MARKETPLACE_SAMPLE_DIRECTORY.'/');
    }
}
