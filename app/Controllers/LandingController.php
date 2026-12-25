<?php

declare(strict_types=1);

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\Shield\Authentication\Authenticators\Session;

/**
 * Controller público responsável pela Landing Page do sistema multi-empresa,
 * autenticação via dropdown (Shield) e formulário de solicitação de demonstração.
 */
final class LandingController extends BaseController
{
    /**
     * Exibe a Landing Page comercial/institucional do sistema.
     */
    public function index(): string
    {
        $system = $this->systemConfig();

        return view('landing/index', [
            'title'           => $system['name'] . ' — ' . $system['tagline'],
            'metaDescription' => $system['metaDescription'],
            'faviconUrl'      => $system['faviconUrl'],
            'system'          => $system,
            'modules'         => $this->systemModules(),
            'highlights'      => $this->architectureHighlights(),
            'workflowSteps'   => $this->workflowSteps(),
            'interestOptions' => $this->interestOptions(),
        ]);
    }

    /**
     * Autentica o usuário diretamente pelo dropdown da Área Restrita usando CodeIgniter Shield.
     */
    public function login(): RedirectResponse
    {
        if (! function_exists('auth')) {
            helper('auth');
        }

        if (auth()->loggedIn()) {
            return redirect()->to(site_url(route_to('admin.dashboard')));
        }

        $rules = [
            'email' => [
                'label' => 'E-mail',
                'rules' => 'required|valid_email|max_length[254]',
            ],
            'password' => [
                'label' => 'Senha',
                'rules' => 'required',
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()
                ->back()
                ->withInput()
                ->with('login_errors', $this->validator->getErrors());
        }

        $credentials = [
            'email'    => strtolower(trim((string) $this->request->getPost('email'))),
            'password' => (string) $this->request->getPost('password'),
        ];

        $remember = (bool) $this->request->getPost('remember');

        /** @var Session $authenticator */
        $authenticator = auth('session')->getAuthenticator();
        $result        = $authenticator->attempt($credentials);

        if (! $result->isOK()) {
            return redirect()
                ->back()
                ->withInput()
                ->with('login_error', $result->reason() ?: 'E-mail ou senha inválidos.');
        }

        if ($remember && (setting('Auth.sessionConfig')['allowRemembering'] ?? false)) {
            $authenticator->remember();
        }

        return redirect()->to(site_url(route_to('admin.dashboard')));
    }

    /**
     * Processa o formulário de solicitação de demonstração ou contato comercial.
     */
    public function contact(): RedirectResponse
    {
        $validInterests = implode(',', array_keys($this->interestOptions()));

        $rules = [
            'name' => [
                'label' => 'Nome',
                'rules' => 'required|min_length[3]|max_length[120]',
            ],
            'company' => [
                'label' => 'Empresa / Grupo',
                'rules' => 'required|min_length[2]|max_length[120]',
            ],
            'email' => [
                'label' => 'E-mail corporativo',
                'rules' => 'required|valid_email|max_length[150]',
            ],
            'phone' => [
                'label' => 'Telefone / WhatsApp',
                'rules' => 'required|min_length[8]|max_length[25]',
            ],
            'interest' => [
                'label' => 'Interesse principal',
                'rules' => "required|in_list[{$validInterests}]",
            ],
            'message' => [
                'label' => 'Detalhes da necessidade',
                'rules' => 'required|min_length[10]|max_length[1500]',
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()
                ->to(site_url('/#contato'))
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $payload = $this->validator->getValidated();

        log_message('info', 'Solicitação de demonstração recebida na Landing Page: {payload}', [
            'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);

        return redirect()
            ->to(site_url('/#contato'))
            ->with('success', 'Solicitação enviada com sucesso! Nossa equipe entrará em contato para agendar a demonstração.');
    }

    /**
     * Configurações comerciais e de identidade do sistema (podem ser definidas no .env).
     *
     * @return array<string, string>
     */
    private function systemConfig(): array
    {
        $whatsappDigits = preg_replace('/\D/', '', (string) env('app.systemWhatsapp', '')) ?? '';
        $whatsappUrl    = '';

        if ($whatsappDigits !== '') {
            $text        = rawurlencode('Olá! Gostaria de conhecer o sistema de gestão multi-empresa e agendar uma demonstração.');
            $whatsappUrl = "https://wa.me/{$whatsappDigits}?text={$text}";
        }

        return [
            'name'            => (string) env('app.systemName', 'SGE Modular'),
            'tagline'         => (string) env('app.systemTagline', 'Gestão Empresarial Multi-Empresa e Operacional'),
            'metaDescription' => (string) env(
                'app.systemDescription',
                'Plataforma multi-empresa modular para gestão de filiais, clientes, contratos, manutenção industrial, estoque por unidade e controle de acesso granular.'
            ),
            'faviconUrl'      => (string) env('app.systemFavicon', ''),
            'email'           => (string) env('app.systemEmail', 'contato@sgemodular.com.br'),
            'phone'           => (string) env('app.systemPhone', '(35) 99999-0000'),
            'whatsappUrl'     => $whatsappUrl,
            'hours'           => (string) env('app.systemHours', 'Segunda a Sexta, das 08h às 18h'),
            'region'          => (string) env('app.systemRegion', 'Atendimento em todo o Brasil'),
        ];
    }

    /**
     * Módulos nativos exibidos na vitrine da plataforma.
     *
     * @return list<array{icon: string, badge: string, title: string, description: string, items: list<string>}>
     */
    private function systemModules(): array
    {
        return [
            [
                'icon'        => 'bi-buildings-fill',
                'badge'       => 'Multi-Tenant',
                'title'       => 'Empresas e Unidades',
                'description' => 'Centralize holdings, matrizes, filiais e plantas industriais em uma única instância com isolamento completo de dados.',
                'items'       => [
                    'Cadastro de matriz, filiais, fábricas e CDs com CNPJ/IE próprios',
                    'Identidade visual individual (logos e cabeçalhos de relatórios)',
                    'Preenchimento de endereço integrado ao ViaCEP',
                ],
            ],
            [
                'icon'        => 'bi-briefcase-fill',
                'badge'       => 'Comercial',
                'title'       => 'Clientes, Contatos e Contratos',
                'description' => 'Hub completo do cliente PJ com gestão de interlocutores, vigências contratuais, aditivos e documentação.',
                'items'       => [
                    'Consolidação automática de valor e vigência com aditivos',
                    'Múltiplos anexos por contrato e aditivo com download seguro',
                    'Múltiplos contatos por cliente, contato principal e WhatsApp',
                ],
            ],
            [
                'icon'        => 'bi-wrench-adjustable-circle-fill',
                'badge'       => 'Industrial',
                'title'       => 'Manutenção e Ordens de Serviço',
                'description' => 'Controle o ciclo de vida das máquinas e acompanhe chamados corretivos e preventivos com rastreabilidade total.',
                'items'       => [
                    'Cadastro de máquinas e ativos vinculados por unidade física',
                    'Abertura de chamados (OS) com criticidade, status e linha do tempo',
                    'Painel de KPIs operacionais e impressão de OS em formato A4',
                ],
            ],
            [
                'icon'        => 'bi-box-seam-fill',
                'badge'       => 'Almoxarifado',
                'title'       => 'Estoque por Unidade e Kardex',
                'description' => 'Catálogo unificado de peças com saldos, alertas de reposição e movimentações controladas por planta ou filial.',
                'items'       => [
                    'Saldo independente por unidade e alertas de estoque mínimo',
                    'Baixa vinculada à OS e transferências entre unidades',
                    'Kardex imutável com controle transacional de entradas e saídas',
                ],
            ],
            [
                'icon'        => 'bi-shield-lock-fill',
                'badge'       => 'Governança',
                'title'       => 'Controle de Acesso (RBAC)',
                'description' => 'Defina exatamente o que cada colaborador pode visualizar, criar, editar ou aprovar dentro da própria empresa.',
                'items'       => [
                    'Usuários vinculados à empresa com proteção rigorosa contra IDOR',
                    'Matriz dinâmica de grupos e permissões granulares por módulo',
                    'Visão global para Super Admin com filtros consolidados',
                ],
            ],
            [
                'icon'        => 'bi-grid-1x2-fill',
                'badge'       => 'Escalabilidade',
                'title'       => 'Arquitetura Modular e Relatórios',
                'description' => 'Estrutura plug-and-play preparada para crescer junto com a operação sem engessar processos existentes.',
                'items'       => [
                    'Módulos independentes ativados conforme a maturidade da empresa',
                    'Relatórios gerenciais e imprimíveis com identidade da unidade',
                    'Auditoria de criação, edição e exclusão lógica (Soft Delete)',
                ],
            ],
        ];
    }

    /**
     * Pilares técnicos exibidos na faixa de destaque.
     *
     * @return list<array{icon: string, value: string, label: string}>
     */
    private function architectureHighlights(): array
    {
        return [
            [
                'icon'  => 'bi-diagram-3-fill',
                'value' => '100% Multi-Empresa',
                'label' => 'Isolamento lógico por tenant e operação por unidade física',
            ],
            [
                'icon'  => 'bi-key-fill',
                'value' => 'RBAC Granular',
                'label' => 'Permissões por recurso e ação configuráveis no painel',
            ],
            [
                'icon'  => 'bi-clock-history',
                'value' => 'Trilha de Auditoria',
                'label' => 'Registro de autoria, histórico de OS e Kardex auditável',
            ],
            [
                'icon'  => 'bi-puzzle-fill',
                'value' => 'Design Modular',
                'label' => 'Base preparada para plugar novos módulos sob demanda',
            ],
        ];
    }

    /**
     * Etapas de implantação da plataforma.
     *
     * @return list<array{step: string, title: string, description: string}>
     */
    private function workflowSteps(): array
    {
        return [
            [
                'step'        => '01',
                'title'       => 'Estruture Empresas e Unidades',
                'description' => 'Cadastre matriz, filiais e plantas industriais com seus dados fiscais, endereços e identidade visual para relatórios.',
            ],
            [
                'step'        => '02',
                'title'       => 'Configure Grupos e Permissões',
                'description' => 'Vincule cada usuário à sua empresa e atribua perfis de acesso granulares para equipes administrativas, comerciais e técnicas.',
            ],
            [
                'step'        => '03',
                'title'       => 'Opere com Visão Unificada',
                'description' => 'Gerencie clientes, contratos, ordens de serviço e estoques por unidade com indicadores em tempo real e relatórios prontos.',
            ],
        ];
    }

    /**
     * Opções do campo de interesse no formulário de contato.
     *
     * @return array<string, string>
     */
    private function interestOptions(): array
    {
        return [
            'demonstracao'       => 'Agendar Demonstração Completa',
            'multi_empresa'      => 'Gestão Multi-Empresa / Holding',
            'clientes_contratos' => 'Módulo de Clientes e Contratos',
            'manutencao_estoque' => 'Manutenção Industrial e Estoque',
            'implantacao'        => 'Implantação ou Módulo Sob Medida',
            'outro'              => 'Outro Assunto',
        ];
    }
}