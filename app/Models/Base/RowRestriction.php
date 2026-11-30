<?php

declare(strict_types=1);

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\CustomTable;
use App\Models\Role;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class RowRestriction
 *
 * @property int $id
 * @property int $role_id
 * @property int $custom_table_id
 * @property array|null $view_filter
 * @property array|null $change_filter
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property CustomTable $custom_table
 * @property Role $role
 */
class RowRestriction extends Model
{
    protected $table = 'row_restrictions';

    protected $casts = [
        'role_id' => 'int',
        'custom_table_id' => 'int',
        'view_filter' => 'json',
        'change_filter' => 'json',
    ];

    protected $fillable = [
        'role_id',
        'custom_table_id',
        'view_filter',
        'change_filter',
    ];

    public function custom_table(): BelongsTo
    {
        return $this->belongsTo(CustomTable::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }
}
