<?php

declare(strict_types=1);

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\App;
use App\Models\ProcessDefinition;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class RuleRun
 *
 * @property int $id
 * @property int $app_id
 * @property int $process_definition_id
 * @property int $version
 * @property string $table
 * @property string|null $record_key
 * @property string $trigger
 * @property string $outcome
 * @property string|null $message
 * @property string|null $chain_id
 * @property int $depth
 * @property int $duration_ms
 * @property int|null $user_id
 * @property Carbon|null $created_at
 * @property App $app
 * @property ProcessDefinition $process_definition
 * @property User|null $user
 */
class RuleRun extends Model
{
    protected $table = 'rule_runs';

    public $timestamps = false;

    protected $casts = [
        'app_id' => 'int',
        'process_definition_id' => 'int',
        'version' => 'int',
        'depth' => 'int',
        'duration_ms' => 'int',
        'user_id' => 'int',
    ];

    protected $fillable = [
        'app_id',
        'process_definition_id',
        'version',
        'table',
        'record_key',
        'trigger',
        'outcome',
        'message',
        'chain_id',
        'depth',
        'duration_ms',
        'user_id',
    ];

    public function app(): BelongsTo
    {
        return $this->belongsTo(App::class);
    }

    public function process_definition(): BelongsTo
    {
        return $this->belongsTo(ProcessDefinition::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
