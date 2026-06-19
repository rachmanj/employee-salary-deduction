import { Fragment } from 'react';
import { formatCurrency } from '@/utils/format';
import {
    formatOptionalCurrency,
    groupLinesByProject,
    shouldHighlightTax,
    sumLines,
} from '@/utils/payrollReport';

export default function PayrollReportGroupedTable({ lines }) {
    const grouped = groupLinesByProject(lines);
    const grandTotals = {
        salary: sumLines(lines, 'salary'),
        compensation: sumLines(lines, 'compensation'),
        tax: sumLines(lines, 'tax'),
        total: sumLines(lines, 'total'),
    };

    return (
        <div className="overflow-x-auto">
            <table className="table table-zebra table-sm w-full">
                <thead>
                    <tr>
                        <th>Project</th>
                        <th>Classification</th>
                        <th className="text-right">Gaji</th>
                        <th className="text-right">Kompensasi</th>
                        <th className="text-right">Pajak</th>
                        <th className="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    {grouped.map(({ projectCode, lines: projectLines }) => (
                        <Fragment key={projectCode}>
                            {projectLines.map((line, index) => (
                                <tr key={line.id ?? `${projectCode}-${index}`}>
                                    {index === 0 && (
                                        <td rowSpan={projectLines.length + 1} className="align-top font-semibold">
                                            {projectCode}
                                        </td>
                                    )}
                                    <td>{line.classification}</td>
                                    <td className="text-right">{formatOptionalCurrency(line.salary)}</td>
                                    <td className="text-right">{formatOptionalCurrency(line.compensation)}</td>
                                    <td
                                        className={`text-right ${shouldHighlightTax(line) ? 'bg-yellow-200 text-base-content' : ''}`}
                                    >
                                        {formatOptionalCurrency(line.tax)}
                                    </td>
                                    <td className="text-right">{formatCurrency(line.total)}</td>
                                </tr>
                            ))}
                            <tr className="bg-base-200 font-semibold">
                                <td>TOTAL {projectCode}</td>
                                <td className="text-right">{formatOptionalCurrency(sumLines(projectLines, 'salary'))}</td>
                                <td className="text-right">{formatOptionalCurrency(sumLines(projectLines, 'compensation'))}</td>
                                <td className="text-right">{formatOptionalCurrency(sumLines(projectLines, 'tax'))}</td>
                                <td className="text-right">{formatCurrency(sumLines(projectLines, 'total'))}</td>
                            </tr>
                        </Fragment>
                    ))}
                    <tr className="bg-base-300 font-bold">
                        <td colSpan={2}>TOTAL SELURUHNYA</td>
                        <td className="text-right">{formatOptionalCurrency(grandTotals.salary)}</td>
                        <td className="text-right">{formatOptionalCurrency(grandTotals.compensation)}</td>
                        <td className="text-right">{formatOptionalCurrency(grandTotals.tax)}</td>
                        <td className="text-right">{formatCurrency(grandTotals.total)}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    );
}
