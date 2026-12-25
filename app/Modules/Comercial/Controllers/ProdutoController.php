<?php

declare(strict_types=1);

namespace Modules\Comercial\Controllers;

use App\Controllers\BaseController;
use App\Services\Company\TenantService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Modules\Comercial\Entities\Produto;
use Modules\Comercial\Services\ProdutoService;
use Modules\Empresa\Services\EmpresaService;
use Psr\Log\LoggerInterface;

/**
 * Controller responsável pelo CRUD do catálogo comercial de produtos e serviços.
 */
class ProdutoController extends BaseController
{
    private ProdutoService $produtoService;
    private EmpresaService $empresaService;
    private TenantService $tenantService;

    /**
     * Inicializa as dependências do controller.
     */
    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger
    ): void {
        parent::initController($request, $response, $logger);

        $this->produtoService = new ProdutoService();
        $this->empresaService = new EmpresaService();
        $this->tenantService  = new TenantService();
    }

    /**
     * Lista os produtos e serviços cadastrados com filtros e paginação.
     */
    public function index(): string
    {
        $search        = $this->request->getGet('q');
        $tipo          = $this->request->getGet('tipo');
        $categoria     = $this->request->getGet('categoria');
        $ativo         = $this->request->getGet('ativo');
        $empresaFilter = $this->request->getGet('empresa_id');

        $empresaId = is_numeric($empresaFilter) ? (int) $empresaFilter : null;

        $result = $this->produtoService->paginate([
            'q'          => is_string($search) ? $search : null,
            'tipo'       => is_string($tipo) ? $tipo : null,
            'categoria'  => is_string($categoria) ? $categoria : null,
            'ativo'      => is_string($ativo) ? $ativo : null,
            'empresa_id' => $empresaId,
        ]);

        return view('Modules\Comercial\Views\produtos\index', [
            'title'           => 'Produtos e Serviços',
            'produtos'        => $result['produtos'],
            'pager'           => $result['pager'],
            'empresas'        => $this->empresaService->listForSelect(),
            'categorias'      => $this->produtoService->listCategoriasForCurrentUser($empresaId),
            'tiposOptions'    => Produto::TIPOS,
            'search'          => is_string($search) ? $search : '',
            'tipoFilter'      => is_string($tipo) ? $tipo : '',
            'categoriaFilter' => is_string($categoria) ? $categoria : '',
            'ativoFilter'     => is_string($ativo) ? $ativo : '',
            'empresaFilter'   => $empresaId,
            'isGlobalAdmin'   => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    /**
     * Exibe a ficha detalhada de um produto ou serviço.
     */
    public function show(int $id): string|RedirectResponse
    {
        try {
            $produto = $this->produtoService->findForCurrentUser($id);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.produtos.index')))
                ->with('error', $e->getMessage());
        }

        if ($produto === null) {
            return redirect()->to(site_url(route_to('admin.produtos.index')))
                ->with('error', 'Produto não encontrado.');
        }

        return view('Modules\Comercial\Views\produtos\show', [
            'title'         => $produto->nome,
            'produto'       => $produto,
            'isGlobalAdmin' => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    /**
     * Exibe o formulário de cadastro de novo produto ou serviço.
     */
    public function new(): string
    {
        $selectedEmpresaId = $this->request->getGet('empresa_id');
        $resolvedEmpresaId = is_numeric($selectedEmpresaId)
            ? (int) $selectedEmpresaId
            : $this->tenantService->currentEmpresaId();

        return view('Modules\Comercial\Views\produtos\create', [
            'title'             => 'Novo Produto / Serviço',
            'empresas'          => $this->empresaService->listForSelect(),
            'categorias'        => $this->produtoService->listCategoriasForCurrentUser($resolvedEmpresaId),
            'tiposOptions'      => Produto::TIPOS,
            'unidadesOptions'   => Produto::UNIDADES_MEDIDA,
            'selectedEmpresaId' => $resolvedEmpresaId,
            'isGlobalAdmin'     => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    /**
     * Valida e persiste um novo produto ou serviço.
     */
    public function create(): RedirectResponse
    {
        $post = $this->sanitizedPost();

        if (! $this->validateData($post, $this->validationRules(true))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (! $this->validate($this->imageValidationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $produto = $this->produtoService->create(
                $post,
                $this->request->getFile('imagem')
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.produtos.show', $produto->id)))
            ->with('success', 'Produto cadastrado com sucesso.');
    }

    /**
     * Exibe o formulário de edição de um produto ou serviço existente.
     */
    public function edit(int $id): string|RedirectResponse
    {
        try {
            $produto = $this->produtoService->findForCurrentUser($id);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.produtos.index')))
                ->with('error', $e->getMessage());
        }

        if ($produto === null) {
            return redirect()->to(site_url(route_to('admin.produtos.index')))
                ->with('error', 'Produto não encontrado.');
        }

        return view('Modules\Comercial\Views\produtos\edit', [
            'title'           => 'Editar Produto / Serviço',
            'produto'         => $produto,
            'empresas'        => $this->empresaService->listForSelect(),
            'categorias'      => $this->produtoService->listCategoriasForCurrentUser($produto->empresa_id),
            'tiposOptions'    => Produto::TIPOS,
            'unidadesOptions' => Produto::UNIDADES_MEDIDA,
            'isGlobalAdmin'   => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    /**
     * Valida e atualiza os dados de um produto ou serviço existente.
     */
    public function update(int $id): RedirectResponse
    {
        $post = $this->sanitizedPost();

        if (! $this->validateData($post, $this->validationRules(false))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (! $this->validate($this->imageValidationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $removeImagem = (bool) $this->request->getPost('remove_imagem');

        try {
            $this->produtoService->update(
                $id,
                $post,
                $this->request->getFile('imagem'),
                $removeImagem
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.produtos.show', $id)))
            ->with('success', 'Produto atualizado com sucesso.');
    }

    /**
     * Exclui logicamente (soft delete) um produto ou serviço.
     */
    public function delete(int $id): RedirectResponse
    {
        try {
            $this->produtoService->delete($id);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.produtos.index')))
                ->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.produtos.index')))
            ->with('success', 'Produto excluído com sucesso.');
    }

    /**
     * Higieniza campos numéricos, código e NCM antes da execução das regras de validação.
     *
     * @return array<string, mixed>
     */
    private function sanitizedPost(): array
    {
        $post = (array) $this->request->getPost();

        if (isset($post['codigo']) && is_string($post['codigo'])) {
            $post['codigo'] = strtoupper(trim($post['codigo']));
        }

        if (isset($post['ncm']) && is_string($post['ncm'])) {
            $post['ncm'] = preg_replace('/\D/', '', $post['ncm']) ?? '';
        }

        foreach (['preco_custo', 'preco_venda'] as $moneyField) {
            if (isset($post[$moneyField]) && is_string($post[$moneyField])) {
                $post[$moneyField] = $this->normalizeMoneyString($post[$moneyField]);
            }
        }

        $post['ativo'] = isset($post['ativo']) && (string) $post['ativo'] === '1' ? '1' : '0';

        return $post;
    }

    /**
     * Normaliza strings monetárias brasileiras ('1.250,50') para decimal padrão ('1250.50').
     */
    private function normalizeMoneyString(string $value): string
    {
        $raw = trim($value);

        if ($raw === '') {
            return '';
        }

        $clean = preg_replace('/[^\d,.\-]/', '', $raw) ?? '';

        if ($clean === '') {
            return '';
        }

        if (str_contains($clean, ',')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        }

        return $clean;
    }

    /**
     * Define as regras de validação dos campos do formulário de produto.
     *
     * @return array<string, array<string, mixed>>
     */
    private function validationRules(bool $requireEmpresaForAdmin = true): array
    {
        $tiposList    = implode(',', array_keys(Produto::TIPOS));
        $unidadesList = implode(',', array_keys(Produto::UNIDADES_MEDIDA));

        $rules = [
            'codigo' => [
                'label' => 'Código',
                'rules' => 'required|min_length[1]|max_length[60]',
            ],
            'nome' => [
                'label' => 'Nome',
                'rules' => 'required|min_length[2]|max_length[180]',
            ],
            'tipo' => [
                'label' => 'Tipo',
                'rules' => "required|in_list[{$tiposList}]",
            ],
            'categoria' => [
                'label' => 'Categoria',
                'rules' => 'permit_empty|max_length[100]',
            ],
            'descricao' => [
                'label' => 'Descrição',
                'rules' => 'permit_empty|max_length[5000]',
            ],
            'unidade_medida' => [
                'label' => 'Unidade de Medida',
                'rules' => "required|in_list[{$unidadesList}]",
            ],
            'preco_custo' => [
                'label' => 'Preço de Custo',
                'rules' => 'permit_empty|decimal|greater_than_equal_to[0]',
            ],
            'preco_venda' => [
                'label' => 'Preço de Venda',
                'rules' => 'required|decimal|greater_than_equal_to[0]',
            ],
            'ncm' => [
                'label'  => 'NCM',
                'rules'  => 'permit_empty|exact_length[8]|numeric',
                'errors' => [
                    'exact_length' => 'O NCM deve conter exatamente 8 dígitos numéricos.',
                ],
            ],
            'codigo_servico' => [
                'label' => 'Código do Serviço',
                'rules' => 'permit_empty|max_length[20]',
            ],
            'ativo' => [
                'label' => 'Status',
                'rules' => 'in_list[0,1]',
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
     * Define as regras de validação da imagem opcional do produto.
     *
     * @return array<string, array<string, mixed>>
     */
    private function imageValidationRules(): array
    {
        return [
            'imagem' => [
                'label' => 'Imagem do Produto',
                'rules' => 'permit_empty|is_image[imagem]|mime_in[imagem,image/png,image/jpeg,image/webp]|max_size[imagem,2048]',
            ],
        ];
    }
}