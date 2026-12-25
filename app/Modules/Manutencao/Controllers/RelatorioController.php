<?php

declare(strict_types=1);

namespace Modules\Manutencao\Controllers;

use App\Controllers\BaseController;
use App\Services\Company\TenantService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use Modules\Empresa\Services\EmpresaService;
use Modules\Manutencao\Services\MaquinaService;
use Modules\Manutencao\Services\RelatorioManutencaoService;
use Psr\Log\LoggerInterface;

/**
 * Controller administrativo para o Painel de Indicadores e Relatórios Imprimíveis de Manutenção.
 */
class RelatorioController extends BaseController
{
    private RelatorioManutencaoService $relatorioService;
    private MaquinaService $maquinaService;
    private EmpresaService $empresaService;
    private TenantService $tenantService;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger
    ): void {
        parent::initController($request, $response, $logger);

        $this->relatorioService = new RelatorioManutencaoService();
        $this->maquinaService   = new MaquinaService();
        $this->empresaService   = new EmpresaService();
        $this->tenantService    = new TenantService();
    }

    /**
     * Exibe o painel de indicadores operacionais (KPIs) da manutenção.
     */
    public function painel(): string
    {
        $empresaFilter = $this->request->getGet('empresa_id');
        $unidadeFilter = $this->request->getGet('unidade_id');

        $empresaId = is_numeric($empresaFilter) ? (int) $empresaFilter : null;
        $unidadeId = is_numeric($unidadeFilter) ? (int) $unidadeFilter : null;

        $dados = $this->relatorioService->getIndicadoresDashboard($empresaId, $unidadeId);

        return view('Modules\Manutencao\Views\relatorios\painel', [
            'title'            => 'Painel de Manutenção',
            'kpis'             => $dados['kpis'],
            'chamadosCriticos' => $dados['chamados_criticos'],
            'alertasEstoque'   => $dados['alertas_estoque'],
            'empresas'         => $this->empresaService->listForSelect(),
            'unidades'         => $this->maquinaService->listUnidadesForCurrentUser($empresaId),
            'empresaFilter'    => $empresaId,
            'unidadeFilter'    => $unidadeId,
            'isGlobalAdmin'    => $this->tenantService->isGlobalAdmin(),
        ]);
    }

    /**
     * Renderiza a versão imprimível (A4) de uma Ordem de Serviço (Chamado).
     */
    public function imprimirChamado(int $id): string|RedirectResponse
    {
        try {
            $dados = $this->relatorioService->getDadosImpressaoChamado($id);
        } catch (DomainException $e) {
            return redirect()->to(site_url(route_to('admin.manutencao.chamados.index')))
                ->with('error', $e->getMessage());
        }

        if ($dados === null) {
            return redirect()->to(site_url(route_to('admin.manutencao.chamados.index')))
                ->with('error', 'Chamado não encontrado.');
        }

        return view('Modules\Manutencao\Views\relatorios\chamado_imprimir', [
            'title'              => 'Ordem de Serviço ' . $dados['chamado']->protocolo,
            'chamado'            => $dados['chamado'],
            'historico'          => $dados['historico'],
            'movimentacoesPecas' => $dados['movimentacoes_pecas'],
            'custoTotalPecas'    => $dados['custo_total_pecas'],
            'empresa'            => $dados['empresa'],
            'unidade'            => $dados['unidade'],
        ]);
    }

    /**
     * Renderiza o relatório imprimível de Posição de Estoque / Estoque Mínimo por Unidade.
     */
    public function imprimirEstoque(): string
    {
        $empresaFilter = $this->request->getGet('empresa_id');
        $unidadeFilter = $this->request->getGet('unidade_id');
        $search        = $this->request->getGet('q');
        $abaixoMinimo  = $this->request->getGet('abaixo_minimo') === '1';

        $empresaId = is_numeric($empresaFilter) ? (int) $empresaFilter : null;
        $unidadeId = is_numeric($unidadeFilter) ? (int) $unidadeFilter : null;

        $dados = $this->relatorioService->getDadosRelatorioEstoque([
            'empresa_id'    => $empresaId,
            'unidade_id'    => $unidadeId,
            'abaixo_minimo' => $abaixoMinimo,
            'q'             => is_string($search) ? $search : null,
        ]);

        $titulo = $abaixoMinimo
            ? 'Relatório de Estoque Mínimo / Reposição'
            : 'Relatório de Posição de Estoque por Unidade';

        $subtitulo = $dados['unidade'] !== null
            ? 'Unidade: ' . $dados['unidade']->nome_unidade
            : 'Todas as unidades';

        return view('Modules\Manutencao\Views\relatorios\estoque_imprimir', [
            'title'        => $titulo,
            'subtitulo'    => $subtitulo,
            'abaixoMinimo' => $abaixoMinimo,
            'saldos'       => $dados['saldos'],
            'resumo'       => $dados['resumo'],
            'empresa'      => $dados['empresa'],
            'unidade'      => $dados['unidade'],
        ]);
    }
}
