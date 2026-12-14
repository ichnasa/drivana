<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    /** @var CLIRequest|IncomingRequest */
    protected $request;

    protected $helpers = ['form', 'url', 'ui'];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    private ?array $meRow = null;

    /** Fresh row of the signed-in user (the session only keeps id + role). */
    protected function me(): array
    {
        $id = (int) (session('user')['id'] ?? 0);
        if ($this->meRow === null || (int) ($this->meRow['id'] ?? 0) !== $id) {
            $this->meRow = \App\Libraries\Store::get('users', $id) ?: [];
        }

        return $this->meRow;
    }

    protected function role(): string
    {
        return session('user')['role'] ?? 'customer';
    }

    /** Redirect back to a form with field errors and the previous input (never passwords). */
    protected function backWith(string $to, array $errors)
    {
        $old = $this->request->getPost() ?: ($this->request->getGet() ?: []);
        unset($old['password'], $old['current'], $old['confirm'], $old['csrf_test_name']);

        return redirect()->to($to)->with('errors', $errors)->with('old', $old);
    }

    protected function notFound(): never
    {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    /** Return size errors for any file inputs rejected by PHP's upload_max_filesize / MAX_FILE_SIZE. */
    protected function oversizedFileErrors(array $fields): array
    {
        $err = [];
        foreach ($fields as $name => $label) {
            $file = $this->request->getFile($name);
            if ($file && in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                $err[$name] = $label . ' maksimal 5 MB (melebihi batas unggah server).';
            }
        }

        return $err;
    }
}
