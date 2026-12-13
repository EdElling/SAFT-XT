<?php

declare(strict_types=1);

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\App;
use App\Models\CustomTable;
use App\Models\ProcessInstance;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Class HumanTask
 *
 * @property int $id
 * @property string $uuid
 * @property int|null $app_id
 * @property int|null $process_instance_id
 * @property string|null $block
 * @property string $kind
 * @property array $title
 * @property array|null $text
 * @property array|null $fields
 * @property int|null $record_table_id
 * @property string|null $record_key
 * @property int|null $role_id
 * @property string $status
 * @property Carbon|null $due_at
 * @property Carbon|null $reminded_at
 * @property array|null $result
 * @property int|null $completed_by
 * @property Carbon|null $completed_at
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property App|null $app
 * @property ProcessInstance|null $process_instance
 * @property CustomTable|null $record_table
 * @property Role|null $role
 * @property User|null $completer
 * @property User|null $creator
 * @property Collection|User[] $users
 */
class HumanTask extends Model
{
    protected $table = 'human_tasks';

    protected $casts = [
        'app_id' => 'int',
        'process_instance_id' => 'int',
        'title' => 'json',
        'text' => 'json',
        'fields' => 'json',
        'record_table_id' => 'int',
        'role_id' => 'int',
        'due_at' => 'datetime',
        'reminded_at' => 'datetime',
        'result' => 'json',
        'completed_by' => 'int',
        'completed_at' => 'datetime',
        'created_by' => 'int',
    ];

    protected $fillable = [
        'uuid',
        'app_id',
        'process_instance_id',
        'block',
        'kind',
        'title',
        'text',
        'fields',
        'record_table_id',
        'record_key',
        'role_id',
        'status',
        'due_at',
        'reminded_at',
        'result',
        'completed_by',
        'completed_at',
        'created_by',
    ];

    public function app(): BelongsTo
    {
        return $this->belongsTo(App::class);
    }

    public function process_instance(): BelongsTo
    {
        return $this->belongsTo(ProcessInstance::class);
    }

    public function record_table(): BelongsTo
    {
        return $this->belongsTo(CustomTable::class, 'record_table_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'human_task_users');
    }
}
