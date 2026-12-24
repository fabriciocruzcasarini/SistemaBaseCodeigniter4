<?php

declare(strict_types=1);

namespace Modules\Cliente\Controllers;

use App\Controllers\BaseController;
use Modules\Cliente\Entities\Contrato;
use Modules\Cliente\Services\ClienteService;
use Modules\Cliente\Services\ContratoAnexoService;
use Modules\Cliente\Services\ContratoService;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Psr\Log\LoggerInterface;

/**
 * Controller responsável pelo gerenciamento de contratos de clientes
 * e pelo controle de upload, visualização/download e exclusão de anexos.
 */
class ContratoController extends BaseController
{
    private ContratoService $contratoService;
    private ContratoAnexoService $anexoService;
    private ClienteService $clienteService;

    /**
     * Inicializa as dependências de serviço do controller.
     */
    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger
    ): void {
        parent::initController($request, $response, $logger);

        $this->contratoService = new ContratoService();
        $this->anexoService    = new ContratoAnexoService();
        $this->clienteService  = new ClienteService();
    }

    /**
     * Exibe os detalhes completos do contrato, KPIs consolidados, anexos e termos aditivos.
     *
     * @param int $clienteId  ID do cliente.
     * @param int $contratoId ID do contrato.
     */
    public function show(int $clienteId, int $contratoId): string|RedirectResponse
    {
        try {
            $cliente  = $this->clienteService->findForCurrentUser($clienteId, true);
            $detalhes = $this->contratoService->getDetalhesCompletos($contratoId, $clienteId);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.clientes.index')))
                ->with('error', $e->getMessage());
        }

        if ($cliente === null || $detalhes === null) {
            return redirect()->to(site_url(route_to('admin.clientes.show', $clienteId)))
                ->with('error', 'Contrato não encontrado.');
        }

        return view('Modules\Cliente\Views\contratos\show', [
            'title'            => 'Contrato ' . $detalhes['contrato']->numero_contrato,
            'cliente'          => $cliente,
            'contrato'         => $detalhes['contrato'],
            'aditivos'         => $detalhes['aditivos'],
            'anexosContrato'   => $detalhes['anexos_contrato'],
            'anexosPorAditivo' => $detalhes['anexos_por_aditivo'],
            'resumo'           => $detalhes['resumo'],
        ]);
    }

    /**
     * Exibe o formulário de cadastro de um novo contrato para o cliente.
     *
     * @param int $clienteId ID do cliente.
     */
    public function new(int $clienteId): string|RedirectResponse
    {
        try {
            $cliente = $this->clienteService->findForCurrentUser($clienteId);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.clientes.index')))
                ->with('error', $e->getMessage());
        }

        if ($cliente === null) {
            return redirect()->to(site_url(route_to('admin.clientes.index')))
                ->with('error', 'Cliente não encontrado ou está na lixeira.');
        }

        return view('Modules\Cliente\Views\contratos\create', [
            'title'         => 'Novo Contrato — ' . $cliente->getNomeExibicao(),
            'cliente'       => $cliente,
            'statusOptions' => Contrato::STATUS_LABELS,
        ]);
    }

    /**
     * Processa o cadastro de um novo contrato e o upload dos anexos enviados.
     *
     * @param int $clienteId ID do cliente.
     */
    public function create(int $clienteId): RedirectResponse
    {
        $post = (array) $this->request->getPost();

        if (! $this->validateData($post, $this->validationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $contrato = $this->contratoService->create(
                $clienteId,
                $post,
                $this->extractUploadedAnexos()
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.clientes.contratos.show', $clienteId, $contrato->id)))
            ->with('success', 'Contrato cadastrado com sucesso.');
    }

    /**
     * Exibe o formulário de edição de um contrato existente.
     *
     * @param int $clienteId  ID do cliente.
     * @param int $contratoId ID do contrato.
     */
    public function edit(int $clienteId, int $contratoId): string|RedirectResponse
    {
        try {
            $cliente  = $this->clienteService->findForCurrentUser($clienteId);
            $contrato = $this->contratoService->findForCurrentUser($contratoId, $clienteId);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.clientes.index')))
                ->with('error', $e->getMessage());
        }

        if ($cliente === null || $contrato === null) {
            return redirect()->to(site_url(route_to('admin.clientes.show', $clienteId)))
                ->with('error', 'Contrato não encontrado.');
        }

        return view('Modules\Cliente\Views\contratos\edit', [
            'title'         => 'Editar Contrato ' . $contrato->numero_contrato,
            'cliente'       => $cliente,
            'contrato'      => $contrato,
            'statusOptions' => Contrato::STATUS_LABELS,
        ]);
    }

    /**
     * Atualiza os dados de um contrato existente e persiste eventuais novos anexos.
     *
     * @param int $clienteId  ID do cliente.
     * @param int $contratoId ID do contrato.
     */
    public function update(int $clienteId, int $contratoId): RedirectResponse
    {
        $post = (array) $this->request->getPost();

        if (! $this->validateData($post, $this->validationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $this->contratoService->update(
                $contratoId,
                $clienteId,
                $post,
                $this->extractUploadedAnexos()
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.clientes.contratos.show', $clienteId, $contratoId)))
            ->with('success', 'Contrato atualizado com sucesso.');
    }

    /**
     * Exclui logicamente (soft delete) um contrato.
     *
     * @param int $clienteId  ID do cliente.
     * @param int $contratoId ID do contrato.
     */
    public function delete(int $clienteId, int $contratoId): RedirectResponse
    {
        try {
            $this->contratoService->delete($contratoId, $clienteId);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.clientes.show', $clienteId)))
                ->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.clientes.show', $clienteId)) . '#hub-contratos')
            ->with('success', 'Contrato excluído com sucesso.');
    }

    /**
     * Realiza o upload adicional (individual ou múltiplo) de anexos para o contrato ou um aditivo específico.
     *
     * @param int $clienteId  ID do cliente.
     * @param int $contratoId ID do contrato.
     */
    public function uploadAnexos(int $clienteId, int $contratoId): RedirectResponse
    {
        try {
            $contrato = $this->contratoService->findForCurrentUser($contratoId, $clienteId);

            if ($contrato === null) {
                throw new DomainException('Contrato não encontrado.');
            }

            $files = $this->extractUploadedAnexos();

            if ($files === []) {
                throw new DomainException('Selecione ao menos um arquivo para enviar.');
            }

            $aditivoPost = $this->request->getPost('aditivo_id');
            $aditivoId   = is_numeric($aditivoPost) && (int) $aditivoPost > 0 ? (int) $aditivoPost : null;
            $titulo      = $this->request->getPost('titulo');

            $salvos = $this->anexoService->uploadMultiple(
                $contrato,
                $files,
                $aditivoId,
                is_string($titulo) ? $titulo : null
            );

            $qtd = count($salvos);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.clientes.contratos.show', $clienteId, $contratoId)))
                ->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.clientes.contratos.show', $clienteId, $contratoId)))
            ->with('success', "{$qtd} arquivo(s) anexado(s) com sucesso.");
    }

    /**
     * Entrega o arquivo de forma segura (download ou visualização inline para PDF/imagem).
     *
     * @param int $clienteId  ID do cliente.
     * @param int $contratoId ID do contrato.
     * @param int $anexoId    ID do anexo.
     */
    public function downloadAnexo(int $clienteId, int $contratoId, int $anexoId): ResponseInterface|DownloadResponse|RedirectResponse
    {
        try {
            $contrato = $this->contratoService->findForCurrentUser($contratoId, $clienteId);

            if ($contrato === null) {
                throw new DomainException('Contrato não encontrado.');
            }

            $anexo = $this->anexoService->findForCurrentUser($anexoId, $contratoId);

            if ($anexo === null) {
                throw new DomainException('Anexo não encontrado.');
            }

            $fullPath = $this->anexoService->getAbsolutePath($anexo);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.clientes.contratos.show', $clienteId, $contratoId)))
                ->with('error', $e->getMessage());
        }

        $inline = $this->request->getGet('inline') === '1' && $anexo->isVisualizavelNoNavegador();

        if ($inline) {
            $content = file_get_contents($fullPath);

            return $this->response
                ->setHeader('Content-Type', (string) $anexo->arquivo_mime)
                ->setHeader('Content-Disposition', 'inline; filename="' . addslashes((string) $anexo->arquivo_nome_original) . '"')
                ->setBody($content === false ? '' : $content);
        }

        return $this->response
            ->download($fullPath, null)
            ->setFileName((string) $anexo->arquivo_nome_original);
    }

    /**
     * Exclui logicamente (soft delete) um anexo do contrato ou aditivo.
     *
     * @param int $clienteId  ID do cliente.
     * @param int $contratoId ID do contrato.
     * @param int $anexoId    ID do anexo.
     */
    public function deleteAnexo(int $clienteId, int $contratoId, int $anexoId): RedirectResponse
    {
        try {
            $contrato = $this->contratoService->findForCurrentUser($contratoId, $clienteId);

            if ($contrato === null) {
                throw new DomainException('Contrato não encontrado.');
            }

            $this->anexoService->delete($anexoId, $contratoId);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.clientes.contratos.show', $clienteId, $contratoId)))
                ->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.clientes.contratos.show', $clienteId, $contratoId)))
            ->with('success', 'Anexo removido com sucesso.');
    }

    /**
     * Extrai e normaliza a lista de arquivos enviados no campo `anexos[]`.
     *
     * @return list<UploadedFile>
     */
    private function extractUploadedAnexos(): array
    {
        $files = $this->request->getFileMultiple('anexos');

        if (! is_array($files)) {
            return [];
        }

        return array_values(array_filter(
            $files,
            static fn(mixed $f): bool => $f instanceof UploadedFile
        ));
    }

    /**
     * Retorna as regras de validação para criação e edição de contratos.
     *
     * @return array<string, array<string, mixed>>
     */
    private function validationRules(): array
    {
        $statusList = implode(',', array_keys(Contrato::STATUS_LABELS));

        return [
            'numero_contrato' => [
                'label' => 'Número do Contrato',
                'rules' => 'required|max_length[60]',
            ],
            'titulo' => [
                'label' => 'Título',
                'rules' => 'required|min_length[3]|max_length[180]',
            ],
            'objeto' => [
                'label' => 'Objeto do Contrato',
                'rules' => 'permit_empty|max_length[5000]',
            ],
            'data_assinatura' => [
                'label' => 'Data de Assinatura',
                'rules' => 'permit_empty|valid_date[Y-m-d]',
            ],
            'data_inicio' => [
                'label' => 'Data de Início',
                'rules' => 'required|valid_date[Y-m-d]',
            ],
            'data_fim' => [
                'label' => 'Data de Término',
                'rules' => 'permit_empty|valid_date[Y-m-d]',
            ],
            'valor_mensal' => [
                'label' => 'Valor Mensal',
                'rules' => 'permit_empty|max_length[30]',
            ],
            'valor_global' => [
                'label' => 'Valor Global',
                'rules' => 'permit_empty|max_length[30]',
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
    }
}
