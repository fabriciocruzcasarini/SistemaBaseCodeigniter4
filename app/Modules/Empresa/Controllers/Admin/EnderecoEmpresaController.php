<?php

declare(strict_types=1);

namespace Modules\Empresa\Controllers\Admin;

use App\Controllers\BaseController;
use Modules\Empresa\Entities\EnderecoEmpresa;
use Modules\Empresa\Services\EmpresaService;
use Modules\Empresa\Services\EnderecoEmpresaService;
use App\Services\Company\TenantService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Psr\Log\LoggerInterface;

class EnderecoEmpresaController extends BaseController
{
    private EnderecoEmpresaService $enderecoService;
    private EmpresaService $empresaService;
    private TenantService $tenantService;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger
    ): void {
        parent::initController($request, $response, $logger);

        $this->enderecoService = new EnderecoEmpresaService();
        $this->empresaService  = new EmpresaService();
        $this->tenantService   = new TenantService();
    }

    public function index(): string
    {
        $empresaFilter = $this->request->getGet('empresa_id');
        $empresaId     = is_numeric($empresaFilter) ? (int) $empresaFilter : null;
        $search        = $this->request->getGet('q');

        $result = $this->enderecoService->paginate(
            $empresaId,
            is_string($search) ? $search : null
        );

        return view('Modules\Empresa\Views\admin\enderecos_empresa\index', [
            'title'         => 'Endereços e Filiais',
            'unidades'      => $result['unidades'],
            'pager'         => $result['pager'],
            'empresas'      => $this->empresaService->listForSelect(),
            'empresaFilter' => $empresaId,
            'search'        => is_string($search) ? $search : '',
            'isGlobalAdmin' => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function new(): string
    {
        $selectedEmpresaId = $this->request->getGet('empresa_id');

        return view('Modules\Empresa\Views\admin\enderecos_empresa\create', [
            'title'             => 'Novo Endereço / Unidade',
            'empresas'          => $this->empresaService->listForSelect(),
            'tipos'             => EnderecoEmpresa::TIPOS,
            'selectedEmpresaId' => is_numeric($selectedEmpresaId) ? (int) $selectedEmpresaId : $this->tenantService->currentEmpresaId(),
            'isGlobalAdmin'     => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function create(): RedirectResponse
    {
        $post = $this->sanitizedPost();

        if (! $this->validateData($post, $this->validationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $this->enderecoService->create($post);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.enderecos.index')
            ->with('success', 'Endereço/Unidade cadastrado com sucesso.');
    }

    public function edit(int $id): string|RedirectResponse
    {
        try {
            $unidade = $this->enderecoService->findForCurrentUser($id);
        } catch (DomainException $e) {
            return redirect()->route('admin.enderecos.index')->with('error', $e->getMessage());
        }

        if ($unidade === null) {
            return redirect()->route('admin.enderecos.index')
                ->with('error', 'Endereço/Unidade não encontrado.');
        }

        return view('Modules\Empresa\Views\admin\enderecos_empresa\edit', [
            'title'         => 'Editar Endereço / Unidade',
            'unidade'       => $unidade,
            'empresas'      => $this->empresaService->listForSelect(),
            'tipos'         => EnderecoEmpresa::TIPOS,
            'isGlobalAdmin' => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $post = $this->sanitizedPost();

        if (! $this->validateData($post, $this->validationRules(false))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $this->enderecoService->update($id, $post);
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.enderecos.index')
            ->with('success', 'Endereço/Unidade atualizado com sucesso.');
    }

    public function delete(int $id): RedirectResponse
    {
        try {
            $this->enderecoService->delete($id);
        } catch (DomainException $e) {
            return redirect()->route('admin.enderecos.index')->with('error', $e->getMessage());
        }

        return redirect()->route('admin.enderecos.index')
            ->with('success', 'Endereço/Unidade excluído com sucesso.');
    }

    /**
     * @return array<string, mixed>
     */
    private function sanitizedPost(): array
    {
        $post = (array) $this->request->getPost();

        if (isset($post['cep']) && is_string($post['cep'])) {
            $post['cep'] = preg_replace('/\D/', '', $post['cep']) ?? '';
        }

        if (isset($post['cnpj']) && is_string($post['cnpj'])) {
            $digits       = preg_replace('/\D/', '', $post['cnpj']) ?? '';
            $post['cnpj'] = $digits !== '' ? $digits : null;
        }

        if (isset($post['uf']) && is_string($post['uf'])) {
            $post['uf'] = strtoupper(trim($post['uf']));
        }

        return $post;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function validationRules(bool $requireEmpresaForAdmin = true): array
    {
        $tiposList = implode(',', array_keys(EnderecoEmpresa::TIPOS));

        $rules = [
            'nome_unidade' => [
                'label' => 'Nome da Unidade',
                'rules' => 'required|min_length[2]|max_length[150]',
            ],
            'tipo' => [
                'label' => 'Tipo da Unidade',
                'rules' => "required|in_list[{$tiposList}]",
            ],
            'cnpj' => [
                'label'  => 'CNPJ da Filial',
                'rules'  => 'permit_empty|exact_length[14]|numeric',
                'errors' => [
                    'exact_length' => 'O CNPJ da filial deve conter exatamente 14 dígitos.',
                ],
            ],
            'inscricao_estadual' => [
                'label' => 'Inscrição Estadual',
                'rules' => 'permit_empty|max_length[30]',
            ],
            'cep' => [
                'label'  => 'CEP',
                'rules'  => 'required|exact_length[8]|numeric',
                'errors' => [
                    'exact_length' => 'Informe um CEP válido com 8 dígitos.',
                ],
            ],
            'logradouro' => [
                'label' => 'Logradouro',
                'rules' => 'required|max_length[180]',
            ],
            'numero' => [
                'label' => 'Número',
                'rules' => 'required|max_length[20]',
            ],
            'complemento' => [
                'label' => 'Complemento',
                'rules' => 'permit_empty|max_length[120]',
            ],
            'bairro' => [
                'label' => 'Bairro',
                'rules' => 'required|max_length[120]',
            ],
            'cidade' => [
                'label' => 'Cidade',
                'rules' => 'required|max_length[120]',
            ],
            'uf' => [
                'label' => 'UF',
                'rules' => 'required|exact_length[2]|alpha',
            ],
            'telefone' => [
                'label' => 'Telefone',
                'rules' => 'permit_empty|max_length[20]',
            ],
            'whatsapp' => [
                'label' => 'WhatsApp',
                'rules' => 'permit_empty|max_length[20]',
            ],
            'email' => [
                'label' => 'E-mail',
                'rules' => 'permit_empty|valid_email|max_length[150]',
            ],
            'horario_funcionamento' => [
                'label' => 'Horário de Funcionamento',
                'rules' => 'permit_empty|max_length[255]',
            ],
            'mapa_url' => [
                'label' => 'Link do Mapa',
                'rules' => 'permit_empty|max_length[2000]',
            ],
        ];

        if ($requireEmpresaForAdmin && $this->tenantService->isGlobalAdmin()) {
            $rules['empresa_id'] = [
                'label' => 'Empresa',
                'rules' => 'required|is_natural_no_zero|is_not_unique[empresas.id]',
            ];
        }

        return $rules;
    }
}
