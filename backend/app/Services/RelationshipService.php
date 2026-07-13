<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class RelationshipService
{
    /**
     * @return array<int, float> Relationship depth keyed by author ID.
     */
    public function depthsForViewer(User $viewer): array
    {
        $rows = DB::table('interactions')
            ->join('posts', 'posts.id', '=', 'interactions.post_id')
            ->where('interactions.user_id', $viewer->id)
            ->where('posts.author_id', '<>', $viewer->id)
            ->groupBy('posts.author_id')
            ->select('posts.author_id')
            ->selectRaw(<<<'SQL'
                SUM(
                    CASE interactions.type
                        WHEN 'view' THEN 0.2
                        WHEN 'reaction' THEN 1.0
                        WHEN 'reply' THEN 2.0
                        ELSE 0.0
                    END
                ) AS relationship_points
                SQL)
            ->get();

        $depths = [];

        foreach ($rows as $row) {
            $points = max(0.0, (float) $row->relationship_points);
            $depths[(int) $row->author_id] = $this->clamp(1.0 - exp(-$points / 10.0));
        }

        return $depths;
    }

    private function clamp(float $value): float
    {
        return max(0.0, min(1.0, $value));
    }
}
