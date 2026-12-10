<?php

declare(strict_types=1);

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\App;
use App\Models\AssistantSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class AppConcept
 *
 * @property int $id
 * @property int|null $app_id
 * @property int|null $assistant_session_id
 * @property int $version
 * @property string $content
 * @property string|null $source_name
 * @property string|null $source_path
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property App|null $app
 * @property AssistantSession|null $assistant_session
 * @property User|null $user
 */
class AppConcept extends Model
{
    protected $table = 'app_concepts';

    protected $casts = [
        'app_id' => 'int',
        'assistant_session_id' => 'int',
        'version' => 'int',
        'created_by' => 'int',
    ];

    protected $fillable = [
        'app_id',
        'assistant_session_id',
        'version',
        'content',
        'source_name',
        'source_path',
        'created_by',
    ];

    public function app(): BelongsTo
    {
        return $this->belongsTo(App::class);
    }

    public function assistant_session(): BelongsTo
    {
        return $this->belongsTo(AssistantSession::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
