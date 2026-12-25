<?php

declare(strict_types=1);

namespace Modules\Comercial\Controllers;

use App\Controllers\BaseController;
use Modules\Comercial\Entities\Contato;
use Modules\Comercial\Services\ClienteService;
use Modules\Comercial\Services\ContatoService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Psr\Log\LoggerInterface;

/**
 * Controller responsável pelo gerenciamento dos contatos vinculados a um cliente,
 * incluindo upload de avatar e definição de contato principal.
 */
class ContatoController extends BaseController
{
    private ContatoService $contatoService;
    private ClienteService $clienteService;

    /**
     * Inicializa os serviços utilizados pelo controller.
     */
    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger
    ): void {
        parent::initController($request, $response, $logger);

        $this->contatoService = new ContatoService();
        $this->clienteService = new ClienteService();
    }

    /**
     * Exibe o formulário de cadastro de um novo contato para o cliente.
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

        return view('Modules\Comercial\Views\contatos\create', [
            'title'       => 'Novo Contato — ' . $cliente->getNomeExibicao(),
            'cliente'     => $cliente,
            'tipoOptions' => Contato::TIPOS,
        ]);
    }

    /**
     * Processa o cadastro de um novo contato e o upload opcional do avatar.
     *
     * @param int $clienteId ID do cliente.
     */
    public function create(int $clienteId): RedirectResponse
    {
        $post = (array) $this->request->getPost();

        if (! $this->validateData($post, $this->validationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (! $this->validate($this->avatarValidationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $this->contatoService->create(
                $clienteId,
                $post,
                $this->request->getFile('avatar')
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.clientes.show', $clienteId)) . '#hub-contatos')
            ->with('success', 'Contato cadastrado com sucesso.');
    }

    /**
     * Exibe o formulário de edição de um contato existente.
     *
     * @param int $clienteId ID do cliente.
     * @param int $contatoId ID do contato.
     */
    public function edit(int $clienteId, int $contatoId): string|RedirectResponse
    {
        try {
            $cliente = $this->clienteService->findForCurrentUser($clienteId);
            $contato = $this->contatoService->findForCurrentUser($contatoId, $clienteId);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.clientes.index')))
                ->with('error', $e->getMessage());
        }

        if ($cliente === null) {
            return redirect()->to(site_url(route_to('admin.clientes.index')))
                ->with('error', 'Cliente não encontrado ou está na lixeira.');
        }

        if ($contato === null) {
            return redirect()->to(site_url(route_to('admin.clientes.show', $clienteId)) . '#hub-contatos')
                ->with('error', 'Contato não encontrado.');
        }

        return view('Modules\Comercial\Views\contatos\edit', [
            'title'       => 'Editar Contato — ' . $contato->nome,
            'cliente'     => $cliente,
            'contato'     => $contato,
            'tipoOptions' => Contato::TIPOS,
        ]);
    }

    /**
     * Atualiza os dados de um contato existente e gerencia substituição ou remoção do avatar.
     *
     * @param int $clienteId ID do cliente.
     * @param int $contatoId ID do contato.
     */
    public function update(int $clienteId, int $contatoId): RedirectResponse
    {
        $post = (array) $this->request->getPost();

        if (! $this->validateData($post, $this->validationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (! $this->validate($this->avatarValidationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $removeAvatar = (bool) $this->request->getPost('remove_avatar');

        try {
            $this->contatoService->update(
                $contatoId,
                $clienteId,
                $post,
                $this->request->getFile('avatar'),
                $removeAvatar
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.clientes.show', $clienteId)) . '#hub-contatos')
            ->with('success', 'Contato atualizado com sucesso.');
    }

    /**
     * Define o contato informado como principal do cliente em um único clique.
     *
     * @param int $clienteId ID do cliente.
     * @param int $contatoId ID do contato.
     */
    public function setPrincipal(int $clienteId, int $contatoId): RedirectResponse
    {
        try {
            $this->contatoService->setPrincipal($contatoId, $clienteId);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.clientes.show', $clienteId)) . '#hub-contatos')
                ->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.clientes.show', $clienteId)) . '#hub-contatos')
            ->with('success', 'Contato principal atualizado com sucesso.');
    }

    /**
     * Exclui logicamente (soft delete) um contato do cliente.
     *
     * @param int $clienteId ID do cliente.
     * @param int $contatoId ID do contato.
     */
    public function delete(int $clienteId, int $contatoId): RedirectResponse
    {
        try {
            $this->contatoService->delete($contatoId, $clienteId);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.clientes.show', $clienteId)) . '#hub-contatos')
                ->with('error', $e->getMessage());
        }

        return redirect()->to(site_url(route_to('admin.clientes.show', $clienteId)) . '#hub-contatos')
            ->with('success', 'Contato excluído com sucesso.');
    }

    /**
     * Retorna as regras de validação para criação e edição de contatos.
     *
     * @return array<string, array<string, mixed>>
     */
    private function validationRules(): array
    {
        $tipoList = implode(',', array_keys(Contato::TIPOS));

        return [
            'nome' => [
                'label' => 'Nome do Contato',
                'rules' => 'required|min_length[2]|max_length[150]',
            ],
            'cargo' => [
                'label' => 'Cargo',
                'rules' => 'permit_empty|max_length[100]',
            ],
            'departamento' => [
                'label' => 'Departamento',
                'rules' => 'permit_empty|max_length[100]',
            ],
            'tipo' => [
                'label' => 'Tipo de Contato',
                'rules' => "required|in_list[{$tipoList}]",
            ],
            'email' => [
                'label' => 'E-mail',
                'rules' => 'permit_empty|valid_email|max_length[150]',
            ],
            'telefone' => [
                'label' => 'Telefone',
                'rules' => 'permit_empty|max_length[20]',
            ],
            'celular' => [
                'label' => 'Celular',
                'rules' => 'permit_empty|max_length[20]',
            ],
            'whatsapp' => [
                'label' => 'WhatsApp',
                'rules' => 'permit_empty|max_length[20]',
            ],
            'ramal' => [
                'label' => 'Ramal',
                'rules' => 'permit_empty|max_length[15]',
            ],
            'observacoes' => [
                'label' => 'Observações',
                'rules' => 'permit_empty|max_length[5000]',
            ],
        ];
    }

    /**
     * Retorna as regras de validação do arquivo de avatar do contato.
     *
     * @return array<string, array<string, mixed>>
     */
    private function avatarValidationRules(): array
    {
        return [
            'avatar' => [
                'label' => 'Avatar do Contato',
                'rules' => 'permit_empty|is_image[avatar]|mime_in[avatar,image/png,image/jpeg,image/webp]|max_size[avatar,2048]',
            ],
        ];
    }
}
