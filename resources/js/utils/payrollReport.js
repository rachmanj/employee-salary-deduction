export function shouldHighlightTax(line) {
    const classification = (line.classification || '').trim().toLowerCase();
    const tax = Number(line.tax || 0);

    return (classification === 'staff' || classification === 'non staff') && tax > 0;
}

export function formatOptionalCurrency(value) {
    const amount = Number(value || 0);

    return amount !== 0 ? new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount) : '';
}

export function sumLines(lines, field) {
    return lines.reduce((sum, line) => sum + Number(line[field] || 0), 0);
}

export function groupLinesByProject(lines) {
    const groups = new Map();

    for (const line of lines) {
        const projectCode = line.project_code || '';
        if (!groups.has(projectCode)) {
            groups.set(projectCode, []);
        }

        groups.get(projectCode).push(line);
    }

    return Array.from(groups.entries()).map(([projectCode, projectLines]) => ({
        projectCode,
        lines: projectLines,
    }));
}

export function formatOptionalCount(value) {
    const count = Number(value ?? 0);

    return count > 0 ? count.toLocaleString('id-ID') : '';
}

export function buildPivotData(lines) {
    const projectCodes = [...new Set(lines.map((line) => line.project_code).filter(Boolean))].sort();
    const classificationOrder = [];
    const seen = new Set();

    for (const line of lines) {
        const classification = line.classification || '';
        if (classification && !seen.has(classification)) {
            seen.add(classification);
            classificationOrder.push(classification);
        }
    }

    const cells = new Map();

    for (const line of lines) {
        cells.set(`${line.classification}|${line.project_code}`, {
            count: line.employee_count ?? null,
            total: Number(line.total || 0),
        });
    }

    const getCell = (classification, projectCode) => cells.get(`${classification}|${projectCode}`) ?? { count: null, total: 0 };

    const rows = classificationOrder.map((classification) => {
        const byProject = projectCodes.map((projectCode) => getCell(classification, projectCode));
        const countSum = byProject.reduce((sum, cell) => sum + Number(cell.count || 0), 0);
        const totalSum = byProject.reduce((sum, cell) => sum + cell.total, 0);

        return { classification, byProject, countSum, totalSum };
    });

    const totalRow = {
        byProject: projectCodes.map((projectCode) => ({
            count: rows.reduce((sum, row) => sum + Number(getCell(row.classification, projectCode).count || 0), 0),
            total: sumLines(lines.filter((line) => line.project_code === projectCode), 'total'),
        })),
        countSum: rows.reduce((sum, row) => sum + row.countSum, 0),
        totalSum: sumLines(lines, 'total'),
    };

    return { projectCodes, rows, totalRow, getCell };
}

