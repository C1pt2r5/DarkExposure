<?php

declare(strict_types=1);

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Trait for auto-generating UUID v4 on model creation.
 *
 * This trait automatically generates a UUID v4 for the primary key
 * when a new model is created. It also configures Eloquent to use
 * string-based keys instead of auto-incrementing integers.
 */
trait HasUuid
{
    /**
     * Boot the trait.
     */
    public static function bootHasUuid(): void
    {
        static::creating(function (Model $model): void {
            // Generate UUID if the key is empty
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    /**
     * Determine if the IDs are incrementing.
     */
    public function getIncrementing(): bool
    {
        return false;
    }

    /**
     * Get the type of the key for the model.
     */
    public function getKeyType(): string
    {
        return 'string';
    }
}
