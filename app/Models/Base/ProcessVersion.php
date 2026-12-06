<?php

declare(strict_types=1);

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class ProcessVersion
 *
 * @property int $id
 * @property int $process_definition_id
 * @property int $version
 * @property array $definition
 * @property array|null $validation
 * @property array|null $effect
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property User|null $user
 * @property ProcessDefinition $process_definition
 * @property Collection|ProcessInstance[] $process_instances
 */
class ProcessVersion extends Model
{
    protected $table = 'process_versions';

    protected $casts = [
        'process_definition_id' => 'int',
        'version' => 'int',
        'definition' => 'json',
        'validation' => 'json',
        'effect' => 'json',
        'approved_by' => 'int',
        'approved_at' => 'datetime',
        'created_by' => 'int',
    ];

    protected $fillable = [
        'process_definition_id',
        'version',
        'definition',
        'validation',
        'effect',
        'approved_by',
        'approved_at',
        'created_by',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function process_definition(): BelongsTo
    {
        return $this->belongsTo(ProcessDefinition::class);
    }

    public function process_instances(): HasMany
    {
        return $this->hasMany(ProcessInstance::class);
    }
}
