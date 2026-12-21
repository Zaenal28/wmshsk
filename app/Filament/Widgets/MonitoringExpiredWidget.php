<?php

namespace App\Filament\Widgets;

use App\Models\Barang;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

class MonitoringExpiredWidget extends Widget
{
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected static bool $isLazy = false;

    protected static string $view = 'filament.widgets.monitoring-expired-widget';

    /**
     * Default saat halaman di-load atau di-refresh selalu menampilkan:
     * Warning (Menuju 1 Tahun) & Danger (Beberapa Bulan Lagi)
     *
     * Nilai yang didukung: 'warning_danger' | 'Safe' | 'Warning' | 'Danger' | 'Expired' | 'all'
     */
    public string $selectedFilter = 'warning_danger';

    public string $search = '';

    public int $perPage = 25;

    public int $page = 1;

    public function pilihFilter(string $filter): void
    {
        $allowed = ['warning_danger', 'Safe', 'Warning', 'Danger', 'Expired', 'all'];
        if (! in_array($filter, $allowed, true)) {
            return;
        }

        // Jika klik ulang filter tunggal yang sedang aktif, kembalikan ke default (Warning + Danger)
        if ($this->selectedFilter === $filter && in_array($filter, ['Safe', 'Warning', 'Danger', 'Expired'], true)) {
            $this->selectedFilter = 'warning_danger';
        } else {
            $this->selectedFilter = $filter;
        }

        $this->page = 1;
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedPerPage(): void
    {
        $this->page = 1;
    }

    public function gotoPage(int $targetPage): void
    {
        $this->page = max(1, $targetPage);
    }

    protected function getAllGudangPusatBarangs(): Collection
    {
        return Barang::query()
            ->where(function ($q) {
                $q->where('cabang', 'Gudang Pusat')
                    ->orWhereNull('cabang')
                    ->orWhere('cabang', '');
            })
            ->with('barangMasuks')
            ->select([
                'id',
                'no',
                'nama_barang',
                'kategori',
                'status_racikan',
                'jumlah',
                'satuan',
                'isi_per_kemasan',
                'satuan_eceran',
                'sisa_eceran',
                'tanggal_masuk',
                'tanggal_expired',
            ])
            ->orderByRaw('CASE WHEN tanggal_expired IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('tanggal_expired', 'asc')
            ->orderByRaw('CAST(no AS UNSIGNED) ASC')
            ->get();
    }

    public function getMonitoringDataProperty(): array
    {
        $all = $this->getAllGudangPusatBarangs();

        $counts = [
            'Safe' => 0,
            'Warning' => 0,
            'Danger' => 0,
            'Expired' => 0,
            'warning_danger' => 0,
            'all' => $all->count(),
        ];

        foreach ($all as $item) {
            $lbl = $item->status_expired_info['label'] ?? '-';
            if (isset($counts[$lbl])) {
                $counts[$lbl]++;
            }
        }
        $counts['warning_danger'] = $counts['Warning'] + $counts['Danger'];

        // Filter berdasarkan pilihan status expired
        $activeLabels = match ($this->selectedFilter) {
            'Safe' => ['Safe'],
            'Warning' => ['Warning'],
            'Danger' => ['Danger'],
            'Expired' => ['Expired'],
            'all' => ['Expired', 'Danger', 'Warning', 'Safe', '-'],
            default => ['Warning', 'Danger'],
        };

        $filtered = $all->filter(function (Barang $b) use ($activeLabels) {
            $lbl = $b->status_expired_info['label'] ?? '-';
            return in_array($lbl, $activeLabels, true);
        });

        // Filter pencarian teks
        $term = mb_strtolower(trim($this->search), 'UTF-8');
        if ($term !== '') {
            $filtered = $filtered->filter(function (Barang $b) use ($term) {
                return str_contains(mb_strtolower((string) $b->nama_barang, 'UTF-8'), $term)
                    || str_contains(mb_strtolower((string) $b->no, 'UTF-8'), $term)
                    || str_contains(mb_strtolower((string) $b->kategori, 'UTF-8'), $term);
            });
        }

        // Urutkan prioritas urgensi expired: Expired -> Danger -> Warning -> Safe, lalu tanggal_expired terdekat
        $priority = [
            'Expired' => 1,
            'Danger' => 2,
            'Warning' => 3,
            'Safe' => 4,
            '-' => 5,
        ];

        $sorted = $filtered->sortBy(function (Barang $b) use ($priority) {
            $lbl = $b->status_expired_info['label'] ?? '-';
            $p = $priority[$lbl] ?? 9;
            $expTs = $b->tanggal_expired ? $b->tanggal_expired->timestamp : PHP_INT_MAX;
            return sprintf('%d_%012d_%06d', $p, $expTs, (int) $b->no);
        })->values();

        $totalFiltered = $sorted->count();
        $effectivePerPage = $this->perPage <= 0 ? max(1, $totalFiltered) : $this->perPage;
        $lastPage = max(1, (int) ceil($totalFiltered / $effectivePerPage));
        $currentPage = min(max(1, $this->page), $lastPage);

        $paginatedItems = $this->perPage <= 0
            ? $sorted
            : $sorted->forPage($currentPage, $effectivePerPage)->values();

        return [
            'counts' => $counts,
            'items' => $paginatedItems,
            'total' => $totalFiltered,
            'current_page' => $currentPage,
            'last_page' => $lastPage,
            'from' => $totalFiltered > 0 ? (($currentPage - 1) * $effectivePerPage) + 1 : 0,
            'to' => min($totalFiltered, $currentPage * $effectivePerPage),
        ];
    }
}
