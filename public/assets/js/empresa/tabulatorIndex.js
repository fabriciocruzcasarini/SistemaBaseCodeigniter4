document.addEventListener('DOMContentLoaded', () => {
    const tableElement = document.querySelector('#table');
    if (!tableElement || typeof Tabulator === 'undefined') {
        return;
    }

    const empresas = window.SGE?.empresas ?? [];
    const baseUrl = (window.SGE?.baseUrl ?? '').replace(/\/+$/, '');

    const csrfTokenName = document.querySelector('meta[name="csrf-token-name"]')?.getAttribute('content') ?? 'csrf_test_name';
    const csrfTokenValue = document.querySelector('meta[name="X-CSRF-TOKEN"]')?.getAttribute('content') ?? '';

    const escapeAttr = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');

    const formatCnpj = (cell) => {
        const v = String(cell.getValue() ?? '').replace(/[^A-Za-z0-9]/g, '').toUpperCase();
        return v.length === 14
            ? v.replace(/^([A-Z0-9]{2})([A-Z0-9]{3})([A-Z0-9]{3})([A-Z0-9]{4})([A-Z0-9]{2})$/, '$1.$2.$3/$4-$5')
            : v;
    };

    new Tabulator(tableElement, {
        data: empresas,
        layout: 'fitColumns',
        responsiveLayout: 'collapse',
        pagination: true,
        paginationSize: 10,
        paginationSizeSelector: [10, 25, 50, 100],
        placeholder: 'Nenhuma empresa cadastrada',
        columns: [
            {
                title: 'ID',
                field: 'id',
                width: 80,
                hozAlign: 'center',
                sorter: 'number',
            },
            {
                title: 'Razão Social',
                field: 'razao_social',
                headerFilter: 'input',
                minWidth: 130,
            },
            {
                title: 'Nome Fantasia',
                field: 'nome_fantasia',
                headerFilter: 'input',
                minWidth: 130,
            },
            {
                title: 'CNPJ',
                field: 'cnpj',
                headerFilter: 'input',
                formatter: formatCnpj,
                width: 180,
            },
            {
                title: 'Ações',
                field: 'id',
                width: 150,
                hozAlign: 'center',
                headerSort: false,
                formatter: (cell) => {
                    const id = encodeURIComponent(cell.getValue());
                    return `
                        <a href="${baseUrl}/perfil-empresa/${id}" class="btn btn-sm btn-primary" title="Dados"><i class="bi bi-eye"></i></a>
                        <a href="${baseUrl}/edita-cadastro-empresa/${id}" class="btn btn-sm btn-primary" title="Editar"><i class="bi bi-pencil"></i></a>
                        <form action="${baseUrl}/inativa-cadastro-empresa/${id}" method="post" class="d-inline" onsubmit="return confirm('Deseja realmente inativar esta empresa?');">
                            <input type="hidden" name="${escapeAttr(csrfTokenName)}" value="${escapeAttr(csrfTokenValue)}">
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Inativar">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>`;
                },
            },
        ],
    });
});
