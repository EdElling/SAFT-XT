<?php

declare(strict_types=1);

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\App;
use App\Models\AssistantSession;
use App\Models\CustomTable;
use App\Models\HumanTask;
use App\Models\ProcessDefinition;
use App\Models\ProcessStep;
use App\Models\ProcessVersion;
use App\Models\ProcessWait;
use App\Models\User;
use App\Models\WorkItem;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Class ProcessInstance
 *
 * @property int $id
 * @property string $uuid
 * @property int|null $process_definition_id
 * @property int|null $process_version_id
 * @property array|null $definition
 * @property int|null $assistant_session_id
 * @property int|null $parent_id
 * @property int|null $caller_id
 * @property array|null $proposal
 * @property int|null $app_id
 * @property int|null $record_table_id
 * @property string|null $record_key
 * @property int $depth
 * @property int|null $user_id
 * @property string $origin
 * @property string $status
 * @property string|null $approval_hold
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
 * @property Carbon|null $approved_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $wake_at
 * @property Carbon|null $run_until
 * @property Carbon|null $undone_at
 * @property int|null $undone_by
 * @property array|null $undo_result
 * @property array|null $files
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property App|null $app
 * @property AssistantSession|null $assistant_session
 * @property \App\Models\ProcessInstance|null $process_instance
 * @property ProcessDefinition|null $process_definition
 * @property ProcessVersion|null $process_version
 * @property CustomTable|null $custom_table
 * @property User|null $user
 * @property WorkItem|null $work_item
 * @property Collection|HumanTask[] $human_tasks
 * @property Collection|ProcessDefinition[] $process_definitions
 * @property Collection|\App\Models\ProcessInstance[] $process_instances
 * @property Collection|ProcessStep[] $process_steps
 * @property ProcessWait|null $process_wait
 */
class ProcessInstance extends Model
{
    protected $table = 'process_instances';

    protected $casts = [
        'process_definition_id' => 'int',
        'process_version_id' => 'int',
        'definition' => 'json',
        'assistant_session_id' => 'int',
        'parent_id' => 'int',
        'caller_id' => 'int',
        'proposal' => 'json',
        'app_id' => 'int',
        'record_table_id' => 'int',
        'depth' => 'int',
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
        'approved_at' => 'datetime',
        'finished_at' => 'datetime',
        'expires_at' => 'datetime',
        'wake_at' => 'datetime',
        'run_until' => 'datetime',
        'undone_at' => 'datetime',
        'undone_by' => 'int',
        'undo_result' => 'json',
        'files' => 'json',
    ];

    protected $fillable = [
        'uuid',
        'process_definition_id',
        'process_version_id',
        'definition',
        'assistant_session_id',
        'parent_id',
        'caller_id',
        'proposal',
        'app_id',
        'record_table_id',
        'record_key',
        'depth',
        'user_id',
        'origin',
        'status',
        'approval_hold',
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
        'approved_at',
        'finished_at',
        'expires_at',
        'wake_at',
        'run_until',
        'undone_at',
        'undone_by',
        'undo_result',
        'files',
    ];

    public function app(): BelongsTo
    {
        return $this->belongsTo(App::class);
    }

    public function assistant_session(): BelongsTo
    {
        return $this->belongsTo(AssistantSession::class);
    }

    public function process_instance(): BelongsTo
    {
        return $this->belongsTo(\App\Models\ProcessInstance::class, 'parent_id');
    }

    public function process_definition(): BelongsTo
    {
        return $this->belongsTo(ProcessDefinition::class);
    }

    public function process_version(): BelongsTo
    {
        return $this->belongsTo(ProcessVersion::class);
    }

    public function custom_table(): BelongsTo
    {
        return $this->belongsTo(CustomTable::class, 'record_table_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function work_item(): BelongsTo
    {
        return $this->belongsTo(WorkItem::class);
    }

    public function human_tasks(): HasMany
    {
        return $this->hasMany(HumanTask::class);
    }

    public function process_definitions(): HasMany
    {
        return $this->hasMany(ProcessDefinition::class, 'source_instance_id');
    }

    public function process_instances(): HasMany
    {
        return $this->hasMany(\App\Models\ProcessInstance::class, 'parent_id');
    }

    public function process_steps(): HasMany
    {
        return $this->hasMany(ProcessStep::class);
    }

    public function process_wait(): HasOne
    {
        return $this->hasOne(ProcessWait::class);
    }
}
