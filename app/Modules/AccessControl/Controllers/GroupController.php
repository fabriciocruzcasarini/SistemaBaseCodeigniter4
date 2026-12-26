<?php

declare(strict_types=1);

namespace Modules\AccessControl\Controllers;

use App\Controllers\BaseController;
use Modules\AccessControl\Services\GroupService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Psr\Log\LoggerInterface;

class GroupController extends BaseController
{
    private GroupService $groupService;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger
    ): void {
        parent::initController($request, $response, $logger);
        $this->groupService = service('groupService');
    }

    public function index(): string
    {
        return view('Modules\AccessControl\Views\groups\index', [
            'title'  => 'Grupos',
            'groups' => $this->groupService->all(),
        ]);
    }

    public function new(): string
    {
        return view('Modules\AccessControl\Views\groups\create', [
            'title'              => 'Novo Grupo',
            'groupedPermissions' => $this->groupService->getPermissionsGrouped(),
        ]);
    }

    public function create(): RedirectResponse
    {
        $rules = [
            'key' => [
                'label'  => 'Chave do Grupo',
                'rules'  => 'required|min_length[2]|max_length[60]|regex_match[/^[a-z][a-z0-9_-]*$/]',
                'errors' => [
                    'regex_match' => 'Use apenas letras minúsculas, números, hífen ou underscore (ex: gerente_vendas).',
                ],
            ],
            'title' => [
                'label' => 'Título',
                'rules' => 'required|min_length[2]|max_length[100]',
            ],
            'description' => [
                'label' => 'Descrição',
                'rules' => 'permit_empty|max_length[255]',
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        /** @var list<string> $permissions */
        $permissions = (array) ($this->request->getPost('permissions') ?? []);

        try {
            $this->groupService->create(
                (string) $this->request->getPost('key'),
                (string) $this->request->getPost('title'),
                (string) $this->request->getPost('description'),
                $permissions
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.groups.index')
            ->with('success', 'Grupo criado com sucesso.');
    }

    public function edit(string $key): string|RedirectResponse
    {
        $group = $this->groupService->find(urldecode($key));

        if ($group === null) {
            return redirect()->route('admin.groups.index')
                ->with('error', 'Grupo não encontrado.');
        }

        return view('Modules\AccessControl\Views\groups\edit', [
            'title'              => 'Editar Grupo',
            'group'              => $group,
            'groupedPermissions' => $this->groupService->getPermissionsGrouped(),
        ]);
    }

    public function update(string $key): RedirectResponse
    {
        $decodedKey = urldecode($key);

        $rules = [
            'title' => [
                'label' => 'Título',
                'rules' => 'required|min_length[2]|max_length[100]',
            ],
            'description' => [
                'label' => 'Descrição',
                'rules' => 'permit_empty|max_length[255]',
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        /** @var list<string> $permissions */
        $permissions = (array) ($this->request->getPost('permissions') ?? []);

        try {
            $this->groupService->update(
                $decodedKey,
                (string) $this->request->getPost('title'),
                (string) $this->request->getPost('description'),
                $permissions
            );
        } catch (DomainException $e) {
            return redirect()->route('admin.groups.index')
                ->with('error', $e->getMessage());
        }

        return redirect()->route('admin.groups.index')
            ->with('success', 'Grupo atualizado com sucesso.');
    }

    public function delete(string $key): RedirectResponse
    {
        try {
            $this->groupService->delete(urldecode($key));
        } catch (DomainException $e) {
            return redirect()->route('admin.groups.index')
                ->with('error', $e->getMessage());
        }

        return redirect()->route('admin.groups.index')
            ->with('success', 'Grupo excluído com sucesso.');
    }
}
