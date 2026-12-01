<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Helpers\Cors;
use App\Helpers\Logger;
use App\Services\EditorPaperCatalogService;
use Throwable;

/**
 * 편집기 용지선택 데이터 API.
 * 로컬 빌드 편집기(교차 출처)도 같은 DB를 보도록 CORS를 허용한 공개 읽기 전용 엔드포인트.
 */
final class EditorPaperApiController extends BaseController
{
    private EditorPaperCatalogService $papers;

    public function __construct()
    {
        $this->papers = new EditorPaperCatalogService();
    }

    public function index(): never
    {
        Cors::allowPublicRead();

        try {
            $catalog = $this->papers->catalog();
        } catch (Throwable $e) {
            Logger::error('편집기 용지 카탈로그 조회 실패', ['error' => $e->getMessage()]);
            $this->jsonError('용지 목록을 불러오지 못했습니다.', null, 500);
        }

        if (!headers_sent()) {
            header('Cache-Control: public, max-age=60');
        }

        $this->jsonSuccess($catalog);
    }

    public function preflight(): never
    {
        Cors::endPreflight();
    }

    /**
     * /assets 이미지를 CORS와 함께 돌려준다.
     * nginx가 정적 파일을 그대로 주면 로컬 편집기가 화소를 읽지 못한다.
     */
    public function asset(): never
    {
        Cors::allowPublicRead();

        $file = $this->assetFile();
        if ($file === null) {
            $this->jsonError('이미지를 찾을 수 없습니다.', null, 404);
        }

        $size = filesize($file);
        if ($size === false || $size <= 0 || $size > 8 * 1024 * 1024) {
            $this->jsonError('이미지를 가져오지 못했습니다.', null, 502);
        }

        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) $size);
        header('Cache-Control: public, max-age=86400');
        header('X-Content-Type-Options: nosniff');
        readfile($file);
        exit;
    }

    /** 문서루트 assets 안의 래스터 이미지만 연다. */
    private function assetFile(): ?string
    {
        $raw = trim((string) ($_GET['path'] ?? ''));
        if (preg_match('#^https?://#i', $raw) === 1) {
            $raw = (string) (parse_url($raw, PHP_URL_PATH) ?? '');
        }
        $path = rawurldecode($raw);
        $path = str_replace('\\', '/', $path);
        $cut = strpos($path, '?');
        if ($cut !== false) {
            $path = substr($path, 0, $cut);
        }
        $path = '/' . ltrim($path, '/');

        if (str_contains($path, '..')
            || preg_match('#^/assets/[A-Za-z0-9_./-]+\.(png|jpe?g|gif|webp)$#i', $path) !== 1) {
            return null;
        }

        $root = realpath(public_path('assets'));
        $file = realpath(public_path(ltrim($path, '/')));
        if ($root === false || $file === false || !is_file($file)) {
            return null;
        }
        $rootNorm = rtrim(str_replace('\\', '/', $root), '/') . '/';
        $fileNorm = str_replace('\\', '/', $file);
        if (!str_starts_with($fileNorm, $rootNorm)) {
            return null;
        }
        return $file;
    }
}
