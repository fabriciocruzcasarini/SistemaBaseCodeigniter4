<?php

declare(strict_types=1);

namespace Modules\Comercial\Controllers;

use App\Controllers\BaseController;
use Modules\Comercial\Entities\Aditivo;
use Modules\Comercial\Services\AditivoService;
use Modules\Comercial\Services\ClienteService;
use Modules\Comercial\Services\ContratoService;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Psr\Log\LoggerInterface;

/**
 * Controller responsável pelo CRUD de termos aditivos vinculados a contratos de clientes.
 */
class AditivoController extends BaseController
{
    private AditivoService $aditivoService;
    private ContratoService $contratoService;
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

        $this->aditivoService  = new AditivoService();
        $this->contratoService = new ContratoService();
        $this->clienteService  = new ClienteService();
    }

    /**
     * Exibe o formulário de cadastro de um novo termo aditivo para o contrato.
     *
     * @param int $clienteId  ID do cliente.
     * @param int $contratoId ID do contrato.
     */
    public function new(int $clienteId, int $contratoId): string|RedirectResponse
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

        return view('Modules\Comercial\Views\contratos\aditivos\create', [
            'title'       => 'Novo Aditivo — Contrato ' . $contrato->numero_contrato,
            'cliente'     => $cliente,
            'contrato'    => $contrato,
            'tipoOptions' => Aditivo::TIPOS,
        ]);
    }

    /**
     * Processa o cadastro de um novo termo aditivo e seus anexos.
     *
     * @param int $clienteId  ID do cliente.
     * @param int $contratoId ID do contrato.
     */
    public function create(int $clienteId, int $contratoId): RedirectResponse
    {
        $post = (array) $this->request->getPost();

        if (! $this->validateData($post, $this->validationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $this->aditivoService->create(
                $clienteId,
                $contratoId,
                $post,
                $this->extractUploadedAnexos()
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.clientes.contratos.show', $clienteId, $contratoId)))
            ->with('success', 'Termo aditivo cadastrado com sucesso.');
    }

    /**
     * Exibe o formulário de edição de um termo aditivo existente.
     *
     * @param int $clienteId  ID do cliente.
     * @param int $contratoId ID do contrato.
     * @param int $aditivoId  ID do aditivo.
     */
    public function edit(int $clienteId, int $contratoId, int $aditivoId): string|RedirectResponse
    {
        try {
            $cliente  = $this->clienteService->findForCurrentUser($clienteId);
            $contrato = $this->contratoService->findForCurrentUser($contratoId, $clienteId);
            $aditivo  = $this->aditivoService->findForCurrentUser($aditivoId, $contratoId, $clienteId);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.clientes.index')))
                ->with('error', $e->getMessage());
        }

        if ($cliente === null || $contrato === null || $aditivo === null) {
            return redirect()->to(site_url(route_to('admin.clientes.contratos.show', $clienteId, $contratoId)))
                ->with('error', 'Termo aditivo não encontrado.');
        }

        return view('Modules\Comercial\Views\contratos\aditivos\edit', [
            'title'       => 'Editar Aditivo ' . $aditivo->numero_aditivo,
            'cliente'     => $cliente,
            'contrato'    => $contrato,
            'aditivo'     => $aditivo,
            'tipoOptions' => Aditivo::TIPOS,
        ]);
    }

    /**
     * Atualiza um termo aditivo existente e persiste eventuais novos anexos.
     *
     * @param int $clienteId  ID do cliente.
     * @param int $contratoId ID do contrato.
     * @param int $aditivoId  ID do aditivo.
     */
    public function update(int $clienteId, int $contratoId, int $aditivoId): RedirectResponse
    {
        $post = (array) $this->request->getPost();

        if (! $this->validateData($post, $this->validationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $this->aditivoService->update(
                $clienteId,
                $contratoId,
                $aditivoId,
                $post,
                $this->extractUploadedAnexos()
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.clientes.contratos.show', $clienteId, $contratoId)))
            ->with('success', 'Termo aditivo atualizado com sucesso.');
    }

    /**
     * Exclui logicamente (soft delete) um termo aditivo.
     *
     * @param int $clienteId  ID do cliente.
     * @param int $contratoId ID do contrato.
     * @param int $aditivoId  ID do aditivo.
     */
    public function delete(int $clienteId, int $contratoId, int $aditivoId): RedirectResponse
    {
        try {
            $this->aditivoService->delete($clienteId, $contratoId, $aditivoId);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.clientes.contratos.show', $clienteId, $contratoId)))
                ->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.clientes.contratos.show', $clienteId, $contratoId)))
            ->with('success', 'Termo aditivo excluído com sucesso.');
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
     * Retorna as regras de validação para criação e edição de termos aditivos.
     *
     * @return array<string, array<string, mixed>>
     */
    private function validationRules(): array
    {
        $tipoList = implode(',', array_keys(Aditivo::TIPOS));

        return [
            'numero_aditivo' => [
                'label' => 'Número do Aditivo',
                'rules' => 'required|max_length[60]',
            ],
            'tipo' => [
                'label' => 'Tipo do Aditivo',
                'rules' => "required|in_list[{$tipoList}]",
            ],
            'descricao' => [
                'label' => 'Descrição',
                'rules' => 'required|min_length[3]|max_length[5000]',
            ],
            'data_assinatura' => [
                'label' => 'Data de Assinatura',
                'rules' => 'permit_empty|valid_date[Y-m-d]',
            ],
            'nova_data_fim' => [
                'label' => 'Nova Data de Término',
                'rules' => 'permit_empty|valid_date[Y-m-d]',
            ],
            'valor_mensal' => [
                'label' => 'Valor Mensal do Aditivo',
                'rules' => 'permit_empty|max_length[30]',
            ],
            'valor_global' => [
                'label' => 'Valor Global do Aditivo',
                'rules' => 'permit_empty|max_length[30]',
            ],
        ];
    }
}
