<?php
declare(strict_types=1);
namespace App\Application\Support;

use Psr\Http\Message\ResponseInterface as Res;

final class Response
{
    public static function json(Res $r, $data, int $status = 200): Res
    {
        $r->getBody()->write(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $r->withHeader('Content-Type', 'application/json')->withStatus($status);
    }

    public static function ok(Res $r, $data = null, array $meta = []): Res
    {
        $payload = ['success' => true];
        if ($data !== null) $payload['data'] = $data;
        if ($meta) $payload['meta'] = $meta;
        return self::json($r, $payload);
    }

    public static function fail(Res $r, string $message, int $status = 400, $errors = null): Res
    {
        $payload = ['success' => false, 'message' => $message];
        if ($errors !== null) $payload['errors'] = $errors;
        return self::json($r, $payload, $status);
    }
}