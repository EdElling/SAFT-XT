<?php

declare(strict_types=1);

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\ProcessInstance;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class ProcessStep
 *
 * @property int $id
 * @property int $process_instance_id
 * @property string $block
 * @property string $hit
 * @property int $attempt
 * @property string|null $command
 * @property string $status
 * @property array|null $output
 * @property string|null $error_code
 * @property string|null $error_field
 * @property int $duration_ms
 * @property Carbon|null $created_at
 * @property ProcessInstance $process_instance
 */
class ProcessStep extends Model
{
    protected $table = 'process_steps';

    public $timestamps = false;

    protected $casts = [
        'process_instance_id' => 'int',
        'attempt' => 'int',
        'output' => 'json',
        'duration_ms' => 'int',
    ];

    protected $fillable = [
        'process_instance_id',
        'block',
        'hit',
        'attempt',
        'command',
        'status',
        'output',
        'error_code',
        'error_field',
        'duration_ms',
    ];

    public function process_instance(): BelongsTo
    {
        return $this->belongsTo(ProcessInstance::class);
    }
}
