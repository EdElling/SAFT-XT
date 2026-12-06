<?php

declare(strict_types=1);

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\App;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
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
 * @property array $name
 * @property array|null $description
 * @property bool $is_active
 * @property int|null $current_version
 * @property int|null $owner_id
 * @property bool $is_shared
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property App $app
 * @property User|null $user
 * @property Collection|ProcessInstance[] $process_instances
 * @property Collection|ProcessVersion[] $process_versions
 */
class ProcessDefinition extends Model
{
    protected $table = 'process_definitions';

    protected $casts = [
        'app_id' => 'int',
        'name' => 'json',
        'description' => 'json',
        'is_active' => 'bool',
        'current_version' => 'int',
        'owner_id' => 'int',
        'is_shared' => 'bool',
    ];

    protected $fillable = [
        'uuid',
        'app_id',
        'key',
        'kind',
        'name',
        'description',
        'is_active',
        'current_version',
        'owner_id',
        'is_shared',
    ];

    public function app(): BelongsTo
    {
        return $this->belongsTo(App::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function process_instances(): HasMany
    {
        return $this->hasMany(ProcessInstance::class);
    }

    public function process_versions(): HasMany
    {
        return $this->hasMany(ProcessVersion::class);
    }
}
