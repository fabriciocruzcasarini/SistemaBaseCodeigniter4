<?php

declare(strict_types=1);

namespace Modules\AccessControl\Controllers;

use App\Controllers\BaseController;
use Modules\AccessControl\Services\PermissionService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Psr\Log\LoggerInterface;

class PermissionController extends BaseController
{
    private PermissionService $permissionService;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger
    ): void {
        parent::initController($request, $response, $logger);
        $this->permissionService = service('permissionService');
    }

    public function index(): string
    {
        return view('Modules\AccessControl\Views\permissions\index', [
            'title'       => 'Permissões',
            'pageTitle'   => 'Permissões',
            'permissions' => $this->permissionService->all(),
        ]);
    }

    public function new(): string
    {
        return view('Modules\AccessControl\Views\permissions\create', [
            'title'     => 'Nova Permissão',
            'pageTitle' => 'Nova Permissão',
        ]);
    }

    public function create(): RedirectResponse
    {
        $rules = [
            'key' => [
                'label' => 'Chave da Permissão',
                'rules' => 'required|min_length[3]|max_length[100]|regex_match[/^[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*$/]',
                'errors' => [
                    'regex_match' => 'Use o formato recurso.acao em letras minúsculas (ex: vendas.criar).',
                ],
            ],
            'description' => [
                'label' => 'Descrição',
                'rules' => 'required|min_length[3]|max_length[255]',
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $this->permissionService->create(
                (string) $this->request->getPost('key'),
                (string) $this->request->getPost('description')
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.permissions.index')
            ->with('success', 'Permissão criada com sucesso.');
    }

    public function edit(string $key): string|RedirectResponse
    {
        $permission = $this->permissionService->find(urldecode($key));

        if ($permission === null) {
            return redirect()->route('admin.permissions.index')
                ->with('error', 'Permissão não encontrada.');
        }

        return view('Modules\AccessControl\Views\permissions\edit', [
            'title'      => 'Editar Permissão',
            'pageTitle'  => 'Editar Permissão',
            'permission' => $permission,
        ]);
    }

    public function update(string $key): RedirectResponse
    {
        $decodedKey = urldecode($key);

        $rules = [
            'description' => [
                'label' => 'Descrição',
                'rules' => 'required|min_length[3]|max_length[255]',
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $this->permissionService->update(
                $decodedKey,
                (string) $this->request->getPost('description')
            );
        } catch (DomainException $e) {
            return redirect()->route('admin.permissions.index')
                ->with('error', $e->getMessage());
        }

        return redirect()->route('admin.permissions.index')
            ->with('success', 'Permissão atualizada com sucesso.');
    }

    public function delete(string $key): RedirectResponse
    {
        try {
            $this->permissionService->delete(urldecode($key));
        } catch (DomainException $e) {
            return redirect()->route('admin.permissions.index')
                ->with('error', $e->getMessage());
        }

        return redirect()->route('admin.permissions.index')
            ->with('success', 'Permissão excluída com sucesso.');
    }
}
