import { Fragment } from 'react';
import { formatCurrency } from '@/utils/format';
import { buildPivotData, formatOptionalCount, formatOptionalCurrency } from '@/utils/payrollReport';

export default function PayrollReportPivotTable({ lines }) {
    const { projectCodes, rows, totalRow } = buildPivotData(lines);

    return (
        <div className="overflow-x-auto">
            <table className="table table-zebra table-sm w-full">
                <thead>
                    <tr>
                        <th rowSpan={2} className="align-middle">Klasifikasi</th>
                        {projectCodes.map((projectCode) => (
                            <th key={projectCode} colSpan={2} className="text-center">
                                {projectCode}
                            </th>
                        ))}
                        <th rowSpan={2} className="align-middle text-right">Total Nilai</th>
                    </tr>
                    <tr>
                        {projectCodes.map((projectCode) => (
                            <Fragment key={`${projectCode}-sub`}>
                                <th className="text-right">Jumlah</th>
                                <th className="text-right">Nilai</th>
                            </Fragment>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row) => (
                        <tr key={row.classification}>
                            <td>{row.classification}</td>
                            {row.byProject.map((cell, index) => (
                                <Fragment key={`${row.classification}-${projectCodes[index]}`}>
                                    <td className="text-right">{formatOptionalCount(cell.count)}</td>
                                    <td className="text-right">{formatOptionalCurrency(cell.total)}</td>
                                </Fragment>
                            ))}
                            <td className="text-right font-medium">{formatCurrency(row.totalSum)}</td>
                        </tr>
                    ))}
                    <tr className="bg-base-300 font-bold">
                        <td>TOTAL</td>
                        {totalRow.byProject.map((cell, index) => (
                            <Fragment key={`total-${projectCodes[index]}`}>
                                <td className="text-right">{formatOptionalCount(cell.count)}</td>
                                <td className="text-right">{formatOptionalCurrency(cell.total)}</td>
                            </Fragment>
                        ))}
                        <td className="text-right">{formatCurrency(totalRow.totalSum)}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    );
}
