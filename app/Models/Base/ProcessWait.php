<?php

declare(strict_types=1);

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\CustomTable;
use App\Models\ProcessInstance;
use App\Models\WorkItem;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class ProcessWait
 *
 * @property int $id
 * @property int $process_instance_id
 * @property string $block
 * @property int|null $custom_table_id
 * @property string|null $record_key
 * @property int|null $work_item_id
 * @property Carbon|null $touched_at
 * @property Carbon|null $created_at
 * @property CustomTable|null $custom_table
 * @property ProcessInstance $process_instance
 * @property WorkItem|null $work_item
 */
class ProcessWait extends Model
{
    protected $table = 'process_waits';

    public $timestamps = false;

    protected $casts = [
        'process_instance_id' => 'int',
        'custom_table_id' => 'int',
        'work_item_id' => 'int',
        'touched_at' => 'datetime',
    ];

    protected $fillable = [
        'process_instance_id',
        'block',
        'custom_table_id',
        'record_key',
        'work_item_id',
        'touched_at',
    ];

    public function custom_table(): BelongsTo
    {
        return $this->belongsTo(CustomTable::class);
    }

    public function process_instance(): BelongsTo
    {
        return $this->belongsTo(ProcessInstance::class);
    }

    public function work_item(): BelongsTo
    {
        return $this->belongsTo(WorkItem::class);
    }
}
