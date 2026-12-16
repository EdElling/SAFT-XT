<?php

declare(strict_types=1);

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\App;
use App\Models\CustomTable;
use App\Models\ProcessGroup;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Models\RuleRun;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class ProcessDefinition
 *
 * @property int $id
 * @property string $uuid
 * @property int $app_id
 * @property string $key
 * @property string $kind
 * @property int|null $custom_table_id
 * @property int $sort_order
 * @property bool $log_verbose
 * @property array $name
 * @property array|null $description
 * @property bool $is_active
 * @property string|null $approval_problem
 * @property int|null $current_version
 * @property int|null $owner_id
 * @property bool $is_shared
 * @property int|null $source_instance_id
 * @property string|null $request_status
 * @property int|null $request_version
 * @property string|null $request_note
 * @property Carbon|null $requested_at
 * @property string|null $request_reply
 * @property int|null $request_decided_by
 * @property Carbon|null $request_decided_at
 * @property int|null $request_result_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $pattern
 * @property int|null $pattern_version
 * @property int|null $process_group_id
 * @property App $app
 * @property CustomTable|null $custom_table
 * @property User|null $user
 * @property ProcessGroup|null $process_group
 * @property \App\Models\ProcessDefinition|null $process_definition
 * @property ProcessInstance|null $process_instance
 * @property Collection|\App\Models\ProcessDefinition[] $process_definitions
 * @property Collection|ProcessInstance[] $process_instances
 * @property Collection|ProcessVersion[] $process_versions
 * @property Collection|RuleRun[] $rule_runs
 */
class ProcessDefinition extends Model
{
    protected $table = 'process_definitions';

    protected $casts = [
        'app_id' => 'int',
        'custom_table_id' => 'int',
        'sort_order' => 'int',
        'log_verbose' => 'bool',
        'name' => 'json',
        'description' => 'json',
        'is_active' => 'bool',
        'current_version' => 'int',
        'owner_id' => 'int',
        'is_shared' => 'bool',
        'source_instance_id' => 'int',
        'request_version' => 'int',
        'requested_at' => 'datetime',
        'request_decided_by' => 'int',
        'request_decided_at' => 'datetime',
        'request_result_id' => 'int',
        'pattern_version' => 'int',
        'process_group_id' => 'int',
    ];

    protected $fillable = [
        'uuid',
        'app_id',
        'key',
        'kind',
        'custom_table_id',
        'sort_order',
        'log_verbose',
        'name',
        'description',
        'is_active',
        'approval_problem',
        'current_version',
        'owner_id',
        'is_shared',
        'source_instance_id',
        'request_status',
        'request_version',
        'request_note',
        'requested_at',
        'request_reply',
        'request_decided_by',
        'request_decided_at',
        'request_result_id',
        'pattern',
        'pattern_version',
        'process_group_id',
    ];

    public function app(): BelongsTo
    {
        return $this->belongsTo(App::class);
    }

    public function custom_table(): BelongsTo
    {
        return $this->belongsTo(CustomTable::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'request_decided_by');
    }

    public function process_group(): BelongsTo
    {
        return $this->belongsTo(ProcessGroup::class);
    }

    public function process_definition(): BelongsTo
    {
        return $this->belongsTo(\App\Models\ProcessDefinition::class, 'request_result_id');
    }

    public function process_instance(): BelongsTo
    {
        return $this->belongsTo(ProcessInstance::class, 'source_instance_id');
    }

    public function process_definitions(): HasMany
    {
        return $this->hasMany(\App\Models\ProcessDefinition::class, 'request_result_id');
    }

    public function process_instances(): HasMany
    {
        return $this->hasMany(ProcessInstance::class);
    }

    public function process_versions(): HasMany
    {
        return $this->hasMany(ProcessVersion::class);
    }

    public function rule_runs(): HasMany
    {
        return $this->hasMany(RuleRun::class);
    }
}
