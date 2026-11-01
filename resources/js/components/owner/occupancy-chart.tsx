import { CategoryScale, Chart as ChartJS, Filler, LinearScale, LineElement, PointElement, Tooltip } from 'chart.js';
import { Line } from 'react-chartjs-2';
import { date } from '@/lib/format';

ChartJS.register(CategoryScale, LinearScale, LineElement, PointElement, Filler, Tooltip);

export type OccupancyDay = { date: string; occupied: number; rentable: number; pct: number };

/** Okupansi harian dalam satu bulan (UI/UX Brief 6.9: grafik garis harian). */
export function OccupancyChart({ days, average }: { days: OccupancyDay[]; average: number | null }) {
    return (
        <div className="h-[240px]">
            <Line
                aria-label={`Grafik okupansi harian, rata-rata ${average ?? 0}%`}
                data={{
                    labels: days.map((d) => Number(d.date.slice(8, 10))),
                    datasets: [
                        {
                            label: 'Okupansi',
                            data: days.map((d) => d.pct),
                            borderColor: '#252525',
                            backgroundColor: 'rgba(37,37,37,0.06)',
                            fill: true,
                            borderWidth: 2,
                            tension: 0.25,
                            pointRadius: days.length > 1 ? 0 : 4,
                            pointHoverRadius: 4,
                            pointBackgroundColor: '#252525',
                        },
                        {
                            label: 'Rata-rata',
                            data: days.map(() => average),
                            borderColor: '#9EA2A6',
                            borderDash: [4, 4],
                            borderWidth: 1.5,
                            pointRadius: 0,
                            pointHoverRadius: 0,
                        },
                    ],
                }}
                options={{
                    maintainAspectRatio: false,
                    animation: { duration: 250 },
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        x: { grid: { display: false }, border: { display: false }, ticks: { color: '#666', font: { family: 'Inter', size: 12 }, maxTicksLimit: 10 } },
                        y: {
                            min: 0,
                            max: 100,
                            grid: { color: '#E1E3E5' },
                            border: { display: false },
                            ticks: { color: '#666', font: { family: 'Inter', size: 12 }, stepSize: 25, callback: (v) => `${v}%` },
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
                            filter: (item) => item.datasetIndex === 0,
                            callbacks: {
                                title: (items) => date(days[items[0].dataIndex].date),
                                label: (item) => {
                                    const d = days[item.dataIndex];

                                    return ` ${d.pct}% · ${d.occupied} dari ${d.rentable} kamar terisi`;
                                },
                            },
                        },
                    },
                }}
            />
        </div>
    );
}
