<?php

declare(strict_types=1);

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\AppTestData;
use App\Models\CustomTable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class AppTestDataRecord
 *
 * @property int $id
 * @property int $app_test_data_id
 * @property int $custom_table_id
 * @property int $record_id
 * @property AppTestData $app_test_data
 * @property CustomTable $custom_table
 */
class AppTestDataRecord extends Model
{
    public $timestamps = false;

    protected $table = 'app_test_data_records';

    protected $casts = [
        'app_test_data_id' => 'int',
        'custom_table_id' => 'int',
        'record_id' => 'int',
    ];

    protected $fillable = [
        'app_test_data_id',
        'custom_table_id',
        'record_id',
    ];

    public function app_test_data(): BelongsTo
    {
        return $this->belongsTo(AppTestData::class);
    }

    public function custom_table(): BelongsTo
    {
        return $this->belongsTo(CustomTable::class);
    }
}
