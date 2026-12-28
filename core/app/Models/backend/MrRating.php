<?php

namespace App\Models\backend;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class MrRating extends Model
{
    use HasFactory;

    public const TYPE_LIBRARY     = 'library';
    public const TYPE_INSTITUTION = 'institution';
    public const TYPE_TEACHER     = 'teacher';

    public const ALLOWED_TYPES = [
        self::TYPE_LIBRARY,
        self::TYPE_INSTITUTION,
        self::TYPE_TEACHER,
    ];

    protected $table = 'mr_ratings';

    protected $fillable = [
        'user_id',
        'rateable_type',
        'rateable_id',
        'rating',
        'note',
    ];

    protected $casts = [
        'user_id'     => 'integer',
        'rateable_id' => 'integer',
        'rating'      => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Fetch aggregated rating summary (my_rating, avg_rating, rating_count) for a set of entity IDs in 1 query.
     *
     * @param  array<int|string>  $ids
     * @return array<int, array{my_rating: int|null, avg_rating: float, rating_count: int}>
     */
    public static function summaryMapFor(string $type, array $ids, ?int $userId = null): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($cleanIds)) {
            return [];
        }

        $myExpr = $userId
            ? DB::raw('MAX(CASE WHEN user_id = ' . (int) $userId . ' THEN rating ELSE NULL END) as my_rating')
            : DB::raw('NULL as my_rating');

        $rows = self::query()
            ->where('rateable_type', $type)
            ->whereIn('rateable_id', $cleanIds)
            ->select([
                'rateable_id',
                DB::raw('COUNT(*) as rating_count'),
                DB::raw('ROUND(AVG(rating), 2) as avg_rating'),
                $myExpr,
            ])
            ->groupBy('rateable_id')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->rateable_id] = [
                'my_rating'    => $row->my_rating !== null ? (int) $row->my_rating : null,
                'avg_rating'   => round((float) $row->avg_rating, 2),
                'rating_count' => (int) $row->rating_count,
            ];
        }

        return $map;
    }

    /**
     * Render a clean HTML star badge for a dedicated Rating column in backend DataTables.
     */
    public static function columnHtmlFor(int $id, array $ratingMap): string
    {
        $info = $ratingMap[$id] ?? null;
        if (!$info || ($info['rating_count'] ?? 0) <= 0) {
            return '<span class="text-muted text-xs">-</span>';
        }

        $avg = number_format((float) $info['avg_rating'], 1);
        $cnt = (int) $info['rating_count'];

        return '<span class="badge bg-warning-focus text-warning-main border border-warning-200 px-10 py-4 radius-4 text-xs fw-semibold">'
            . '&#9733; ' . $avg . ' (' . $cnt . ')'
            . '</span>';
    }
}
