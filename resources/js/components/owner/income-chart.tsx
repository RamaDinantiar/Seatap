import { BarElement, CategoryScale, Chart as ChartJS, LinearScale, Tooltip, type TooltipItem } from 'chart.js';
import { Bar } from 'react-chartjs-2';
import { rupiah, rupiahShort } from '@/lib/format';

ChartJS.register(CategoryScale, LinearScale, BarElement, Tooltip);

export type ChartRow = { key: string; label: string; full_label: string; income: number; expense: number };

/** Pemasukan vs pengeluaran: batang berdampingan, tanpa gradasi/bayangan (UI/UX Brief 3.2). */
export function IncomeChart({ rows }: { rows: ChartRow[] }) {
    const last = rows.length - 1;

    return (
        <div className="h-[280px]">
            <Bar
                aria-label="Grafik pemasukan dan pengeluaran per bulan"
                data={{
                    labels: rows.map((r) => r.label),
                    datasets: [
                        {
                            label: 'Pemasukan',
                            data: rows.map((r) => r.income),
                            backgroundColor: rows.map((_, i) => (i === last ? '#252525' : 'rgba(37,37,37,0.7)')),
                            borderRadius: 6,
                            barPercentage: 0.7,
                            categoryPercentage: 0.6,
                        },
                        {
                            label: 'Pengeluaran',
                            data: rows.map((r) => r.expense),
                            backgroundColor: '#B9BDC1',
                            borderRadius: 6,
                            barPercentage: 0.7,
                            categoryPercentage: 0.6,
                        },
                    ],
                }}
                options={{
                    maintainAspectRatio: false,
                    animation: { duration: 250 },
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        x: { grid: { display: false }, border: { display: false }, ticks: { color: '#666', font: { family: 'Inter', size: 12 } } },
                        y: {
                            grid: { color: '#E1E3E5' },
                            border: { display: false },
                            ticks: { color: '#666', font: { family: 'Inter', size: 12 }, callback: (v) => rupiahShort(Number(v)).replace('Rp', '') },
                        },
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#252525',
                            padding: 12,
                            cornerRadius: 10,
                            titleFont: { family: 'Inter', weight: 600 },
                            bodyFont: { family: 'Inter' },
                            callbacks: {
                                title: (items) => rows[items[0].dataIndex].full_label,
                                label: (item: TooltipItem<'bar'>) => ` ${item.dataset.label}: ${rupiah(Number(item.raw))}`,
                                footer: (items) => {
                                    const r = rows[items[0].dataIndex];

                                    return `Laba bersih: ${rupiah(r.income - r.expense)}`;
                                },
                            },
                        },
                    },
                }}
            />
        </div>
    );
}
