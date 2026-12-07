<?php

declare(strict_types=1);

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\App;
use App\Models\ProcessDefinition;
use App\Models\ProcessStep;
use App\Models\ProcessVersion;
use App\Models\User;
use App\Models\WorkItem;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class ProcessInstance
 *
 * @property int $id
 * @property string $uuid
 * @property int|null $process_definition_id
 * @property int|null $process_version_id
 * @property int|null $app_id
 * @property int|null $user_id
 * @property string $origin
 * @property string $status
 * @property array|null $position
 * @property array|null $params
 * @property array|null $variables
 * @property array|null $limits
 * @property array|null $counters
 * @property array|null $hits
 * @property array|null $deselected
 * @property int $hidden_hits
 * @property int|null $work_item_id
 * @property string|null $message
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $undone_at
 * @property int|null $undone_by
 * @property array|null $undo_result
 * @property array|null $files
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property App|null $app
 * @property ProcessDefinition|null $process_definition
 * @property ProcessVersion|null $process_version
 * @property User|null $user
 * @property WorkItem|null $work_item
 * @property Collection|ProcessStep[] $process_steps
 */
class ProcessInstance extends Model
{
    protected $table = 'process_instances';

    protected $casts = [
        'process_definition_id' => 'int',
        'process_version_id' => 'int',
        'app_id' => 'int',
        'user_id' => 'int',
        'position' => 'json',
        'params' => 'json',
        'variables' => 'json',
        'limits' => 'json',
        'counters' => 'json',
        'hits' => 'json',
        'deselected' => 'json',
        'hidden_hits' => 'int',
        'work_item_id' => 'int',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'expires_at' => 'datetime',
        'undone_at' => 'datetime',
        'undone_by' => 'int',
        'undo_result' => 'json',
        'files' => 'json',
    ];

    protected $fillable = [
        'uuid',
        'process_definition_id',
        'process_version_id',
        'app_id',
        'user_id',
        'origin',
        'status',
        'position',
        'params',
        'variables',
        'limits',
        'counters',
        'hits',
        'deselected',
        'hidden_hits',
        'work_item_id',
        'message',
        'started_at',
        'finished_at',
        'expires_at',
        'undone_at',
        'undone_by',
        'undo_result',
        'files',
    ];

    public function app(): BelongsTo
    {
        return $this->belongsTo(App::class);
    }

    public function process_definition(): BelongsTo
    {
        return $this->belongsTo(ProcessDefinition::class);
    }

    public function process_version(): BelongsTo
    {
        return $this->belongsTo(ProcessVersion::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function work_item(): BelongsTo
    {
        return $this->belongsTo(WorkItem::class);
    }

    public function process_steps(): HasMany
    {
        return $this->hasMany(ProcessStep::class);
    }
}
