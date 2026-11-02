<?php

namespace App\Models;

use App\Enums\FormFieldType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $key
 * @property string $label
 * @property FormFieldType $type
 * @property array<int, string>|null $options
 * @property bool $is_required
 */
class ServiceFormField extends Model
{
    protected $fillable = [
        'service_id', 'key', 'label', 'type', 'options', 'is_required', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'type' => FormFieldType::class,
            'options' => 'array',
            'is_required' => 'boolean',
        ];
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
