<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ShopRepository;

/**
 * 편집기 "용지선택"용 카탈로그.
 * 썸네일을 절대 URL로 바꿔 다른 출처(로컬 빌드 편집기)에서도 이미지가 그대로 보이게 한다.
 */
final class EditorPaperCatalogService
{
    private ShopRepository $repo;

    public function __construct(?ShopRepository $repo = null)
    {
        $this->repo = $repo ?? new ShopRepository();
    }

    /**
     * @return array{
     *     items: list<array<string, mixed>>,
     *     categories: list<array{id:int,name:string}>,
     *     total: int,
     *     generatedAt: string
     * }
     */
    public function catalog(): array
    {
        $catalog = $this->repo->editorPapers();

        $items = [];
        foreach ($catalog['items'] ?? [] as $item) {
            $thumbnail = trim((string) ($item['thumbnailUrl'] ?? ''));
            $item['thumbnailUrl'] = $thumbnail === '' ? '' : absolute_url($thumbnail);
            $item['backgrounds'] = self::absoluteBackgrounds($item['backgrounds'] ?? []);
            $items[] = $item;
        }

        return [
            'items' => $items,
            'categories' => array_values($catalog['categories'] ?? []),
            'total' => count($items),
            'generatedAt' => date('c'),
        ];
    }

    /**
     * 칸 배경도 썸네일과 같이 절대 URL로 둔다.
     * 상대 경로면 로컬 편집기(localhost)가 자기 주소에서 찾아 그림을 못 받는다.
     *
     * @param mixed $backgrounds
     * @return list<array<string, mixed>>
     */
    private static function absoluteBackgrounds(mixed $backgrounds): array
    {
        if (!is_array($backgrounds)) {
            return [];
        }
        $items = [];
        foreach ($backgrounds as $bg) {
            if (!is_array($bg)) {
                continue;
            }
            $url = trim((string) ($bg['url'] ?? ''));
            $bg['url'] = $url === '' ? '' : absolute_url($url);
            $items[] = $bg;
        }
        return $items;
    }
}
