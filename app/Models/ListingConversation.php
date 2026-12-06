<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ListingConversation extends Model
{
    protected $fillable = ['listing_id', 'owner_id', 'renter_id', 'conversation_names'];

    protected function casts(): array
    {
        return ['conversation_names' => 'array'];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class)->withTrashed();
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id')->withTrashed();
    }

    public function renter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'renter_id')->withTrashed();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('id');
    }

    public function otherPartyFor(User $user): User
    {
        return $user->id === $this->renter_id ? $this->owner : $this->renter;
    }
}
