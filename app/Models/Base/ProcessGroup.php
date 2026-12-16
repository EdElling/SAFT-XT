<?php

declare(strict_types=1);

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\App;
use App\Models\ProcessDefinition;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class ProcessGroup
 *
 * @property int $id
 * @property string $uuid
 * @property int $app_id
 * @property array $name
 * @property array|null $description
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property App $app
 * @property Collection|ProcessDefinition[] $process_definitions
 */
class ProcessGroup extends Model
{
    protected $table = 'process_groups';

    protected $casts = [
        'app_id' => 'int',
        'name' => 'json',
        'description' => 'json',
        'sort_order' => 'int',
    ];

    protected $fillable = [
        'uuid',
        'app_id',
        'name',
        'description',
        'sort_order',
    ];

    public function app(): BelongsTo
    {
        return $this->belongsTo(App::class);
    }

    public function process_definitions(): HasMany
    {
        return $this->hasMany(ProcessDefinition::class);
    }
}
