<?php

declare(strict_types=1);

namespace Modules\Comercial\Controllers;

use App\Controllers\BaseController;
use Modules\Comercial\Entities\Cliente;
use Modules\Comercial\Services\ClienteService;
use Modules\Empresa\Services\EmpresaService;
use App\Services\Company\TenantService;
use Modules\Comercial\Services\ContratoService;
use Modules\Comercial\Services\ContatoService;
use Modules\Comercial\Services\OrcamentoService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Psr\Log\LoggerInterface;

class ClienteController extends BaseController
{
    private ClienteService $clienteService;
    private EmpresaService $empresaService;
    private TenantService $tenantService;
    private ContratoService $contratoService;
    private ContatoService $contatoService;
    private OrcamentoService $orcamentoService;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger
    ): void {
        parent::initController($request, $response, $logger);

        $this->clienteService = new ClienteService();
        $this->empresaService = new EmpresaService();
        $this->tenantService  = new TenantService();
        $this->contratoService = new ContratoService();
        $this->contatoService = new ContatoService();
        $this->orcamentoService = new OrcamentoService();
    }

    public function index(): string
    {
        $search        = $this->request->getGet('q');
        $status        = $this->request->getGet('status');
        $empresaFilter = $this->request->getGet('empresa_id');
        $lixeira       = $this->request->getGet('lixeira') === '1';

        $empresaId = is_numeric($empresaFilter) ? (int) $empresaFilter : null;

        $result = $this->clienteService->paginate([
            'q'          => is_string($search) ? $search : null,
            'status'     => is_string($status) ? $status : null,
            'empresa_id' => $empresaId,
            'lixeira'    => $lixeira,
        ]);

        return view('Modules\Comercial\Views\clientes\index', [
            'title'         => $lixeira ? 'Clientes Excluídos (Lixeira)' : 'Clientes',
            'clientes'      => $result['clientes'],
            'pager'         => $result['pager'],
            'empresas'      => $this->empresaService->listForSelect(),
            'statusOptions' => Cliente::STATUS_LABELS,
            'search'        => is_string($search) ? $search : '',
            'statusFilter'  => is_string($status) ? $status : '',
            'empresaFilter' => $empresaId,
            'lixeira'       => $lixeira,
            'isGlobalAdmin' => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function show(int $id): string|RedirectResponse
    {
        try {
            $cliente = $this->clienteService->findForCurrentUser($id, true);
            $contratos = auth()->user()?->can('contratos.list')
                ? $this->contratoService->listByCliente($id)
                : [];
            $contatos = auth()->user()?->can('contatos.list')
                ? $this->contatoService->listByCliente($id)
                : [];
            $orcamentos = auth()->user()?->can('orcamentos.list')
                ? $this->orcamentoService->listByCliente($id)
                : [];
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.clientes.index')))
                ->with('error', $e->getMessage());
        }

        if ($cliente === null) {
            return redirect()->to(site_url(route_to('admin.clientes.index')))
                ->with('error', 'Cliente não encontrado.');
        }

        return view('Modules\Comercial\Views\clientes\show', [
            'title'         => $cliente->getNomeExibicao(),
            'cliente'       => $cliente,
            'contratos'     => $contratos,
            'contatos'      => $contatos,
            'orcamentos'    => $orcamentos,
            'isGlobalAdmin' => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function new(): string
    {
        $selectedEmpresaId = $this->request->getGet('empresa_id');
        $resolvedEmpresaId = is_numeric($selectedEmpresaId)
            ? (int) $selectedEmpresaId
            : $this->tenantService->currentEmpresaId();

        $orcamentoOrigem = null;
        $prefill         = [];
        $orcamentoId     = $this->request->getGet('orcamento_id');

        if (is_numeric($orcamentoId) && (int) $orcamentoId > 0) {
            try {
                $candidato = $this->orcamentoService->findForCurrentUser((int) $orcamentoId);

                if ($candidato !== null && ! $candidato->isClienteCadastrado()) {
                    $orcamentoOrigem   = $candidato;
                    $resolvedEmpresaId = $candidato->empresa_id;
                    $docDigits         = preg_replace('/\D/', '', (string) ($candidato->cliente_documento ?? '')) ?? '';

                    $prefill = [
                        'razao_social'       => (string) $candidato->cliente_nome,
                        'cnpj'               => strlen($docDigits) === 14 ? $candidato->getClienteDocumentoFormatado() : '',
                        'email_principal'    => (string) ($candidato->cliente_email ?? ''),
                        'telefone_principal' => (string) ($candidato->cliente_telefone ?? ''),
                    ];
                }
            } catch (DomainException) {
                $orcamentoOrigem = null;
            }
        }

        return view('Modules\Comercial\Views\clientes\create', [
            'title'             => 'Novo Cliente',
            'empresas'          => $this->empresaService->listForSelect(),
            'statusOptions'     => Cliente::STATUS_LABELS,
            'selectedEmpresaId' => $resolvedEmpresaId,
            'orcamentoOrigem'   => $orcamentoOrigem,
            'prefill'           => $prefill,
            'isGlobalAdmin'     => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function create(): RedirectResponse
    {
        $post = $this->sanitizedPost();

        if (! $this->validateData($post, $this->validationRules(true))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (! $this->validate($this->logoValidationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $cliente = $this->clienteService->create(
                $post,
                $this->request->getFile('logo')
            );
        } catch (DomainException $e) {
            $redirect = redirect()->back()->withInput()->with('error', $e->getMessage());

            // Se o CNPJ já existir na lixeira, envia o ID para oferecer reativação direta na tela
            $requestedEmpresaId = isset($post['empresa_id']) && is_numeric($post['empresa_id'])
                ? (int) $post['empresa_id']
                : null;

            $trashCliente = $this->clienteService->findInTrashByCnpj(
                (string) ($post['cnpj'] ?? ''),
                $requestedEmpresaId
            );

            if ($trashCliente !== null) {
                $redirect->with('trash_cliente_id', $trashCliente->id);
            }

            return $redirect;
        }

        // Vincula automaticamente o cliente recém-criado ao orçamento de origem, se houver
        $orcamentoIdPost = $this->request->getPost('orcamento_id');

        if (is_numeric($orcamentoIdPost) && (int) $orcamentoIdPost > 0) {
            try {
                $orcVinculado = $this->orcamentoService->vincularCliente(
                    (int) $orcamentoIdPost,
                    (int) $cliente->id
                );

                return redirect()->to(site_url(route_to('admin.orcamentos.show', $orcVinculado->id)))
                    ->with(
                        'success',
                        sprintf(
                            'Cliente "%s" cadastrado e vinculado automaticamente ao orçamento %s.',
                            $cliente->getNomeExibicao(),
                            $orcVinculado->numero_orcamento
                        )
                    );
            } catch (DomainException $e) {
                return redirect()->to(site_url(route_to('admin.clientes.show', $cliente->id)))
                    ->with('success', 'Cliente cadastrado com sucesso.')
                    ->with('error', 'Não foi possível vincular automaticamente ao orçamento: ' . $e->getMessage());
            }
        }

        return redirect()->to(site_url(route_to('admin.clientes.show', $cliente->id)))
            ->with('success', 'Cliente cadastrado com sucesso.');
    }

    public function edit(int $id): string|RedirectResponse
    {
        try {
            $cliente = $this->clienteService->findForCurrentUser($id);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.clientes.index')))
                ->with('error', $e->getMessage());
        }

        if ($cliente === null) {
            return redirect()->to(site_url(route_to('admin.clientes.index')))
                ->with('error', 'Cliente não encontrado ou está na lixeira.');
        }

        return view('Modules\Comercial\Views\clientes\edit', [
            'title'         => 'Editar Cliente',
            'cliente'       => $cliente,
            'empresas'      => $this->empresaService->listForSelect(),
            'statusOptions' => Cliente::STATUS_LABELS,
            'isGlobalAdmin' => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $post = $this->sanitizedPost();

        if (! $this->validateData($post, $this->validationRules(false))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (! $this->validate($this->logoValidationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $removeLogo = (bool) $this->request->getPost('remove_logo');

        try {
            $this->clienteService->update(
                $id,
                $post,
                $this->request->getFile('logo'),
                $removeLogo
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.clientes.show', $id)))
            ->with('success', 'Dados do cliente atualizados com sucesso.');
    }

    public function delete(int $id): RedirectResponse
    {
        try {
            $this->clienteService->delete($id);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.clientes.index')))
                ->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.clientes.index')))
            ->with('success', 'Cliente movido para a lixeira com sucesso.');
    }

    public function restore(int $id): RedirectResponse
    {
        try {
            $cliente = $this->clienteService->restore($id);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.clientes.index')) . '?lixeira=1')
                ->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.clientes.show', $cliente->id)))
            ->with('success', 'Cliente reativado com sucesso.');
    }

    /**
     * Remove máscaras antes da validação para manter exact_length e valid_cnpj consistentes.
     *
     * @return array<string, mixed>
     */
    private function sanitizedPost(): array
    {
        $post = (array) $this->request->getPost();

        if (isset($post['cnpj']) && is_string($post['cnpj'])) {
            $post['cnpj'] = preg_replace('/\D/', '', $post['cnpj']) ?? '';
        }

        if (isset($post['cep']) && is_string($post['cep'])) {
            $post['cep'] = preg_replace('/\D/', '', $post['cep']) ?? '';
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
        $statusList = implode(',', array_keys(Cliente::STATUS_LABELS));

        $rules = [
            'cnpj' => [
                'label'  => 'CNPJ',
                'rules'  => 'required|exact_length[14]|numeric|valid_cnpj',
                'errors' => [
                    'exact_length' => 'Informe um CNPJ válido com 14 dígitos.',
                ],
            ],
            'razao_social' => [
                'label' => 'Razão Social',
                'rules' => 'required|min_length[2]|max_length[180]',
            ],
            'nome_fantasia' => [
                'label' => 'Nome Fantasia',
                'rules' => 'permit_empty|max_length[180]',
            ],
            'inscricao_estadual' => [
                'label' => 'Inscrição Estadual',
                'rules' => 'permit_empty|max_length[30]',
            ],
            'inscricao_municipal' => [
                'label' => 'Inscrição Municipal',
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
            'email_principal' => [
                'label' => 'E-mail Principal',
                'rules' => 'permit_empty|valid_email|max_length[150]',
            ],
            'telefone_principal' => [
                'label' => 'Telefone Principal',
                'rules' => 'permit_empty|max_length[20]',
            ],
            'whatsapp' => [
                'label' => 'WhatsApp',
                'rules' => 'permit_empty|max_length[20]',
            ],
            'site' => [
                'label' => 'Site',
                'rules' => 'permit_empty|valid_url_strict|max_length[255]',
            ],
            'status' => [
                'label' => 'Status',
                'rules' => "required|in_list[{$statusList}]",
            ],
            'observacoes' => [
                'label' => 'Observações',
                'rules' => 'permit_empty|max_length[5000]',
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

    /**
     * @return array<string, array<string, mixed>>
     */
    private function logoValidationRules(): array
    {
        return [
            'logo' => [
                'label' => 'Logo do Cliente',
                'rules' => 'permit_empty|is_image[logo]|mime_in[logo,image/png,image/jpeg,image/webp,image/svg+xml]|max_size[logo,2048]',
            ],
        ];
    }
}
