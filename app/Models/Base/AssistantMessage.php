<?php

declare(strict_types=1);

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\AssistantSession;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class AssistantMessage
 *
 * @property int $id
 * @property int $assistant_session_id
 * @property string $role
 * @property array $blocks
 * @property string|null $kind
 * @property string|null $model
 * @property int $tokens_in
 * @property int $tokens_out
 * @property int $tokens_cache
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property AssistantSession $assistant_session
 */
class AssistantMessage extends Model
{
    protected $table = 'assistant_messages';

    protected $casts = [
        'assistant_session_id' => 'int',
        'blocks' => 'array',
        'tokens_in' => 'int',
        'tokens_out' => 'int',
        'tokens_cache' => 'int',
    ];

    protected $fillable = [
        'assistant_session_id',
        'role',
        'blocks',
        'kind',
        'model',
        'tokens_in',
        'tokens_out',
        'tokens_cache',
    ];

    public function assistant_session(): BelongsTo
    {
        return $this->belongsTo(AssistantSession::class);
    }
}
