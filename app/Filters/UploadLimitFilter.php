<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Catch POST requests whose Content-Length exceeds PHP's post_max_size before CSRF runs,
 * because PHP discards $_POST and $_FILES in that case (which would otherwise trigger 403 CSRF).
 */
class UploadLimitFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (strtoupper($request->getMethod()) !== 'POST') {
            return;
        }

        $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        $postMaxBytes  = self::toBytes((string) ini_get('post_max_size'));

        if ($contentLength > 0 && $postMaxBytes > 0 && $contentLength > $postMaxBytes && empty($_POST) && empty($_FILES)) {
            $target = $request->getHeaderLine('Referer') ?: trim(uri_string(), '/');

            return redirect()->to($target ?: '/')->with('error', 'Total ukuran file yang diunggah melebihi batas server (maks. 5 MB per file).');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    public static function toBytes(string $val): int
    {
        $val = trim($val);
        if ($val === '' || $val === '0') {
            return 0;
        }
        $unit = strtolower(substr($val, -1));
        $num  = (int) $val;

        return match ($unit) {
            'g'     => $num * 1024 * 1024 * 1024,
            'm'     => $num * 1024 * 1024,
            'k'     => $num * 1024,
            default => $num,
        };
    }
}
