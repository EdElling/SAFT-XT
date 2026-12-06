<?php

declare(strict_types=1);

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\App;
use App\Models\AssistantMessage;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class AssistantSession
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $app_id
 * @property string $mode
 * @property array|null $context
 * @property string $title
 * @property string $language
 * @property array|null $draft
 * @property int|null $work_item_id
 * @property int $tokens_in
 * @property int $tokens_out
 * @property int $tokens_cache
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property App|null $app
 * @property User $user
 * @property Collection|AssistantMessage[] $assistant_messages
 */
class AssistantSession extends Model
{
    protected $table = 'assistant_sessions';

    protected $casts = [
        'user_id' => 'int',
        'app_id' => 'int',
        'context' => 'array',
        'draft' => 'array',
        'work_item_id' => 'int',
        'tokens_in' => 'int',
        'tokens_out' => 'int',
        'tokens_cache' => 'int',
    ];

    protected $fillable = [
        'user_id',
        'app_id',
        'mode',
        'context',
        'title',
        'language',
        'draft',
        'work_item_id',
        'tokens_in',
        'tokens_out',
        'tokens_cache',
    ];

    public function app(): BelongsTo
    {
        return $this->belongsTo(App::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assistant_messages(): HasMany
    {
        return $this->hasMany(AssistantMessage::class);
    }
}
