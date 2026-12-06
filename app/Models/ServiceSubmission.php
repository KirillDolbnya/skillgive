<?php

namespace App\Models;

use App\Enums\ServiceSubmissionStatus;
use App\Enums\ServiceSubmissionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class ServiceSubmission extends Model
{
    protected $fillable = [
        'submission_title',
        'service_title',
        'description',
        'price',
        'status',
        'type',
        'category_id',
        'user_id',
        'service_id',
        'rejection_reason',
        'version',
    ];

    protected $casts = [
        'status' => ServiceSubmissionStatus::class,
        'type' => ServiceSubmissionType::class,
    ];

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return MorphMany<Media, $this>
     */
    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }
}
