<?php

declare(strict_types=1);

namespace App\Controllers;

use Modules\Empresa\Entities\Empresa;
use Modules\Empresa\Entities\EnderecoEmpresa;
use Modules\Empresa\Services\EmpresaService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

final class LandingController extends BaseController
{
    private EmpresaService $empresaService;

    public function __construct()
    {
        $this->empresaService = new EmpresaService();
    }

    /**
     * Landing Page da empresa marcada como principal.
     */
    public function index(): string
    {
        $profile = $this->empresaService->getCachedForLanding();

        return $this->renderLanding($profile);
    }

    /**
     * Landing Page de uma empresa específica via slug (/e/{slug}).
     */
    public function show(string $slug): string
    {
        $profile = $this->empresaService->getCachedForLanding($slug);

        if ($profile === null) {
            throw PageNotFoundException::forPageNotFound('Empresa não encontrada.');
        }

        return $this->renderLanding($profile);
    }

    public function contact(): RedirectResponse
    {
        $rules = [
            'name'    => 'required|min_length[3]|max_length[120]',
            'company' => 'permit_empty|max_length[120]',
            'phone'   => 'required|min_length[8]|max_length[25]',
            'service' => 'required|in_list[placas,pintura,ambos,dispositivos]',
            'message' => 'required|min_length[10]|max_length[1500]',
        ];

        if (! $this->validate($rules)) {
            return redirect()
                ->to(site_url('/#contato'))
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $payload = $this->validator->getValidated();

        log_message('info', 'Solicitação de orçamento recebida: {payload}', [
            'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);

        return redirect()
            ->to(site_url('/#contato'))
            ->with('success', 'Solicitação enviada com sucesso! Nossa equipe técnica entrará em contato em breve.');
    }

    /**
     * @param array{empresa: Empresa, unidades: list<EnderecoEmpresa>, unidade_principal: EnderecoEmpresa|null}|null $profile
     */
    private function renderLanding(?array $profile): string
    {
        $empresa          = $profile['empresa'] ?? null;
        $unidades         = $profile['unidades'] ?? [];
        $unidadePrincipal = $profile['unidade_principal'] ?? null;

        $nomeFantasia = $empresa?->nome_fantasia ?: 'ViaSinal';
        $slogan       = $empresa?->slogan ?: 'Sinalização Viária Horizontal e Vertical';

        $cidadeUf = ($unidadePrincipal !== null)
            ? sprintf('%s/%s', $unidadePrincipal->cidade, $unidadePrincipal->uf)
            : 'Minas Gerais e Região';

        $company = [
            'name'        => $nomeFantasia,
            'razaoSocial' => $empresa?->razao_social ?: $nomeFantasia,
            'cnpj'        => $empresa?->getCnpjFormatado() ?? '',
            'tagline'     => $slogan,
            'phone'       => $unidadePrincipal?->telefone ?: ($empresa?->telefone_principal ?: '(35) 99999-0000'),
            'whatsapp'    => $unidadePrincipal?->whatsapp ?: ($empresa?->whatsapp ?? ''),
            'whatsappUrl' => $empresa?->getWhatsappUrl('Olá! Vim pelo site e gostaria de solicitar um orçamento.'),
            'email'       => $unidadePrincipal?->email ?: ($empresa?->email_principal ?: 'contato@empresa.com.br'),
            'site'        => $empresa?->site ?? '',
            'city'        => $cidadeUf,
            'address'     => $unidadePrincipal?->getEnderecoCompleto() ?? '',
            'hours'       => $unidadePrincipal?->horario_funcionamento ?? '',
            'logoClara'   => $empresa?->getMediaUrl('logo_clara'),
            'logoEscura'  => $empresa?->getMediaUrl('logo_escura'),
            'favicon'     => $empresa?->getMediaUrl('favicon'),
            'sobre'       => $empresa?->sobre ?? '',
            'missao'      => $empresa?->missao ?? '',
            'visao'       => $empresa?->visao ?? '',
            'valores'     => $empresa?->valores ?? '',
            'redes'       => is_array($empresa?->redes_sociais) ? $empresa->redes_sociais : [],
        ];

        $metaDescription = $empresa?->meta_description
            ?: 'Empresa especializada em sinalização viária vertical (placas) e horizontal (pintura viária) conforme normas ABNT e CONTRAN.';

        return view('landing/index', [
            'title'            => $company['name'] . ' — ' . $company['tagline'],
            'metaDescription'  => $metaDescription,
            'faviconUrl'       => $company['favicon'],
            'company'          => $company,
            'empresa'          => $empresa,
            'unidades'         => $unidades,
            'unidadePrincipal' => $unidadePrincipal,
            'services'         => $this->defaultServices(),
        ]);
    }

    /**
     * @return list<array{icon: string, title: string, description: string, items: list<string>}>
     */
    private function defaultServices(): array
    {
        return [
            [
                'icon'        => 'bi-sign-stop-fill',
                'title'       => 'Sinalização Vertical (Placas)',
                'description' => 'Fabricação e implantação de placas de regulamentação, advertência, indicação e obras em aço galvanizado ou ACM com películas refletivas de alta durabilidade.',
                'items'       => [
                    'Películas Grau Técnico, Alta Intensidade e Diamante',
                    'Suportes metálicos galvanizados a fogo e semipórticos',
                    'Atendimento integral às normas ABNT e CONTRAN',
                ],
            ],
            [
                'icon'        => 'bi-distribute-vertical',
                'title'       => 'Sinalização Horizontal (Pintura Viária)',
                'description' => 'Demarcação de rodovias, vias urbanas, pátios logísticos e estacionamentos com equipamentos de alta precisão e excelente retrorrefletância noturna.',
                'items'       => [
                    'Tinta acrílica à base de solvente ou água com microesferas',
                    'Termoplástico por aspersão ou extrusão',
                    'Faixas de pedestres, legendas, setas e vagas PCD/Idoso',
                ],
            ],
            [
                'icon'        => 'bi-cone-striped',
                'title'       => 'Dispositivos Auxiliares e Conservação',
                'description' => 'Complementação e manutenção preventiva para ampliar a segurança viária em trechos críticos, condomínios e áreas industriais.',
                'items'       => [
                    'Instalação de tachas, tachões e segrega-faixas',
                    'Balizadores refletivos e redutores de velocidade',
                    'Revitalização completa de sinalização existente',
                ],
            ],
        ];
    }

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

        /** @var \CodeIgniter\Shield\Authentication\Authenticators\Session $authenticator */
        $authenticator = auth('session')->getAuthenticator();
        $result        = $authenticator->attempt($credentials);

        if (! $result->isOK()) {
            return redirect()
                ->back()
                ->withInput()
                ->with('login_error', $result->reason() ?: 'E-mail ou senha inválidos.');
        }

        if ($remember && setting('Auth.sessionConfig')['allowRemembering']) {
            $authenticator->remember();
        }

        return redirect()->to(site_url(route_to('admin.dashboard')));
    }
}
