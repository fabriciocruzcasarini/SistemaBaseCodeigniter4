<script>
document.addEventListener('DOMContentLoaded', function () {
    const configEl = document.getElementById('orcamento-form-config');
    if (!configEl) return;

    const config = JSON.parse(configEl.textContent || '{}');
    let produtos = Array.isArray(config.produtos) ? config.produtos : [];
    let clientes = Array.isArray(config.clientes) ? config.clientes : [];
    let rowCounter = 0;

    const radioCadastrado = document.getElementById('tipo_cliente_cadastrado');
    const radioAvulso = document.getElementById('tipo_cliente_avulso');
    const blocoCadastrado = document.getElementById('bloco-cliente-cadastrado');
    const blocoAvulso = document.getElementById('bloco-cliente-avulso');

    const empresaSelect = document.getElementById('empresa_id');
    const unidadeSelect = document.getElementById('unidade_id');
    const numeroInput = document.getElementById('numero_orcamento');
    const clienteSelect = document.getElementById('cliente_id');
    const contatoSelect = document.getElementById('contato_id');
    const clienteNomeInput = document.getElementById('cliente_nome');
    const clienteDocInput = document.getElementById('cliente_documento');
    const contatoNomeInput = document.getElementById('contato_nome');
    const clienteEmailInput = document.getElementById('cliente_email');
    const clienteTelefoneInput = document.getElementById('cliente_telefone');

    const itensTbody = document.getElementById('itens-tbody');
    const btnAdicionarItem = document.getElementById('btn-adicionar-item');
    const alertaSemProdutos = document.getElementById('alerta-sem-produtos');

    const descontoTipoGlobal = document.getElementById('desconto_tipo');
    const descontoValorGlobal = document.getElementById('desconto_valor');
    const acrescimoFreteInput = document.getElementById('acrescimo_frete');
    const resumoSubtotal = document.getElementById('resumo-subtotal');
    const resumoDescontoEfetivo = document.getElementById('resumo-desconto-efetivo');
    const resumoTotal = document.getElementById('resumo-total');

    function parseNum(str) {
        if (typeof str === 'number') return Number.isFinite(str) ? str : 0;
        if (!str) return 0;
        let clean = String(str).replace(/[^\d,.\-]/g, '');
        if (!clean) return 0;
        if (clean.includes(',')) {
            clean = clean.replace(/\./g, '').replace(',', '.');
        }
        const n = parseFloat(clean);
        return Number.isNaN(n) ? 0 : n;
    }

    function formatMoney(val) {
        const num = Number.isFinite(val) ? val : 0;
        return 'R$ ' + num.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function formatDecimalInput(val) {
        const num = Number.isFinite(val) ? val : 0;
        return num.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function findProdutoById(id) {
        const numId = parseInt(id, 10);
        return produtos.find((p) => Number(p.id) === numId) || null;
    }

    function toggleTipoCliente() {
        const isCadastrado = radioCadastrado && radioCadastrado.checked;
        if (blocoCadastrado) blocoCadastrado.classList.toggle('d-none', !isCadastrado);
        if (blocoAvulso) blocoAvulso.classList.toggle('d-none', isCadastrado);
        if (clienteSelect) clienteSelect.required = isCadastrado;
        if (clienteNomeInput) clienteNomeInput.required = !isCadastrado;
    }

    function populateProductSelect(selectEl, selectedId) {
        selectEl.innerHTML = '';
        const emptyOpt = document.createElement('option');
        emptyOpt.value = '';
        emptyOpt.textContent = 'Selecione um produto/serviço...';
        selectEl.appendChild(emptyOpt);

        produtos.forEach((p) => {
            const opt = document.createElement('option');
            opt.value = String(p.id);
            opt.textContent = `${p.codigo} — ${p.nome} (${formatMoney(Number(p.preco_venda))})`;
            if (Number(selectedId) === Number(p.id)) {
                opt.selected = true;
            }
            selectEl.appendChild(opt);
        });
    }

    function updateNoProductsAlert() {
        if (alertaSemProdutos) {
            alertaSemProdutos.classList.toggle('d-none', produtos.length > 0);
        }
    }

    function recalcularTudo() {
        let subtotalItens = 0;

        itensTbody.querySelectorAll('tr.item-row').forEach((tr) => {
            const qtd = Math.max(0, parseNum(tr.querySelector('.item-qtd').value));
            const unit = Math.max(0, parseNum(tr.querySelector('.item-unitario').value));
            const descTipo = tr.querySelector('.item-desc-tipo').value;
            const descVal = Math.max(0, parseNum(tr.querySelector('.item-desc-valor').value));

            const bruto = Math.round(qtd * unit * 100) / 100;
            let desconto = 0;

            if (descTipo === 'percentual') {
                desconto = Math.round(bruto * (Math.min(100, descVal) / 100) * 100) / 100;
            } else {
                desconto = Math.min(bruto, Math.round(descVal * 100) / 100);
            }

            const totalItem = Math.max(0, Math.round((bruto - desconto) * 100) / 100);
            subtotalItens = Math.round((subtotalItens + totalItem) * 100) / 100;

            tr.querySelector('.item-total-cell').textContent = formatMoney(totalItem);
        });

        const descTipoG = descontoTipoGlobal ? descontoTipoGlobal.value : 'valor';
        const descValG = Math.max(0, parseNum(descontoValorGlobal ? descontoValorGlobal.value : 0));
        const frete = Math.max(0, parseNum(acrescimoFreteInput ? acrescimoFreteInput.value : 0));

        let descontoEfetivo = 0;
        if (descTipoG === 'percentual') {
            descontoEfetivo = Math.round(subtotalItens * (Math.min(100, descValG) / 100) * 100) / 100;
        } else {
            descontoEfetivo = Math.min(subtotalItens, Math.round(descValG * 100) / 100);
        }

        const totalGeral = Math.max(0, Math.round((subtotalItens - descontoEfetivo + frete) * 100) / 100);

        if (resumoSubtotal) resumoSubtotal.textContent = formatMoney(subtotalItens);
        if (resumoDescontoEfetivo) resumoDescontoEfetivo.textContent = '- ' + formatMoney(descontoEfetivo);
        if (resumoTotal) resumoTotal.textContent = formatMoney(totalGeral);
    }

    function addItemRow(initial) {
        const idx = rowCounter++;
        const tr = document.createElement('tr');
        tr.className = 'item-row';

        // Coluna Produto + Descrição Complementar
        const tdProd = document.createElement('td');
        const selectProd = document.createElement('select');
        selectProd.name = `itens[${idx}][produto_id]`;
        selectProd.className = 'form-select form-select-sm item-produto mb-1';
        selectProd.required = true;
        populateProductSelect(selectProd, initial ? initial.produto_id : 0);

        const descInput = document.createElement('input');
        descInput.type = 'text';
        descInput.name = `itens[${idx}][descricao_complementar]`;
        descInput.className = 'form-control form-control-sm item-descricao';
        descInput.placeholder = 'Descrição complementar opcional para a proposta...';
        descInput.value = initial && initial.descricao_complementar ? initial.descricao_complementar : '';

        tdProd.appendChild(selectProd);
        tdProd.appendChild(descInput);

        // Coluna Unidade
        const tdUn = document.createElement('td');
        tdUn.className = 'text-center';
        const unBadge = document.createElement('span');
        unBadge.className = 'badge text-bg-light border item-unidade';
        const prodInit = initial && initial.produto_id ? findProdutoById(initial.produto_id) : null;
        unBadge.textContent = prodInit ? String(prodInit.unidade_medida).toUpperCase() : '—';
        tdUn.appendChild(unBadge);

        // Coluna Quantidade
        const tdQtd = document.createElement('td');
        const qtdInput = document.createElement('input');
        qtdInput.type = 'text';
        qtdInput.inputMode = 'decimal';
        qtdInput.name = `itens[${idx}][quantidade]`;
        qtdInput.className = 'form-control form-control-sm text-end item-qtd';
        qtdInput.required = true;
        qtdInput.value = initial && initial.quantidade ? String(initial.quantidade) : '1';
        tdQtd.appendChild(qtdInput);

        // Coluna Valor Unitário
        const tdUnit = document.createElement('td');
        const unitInput = document.createElement('input');
        unitInput.type = 'text';
        unitInput.inputMode = 'decimal';
        unitInput.name = `itens[${idx}][valor_unitario]`;
        unitInput.className = 'form-control form-control-sm text-end item-unitario';
        unitInput.required = true;
        unitInput.value = initial && initial.valor_unitario !== undefined
            ? String(initial.valor_unitario)
            : (prodInit ? formatDecimalInput(Number(prodInit.preco_venda)) : '0,00');
        tdUnit.appendChild(unitInput);

        // Coluna Desconto Item
        const tdDesc = document.createElement('td');
        const descGroup = document.createElement('div');
        descGroup.className = 'input-group input-group-sm';

        const descTipoSel = document.createElement('select');
        descTipoSel.name = `itens[${idx}][desconto_tipo]`;
        descTipoSel.className = 'form-select item-desc-tipo';
        descTipoSel.style.maxWidth = '66px';
        [['valor', 'R$'], ['percentual', '%']].forEach(([val, lbl]) => {
            const o = document.createElement('option');
            o.value = val;
            o.textContent = lbl;
            if (initial && initial.desconto_tipo === val) o.selected = true;
            descTipoSel.appendChild(o);
        });

        const descValInput = document.createElement('input');
        descValInput.type = 'text';
        descValInput.inputMode = 'decimal';
        descValInput.name = `itens[${idx}][desconto_valor]`;
        descValInput.className = 'form-control text-end item-desc-valor';
        descValInput.value = initial && initial.desconto_valor ? String(initial.desconto_valor) : '0,00';

        descGroup.appendChild(descTipoSel);
        descGroup.appendChild(descValInput);
        tdDesc.appendChild(descGroup);

        // Coluna Total Item
        const tdTotal = document.createElement('td');
        tdTotal.className = 'text-end fw-semibold text-nowrap item-total-cell';
        tdTotal.textContent = 'R$ 0,00';

        // Coluna Remover
        const tdAct = document.createElement('td');
        tdAct.className = 'text-center';
        const btnRem = document.createElement('button');
        btnRem.type = 'button';
        btnRem.className = 'btn btn-outline-danger btn-sm';
        btnRem.title = 'Remover item';
        btnRem.innerHTML = '<i class="bi bi-trash"></i>';
        btnRem.addEventListener('click', function () {
            if (itensTbody.querySelectorAll('tr.item-row').length <= 1) {
                selectProd.value = '';
                descInput.value = '';
                unBadge.textContent = '—';
                qtdInput.value = '1';
                unitInput.value = '0,00';
                descValInput.value = '0,00';
            } else {
                tr.remove();
            }
            recalcularTudo();
        });
        tdAct.appendChild(btnRem);

        tr.append(tdProd, tdUn, tdQtd, tdUnit, tdDesc, tdTotal, tdAct);
        itensTbody.appendChild(tr);

        selectProd.addEventListener('change', function () {
            const prod = findProdutoById(selectProd.value);
            if (prod) {
                unBadge.textContent = String(prod.unidade_medida).toUpperCase();
                unitInput.value = formatDecimalInput(Number(prod.preco_venda));
                if (!descInput.value.trim() && prod.descricao) {
                    descInput.value = prod.descricao;
                }
            } else {
                unBadge.textContent = '—';
                unitInput.value = '0,00';
            }
            recalcularTudo();
        });

        [qtdInput, unitInput, descValInput].forEach((el) => el.addEventListener('input', recalcularTudo));
        descTipoSel.addEventListener('change', recalcularTudo);

        recalcularTudo();
    }

    async function carregarContatosDoCliente(clienteId) {
        if (!contatoSelect) return;
        contatoSelect.innerHTML = '<option value="">Carregando contatos...</option>';

        if (!clienteId) {
            contatoSelect.innerHTML = '<option value="">Nenhum contato específico</option>';
            return;
        }

        const url = String(config.contatosUrlBase).replace('__ID__', encodeURIComponent(clienteId));

        try {
            const resp = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!resp.ok) throw new Error('Falha ao buscar contatos.');
            const data = await resp.json();

            contatoSelect.innerHTML = '<option value="">Nenhum contato específico</option>';

            if (data.cliente) {
                if (clienteEmailInput && data.cliente.email) clienteEmailInput.value = data.cliente.email;
                if (clienteTelefoneInput && data.cliente.telefone) clienteTelefoneInput.value = data.cliente.telefone;
            }

            let principalOpt = null;
            (data.contatos || []).forEach((c) => {
                const opt = document.createElement('option');
                opt.value = String(c.id);
                opt.dataset.nome = c.nome || '';
                opt.dataset.email = c.email || '';
                opt.dataset.telefone = c.telefone || '';
                opt.textContent = c.nome + (c.cargo ? ' — ' + c.cargo : '') + (c.is_principal ? ' ★' : '');
                if (c.is_principal) principalOpt = opt;
                contatoSelect.appendChild(opt);
            });

            if (principalOpt) {
                principalOpt.selected = true;
                aplicarContatoSelecionado();
            } else if (contatoNomeInput) {
                contatoNomeInput.value = '';
            }
        } catch (err) {
            contatoSelect.innerHTML = '<option value="">Nenhum contato específico</option>';
        }
    }

    function aplicarContatoSelecionado() {
        if (!contatoSelect) return;
        const opt = contatoSelect.options[contatoSelect.selectedIndex];
        if (!opt || !opt.value) return;

        if (contatoNomeInput && opt.dataset.nome) contatoNomeInput.value = opt.dataset.nome;
        if (clienteEmailInput && opt.dataset.email) clienteEmailInput.value = opt.dataset.email;
        if (clienteTelefoneInput && opt.dataset.telefone) clienteTelefoneInput.value = opt.dataset.telefone;
    }

    async function recarregarRecursosEmpresa(empresaId) {
        if (!empresaId) return;

        const url = String(config.recursosUrlBase).replace('__ID__', encodeURIComponent(empresaId));

        try {
            const resp = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!resp.ok) throw new Error('Falha ao carregar dados da empresa.');
            const data = await resp.json();

            if (numeroInput && data.numero_sugerido) {
                numeroInput.value = data.numero_sugerido;
            }

            if (unidadeSelect) {
                unidadeSelect.innerHTML = '<option value="">Usar sede/unidade principal</option>';
                (data.unidades || []).forEach((u) => {
                    const opt = document.createElement('option');
                    opt.value = String(u.id);
                    opt.textContent = `${u.nome_unidade} (${u.tipo_label})${u.is_principal ? ' ★' : ''}`;
                    unidadeSelect.appendChild(opt);
                });
            }

            clientes = Array.isArray(data.clientes) ? data.clientes : [];
            if (clienteSelect) {
                clienteSelect.innerHTML = '<option value="">Selecione um cliente cadastrado...</option>';
                clientes.forEach((c) => {
                    const opt = document.createElement('option');
                    opt.value = String(c.id);
                    opt.textContent = `${c.nome} — ${c.documento}`;
                    clienteSelect.appendChild(opt);
                });
            }

            if (contatoSelect) {
                contatoSelect.innerHTML = '<option value="">Nenhum contato específico</option>';
            }

            produtos = Array.isArray(data.produtos) ? data.produtos : [];
            updateNoProductsAlert();

            itensTbody.innerHTML = '';
            addItemRow(null);
        } catch (err) {
            console.error(err);
        }
    }

    if (clienteDocInput) {
        clienteDocInput.addEventListener('input', function () {
            const d = this.value.replace(/\D/g, '').slice(0, 14);
            if (d.length <= 11) {
                this.value = d
                    .replace(/(\d{3})(\d)/, '$1.$2')
                    .replace(/(\d{3})(\d)/, '$1.$2')
                    .replace(/(\d{3})(\d{1,2})$/, '$1-$2');
            } else {
                this.value = d
                    .replace(/^(\d{2})(\d)/, '$1.$2')
                    .replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3')
                    .replace(/\.(\d{3})(\d)/, '.$1/$2')
                    .replace(/(\d{4})(\d)/, '$1-$2');
            }
        });
    }

    if (radioCadastrado) radioCadastrado.addEventListener('change', toggleTipoCliente);
    if (radioAvulso) radioAvulso.addEventListener('change', toggleTipoCliente);
    if (clienteSelect) clienteSelect.addEventListener('change', () => carregarContatosDoCliente(clienteSelect.value));
    if (contatoSelect) contatoSelect.addEventListener('change', aplicarContatoSelecionado);
    if (empresaSelect) empresaSelect.addEventListener('change', () => recarregarRecursosEmpresa(empresaSelect.value));
    if (btnAdicionarItem) btnAdicionarItem.addEventListener('click', () => addItemRow(null));

    if (descontoTipoGlobal) descontoTipoGlobal.addEventListener('change', recalcularTudo);
    if (descontoValorGlobal) descontoValorGlobal.addEventListener('input', recalcularTudo);
    if (acrescimoFreteInput) acrescimoFreteInput.addEventListener('input', recalcularTudo);

    toggleTipoCliente();
    updateNoProductsAlert();

    const initialItems = Array.isArray(config.initialItems) ? config.initialItems : [];
    if (initialItems.length > 0) {
        initialItems.forEach((item) => addItemRow(item));
    } else {
        addItemRow(null);
    }
});
</script>