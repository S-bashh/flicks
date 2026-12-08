<?php
declare(strict_types=1);
namespace App\Repositories;

use App\Core\Database;

final class MovieRepository
{
    public function featured(): ?array
    {
        return Database::one(
            "SELECT m.* FROM featured_content f JOIN movies m ON m.id = f.content_id
             WHERE f.content_type = 'movie' AND f.placement = 'hero' AND f.is_active = 1 AND m.status = 'published'
             ORDER BY f.sort_order LIMIT 1"
        );
    }
}
