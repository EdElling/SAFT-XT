<?php

declare(strict_types=1);

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\App;
use App\Models\AppTestDataRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class AppTestData
 *
 * @property int $id
 * @property int $app_id
 * @property string $run
 * @property string|null $hint
 * @property array|null $summary
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property App $app
 * @property User|null $user
 * @property Collection|AppTestDataRecord[] $app_test_data_records
 */
class AppTestData extends Model
{
    protected $table = 'app_test_data';

    protected $casts = [
        'app_id' => 'int',
        'summary' => 'json',
        'created_by' => 'int',
    ];

    protected $fillable = [
        'app_id',
        'run',
        'hint',
        'summary',
        'created_by',
    ];

    public function app(): BelongsTo
    {
        return $this->belongsTo(App::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function app_test_data_records(): HasMany
    {
        return $this->hasMany(AppTestDataRecord::class);
    }
}
