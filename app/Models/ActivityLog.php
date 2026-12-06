<?php

namespace App\Models;

use App\Enums\ActivityStatus;
use App\Exceptions\PowerShellException;
use Closure;
use Database\Factories\ActivityLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    /** @use HasFactory<ActivityLogFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category',
        'description',
        'status',
        'result',
        'output_file',
        'finished_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ActivityStatus::class,
            'finished_at' => 'datetime',
        ];
    }

    /**
     * Run a Windows operation and log whether it worked. A failure is logged and then re-thrown.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $operation
     * @param  (Closure(TResult): ?string)|null  $describeResult
     * @return TResult
     */
    public static function record(string $category, string $description, Closure $operation, ?Closure $describeResult = null): mixed
    {
        try {
            $result = $operation();
        } catch (PowerShellException $exception) {
            static::create([
                'category' => $category,
                'description' => $description,
                'status' => ActivityStatus::Failed,
                'result' => $exception->getMessage(),
                'finished_at' => now(),
            ]);

            throw $exception;
        }

        static::create([
            'category' => $category,
            'description' => $description,
            'status' => ActivityStatus::Success,
            'result' => $describeResult ? $describeResult($result) : null,
            'finished_at' => now(),
        ]);

        return $result;
    }

    public function finish(ActivityStatus $status, ?string $result = null): void
    {
        $this->update([
            'status' => $status,
            'result' => $result,
            'finished_at' => now(),
        ]);
    }
}
