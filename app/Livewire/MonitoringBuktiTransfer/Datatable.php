<?php

namespace App\Livewire\MonitoringBuktiTransfer;

use App\Helpers\PermissionHelper;
use App\Models\Client\Client;
use App\Models\Client\ClientConfirmation;
use App\Traits\Livewire\WithDatatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Attributes\On;
use Livewire\Component;

class Datatable extends Component
{
    use WithDatatable;

    public $isCanGetAll = false;

    #[Url(except: '')]
    public $documentType = 'all';   // all | resi | kwitansi | ichijikin | general

    #[Url(except: '')]
    public $selectedBatch = 'all';  // source_file_name (batch import client)

    #[Url(except: '')]
    public $selectedClosing = 'all'; // client_closing_batch_number

    #[Url(except: '')]
    public $filterStatus = 'all';   // all | downloaded | seeded | not_downloaded

    #[Url(except: '')]
    public $bulkPic = '';

    public $batches = [];
    public $closings = [];

    public function updatingSelectedBatch()
    {
        $this->resetPage();
    }
    public function updatingSelectedClosing()
    {
        $this->resetPage();
    }
    public function updatingDocumentType()
    {
        $this->resetPage();
    }
    public function updatingFilterStatus()
    {
        $this->resetPage();
    }
    public function updatingBulkPic()
    {
        $this->resetPage();
    }

    public function onMount()
    {
        // PIC scoping: sales = pic sendiri; all-pic jika punya permission
        $this->isCanGetAll = auth()->user()->hasPermissionTo(
            PermissionHelper::transform(PermissionHelper::ACCESS_FILTER_ALL_PIC, PermissionHelper::TYPE_READ)
        );
        if (!$this->isCanGetAll) {
            $this->bulkPic = auth()->user()->pic;
        }

        $this->batches = Client::select('source_file_name as name', DB::raw('count(*) as total'))
            ->whereNotNull('source_file_name')
            ->groupBy('source_file_name')
            ->orderByDesc(DB::raw('MAX(imported_at)'))
            ->get()
            ->toArray();

        $this->closings = DB::table('client_confirmations')
            ->select('client_closing_batch_number as name', DB::raw('count(*) as total'))
            ->whereNotNull('client_closing_batch_number')
            ->whereNull('deleted_at')
            ->groupBy('client_closing_batch_number')
            ->orderBy('client_closing_batch_number')
            ->get()
            ->map(fn($item) => (array)$item)
            ->toArray();
    }

    public function getColumns(): array
    {
        return [

            [
                'name' => 'Action',
                'sortable' => false,
                'searchable' => false,
                'render' => function ($item) {
                    $credential = $item->email . " " . $item->password;
                    $credentialHtml = "<div class='col-auto'>
                                <button type='button' class='inline-flex items-center justify-center font-medium gap-2 rounded-lg transition px-2 py-1 text-sm bg-success-500 text-white shadow-theme-xs hover:bg-success-600 disabled:bg-brand-300' onclick=\"copyToClipboard('$credential')\">
                                    <span class='material-symbols-outlined text-lg' data-icon='edit'>vpn_key</span>
                                </button>
                            </div>
                    ";


                    $html = "<div class='flex flex-nowrap justify-start p-0 m-0 gap-1'>
                        $credentialHtml
                    </div>";

                    return $html;
                },
            ],
            ['key' => 'clients.no_jp', 'name' => 'No Input JPN'],
            ['key' => 'clients.name', 'name' => 'Nama Klien'],
            [
                'key' => 'clients.phone',
                'name' => 'Whatsapp',
            ],

            [
                'key' => 'clients.instagram',
                'name' => 'Nama IG',
                'render' => fn($item) => '<a href="https://www.instagram.com/' . ltrim($item->instagram, '@') . '" target="_blank" class="inline-flex items-center px-3 py-1.5 bg-gradient-to-tr from-yellow-500 via-pink-500 to-purple-600 hover:opacity-90 text-white text-sm font-medium rounded-md transition-opacity shadow-sm">
    <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path fill-rule="evenodd" d="M12.315 2c2.43 0 2.784.013 3.808.06 1.064.049 1.791.218 2.427.465a4.902 4.902 0 011.772 1.153 4.902 4.902 0 011.153 1.772c.247.636.416 1.363.465 2.427.048 1.067.06 1.407.06 4.123v.08c0 2.643-.012 2.987-.06 4.043-.049 1.064-.218 1.791-.465 2.427a4.902 4.902 0 01-1.153 1.772 4.902 4.902 0 01-1.772 1.153c-.636.247-1.363.416-2.427.465-1.067.048-1.407.06-4.123.06h-.08c-2.643 0-2.987-.012-4.043-.06-1.064-.049-1.791-.218-2.427-.465a4.902 4.902 0 01-1.772-1.153 4.902 4.902 0 01-1.153-1.772c-.247-.636-.416-1.363-.465-2.427-.047-1.024-.06-1.379-.06-3.808v-.63c0-2.43.013-2.784.06-3.808.049-1.064.218-1.791.465-2.427a4.902 4.902 0 011.153-1.772A4.902 4.902 0 015.45 2.525c.636-.247 1.363-.416 2.427-.465C8.901 2.013 9.256 2 11.685 2h.63zm-.081 1.802h-.468c-2.456 0-2.784.011-3.807.058-.975.045-1.504.207-1.857.344-.467.182-.8.398-1.15.748-.35.35-.566.683-.748 1.15-.137.353-.3.882-.344 1.857-.047 1.023-.058 1.351-.058 3.807v.468c0 2.456.011 2.784.058 3.807.045.975.207 1.504.344 1.857.182.466.399.8.748 1.15.35.35.683.566 1.15.748.353.137.882.3 1.857.344 1.054.048 1.37.058 4.041.058h.08c2.597 0 2.917-.01 3.96-.058.976-.045 1.505-.207 1.858-.344.466-.182.8-.398 1.15-.748.35-.35.566-.683.748-1.15.137-.353.3-.882.344-1.857.048-1.055.058-1.37.058-4.041v-.08c0-2.597-.01-2.917-.058-3.96-.045-.976-.207-1.505-.344-1.858a3.097 3.097 0 00-.748-1.15 3.098 3.098 0 00-1.15-.748c-.353-.137-.882-.3-1.857-.344-1.023-.047-1.351-.058-3.807-.058zM12 6.865a5.135 5.135 0 110 10.27 5.135 5.135 0 010-10.27zm0 1.802a3.333 3.333 0 100 6.666 3.333 3.333 0 000-6.666zm5.338-3.205a1.2 1.2 0 110 2.4 1.2 1.2 0 010-2.4z" clip-rule="evenodd" />
    </svg>
    ' . $item->instagram . '
</a>',
            ],
            ['key' => 'clients.pic', 'name' => 'PIC'],
            ['key' => 'clients.source_file_name', 'name' => 'Batch Upload'],
            ['key' => 'client_confirmations.client_closing_batch_number', 'name' => 'Kloter Closing'],
            [
                'searchable' => false,
                'sortable' => false,
                'key' => 'documents.type',
                'name' => 'Tipe Dokumen',
            ],
            ['key' => 'status', 'name' => 'Status Download', 'sortable' => false],
            [
                'searchable' => false,
                'sortable' => false,
                'key' => 'dd_meta.downloaded_at',
                'name' => 'Waktu Download',
            ],
            [
                'sortable' => false,
                'searchable' => false,
                'name' => 'Aksi',
                'render' => function ($item) {
                    $client = $item;
                    $hasAllDocs = false;
                    if ($client) {
                        dd($client);
                        $clientDocs = $client->documents;
                        $hasIchijikin = $clientDocs->where('type', 'ichijikin')->isNotEmpty();
                        $hasResi = $clientDocs->where('type', 'resi')->isNotEmpty();
                        $hasKwitansi = $clientDocs->where('type', 'kwitansi')->isNotEmpty();
                        $hasAllDocs = $hasIchijikin && $hasResi && $hasKwitansi;
                    }
                    $html = '';

                    if ($client) {
                        if ($hasAllDocs) {
                            $html = "<a href='" . route('admin.documents.download-zip', $client->id) . "' 
                                                class='inline-flex items-center text-brand-600 dark:text-brand-400 hover:underline font-semibold'
                                                title='Download ZIP'>
                                                Download ZIP
                                                <svg class='w-4 h-4 ml-0.5' fill='none' stroke='currentColor' viewBox='0 0 24 24'><path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4'></path></svg>
                                            </a>";
                        } else {
                            $html = '<button class="inline-flex items-center text-gray-400 dark:text-gray-500 font-semibold cursor-not-allowed opacity-50" 
                                                title="Dokumen belum lengkap" 
                                                disabled>
                                                Download ZIP
                                                <svg class="w-4 h-4 ml-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                            </button>';
                        }
                    }

                    return $html;
                }
            ]
        ];
    }

    public function getQuery(): Builder
    {
        $pic = auth()->user()->pic;

        // INNER JOIN documents: hanya menampilkan client yang SUDAH punya dokumen bukti transfer.
        $query = Client::query()
            ->select(
                'clients.id',
                'clients.no_jp',
                'clients.name',
                'clients.phone',
                'clients.instagram',
                'clients.pic',
                'clients.source_file_name',
                'client_confirmations.current_phone',
                'client_confirmations.client_closing_batch_number',
                'client_confirmations.closed_at',
                'client_magic_links.email',
                'client_magic_links.password',
                DB::raw("MAX(CASE WHEN documents.type IS NOT NULL THEN documents.type END) as document_type"),
                DB::raw("MAX(dd_meta.downloaded_at) as last_downloaded_at"),
                // Status dihitung di SELECT dan dipakai untuk display + export
                DB::raw("CASE
                            WHEN MAX(CASE WHEN dd_meta.source = 'live_tracked' THEN 1 ELSE 0 END) = 1 THEN 'downloaded'
                            WHEN MAX(CASE WHEN dd_meta.source IS NOT NULL THEN 1 ELSE 0 END) = 1 THEN 'seeded'
                            ELSE 'not_downloaded'
                         END as status")
            )
            ->join('documents', function ($j) {
                $j->on('documents.client_id', '=', 'clients.id')
                    ->whereNull('documents.deleted_at');
                if ($this->documentType && $this->documentType !== 'all') {
                    $j->where('documents.type', $this->documentType);
                }
            })
            ->join('client_magic_links', function ($j) {
                $j->on('client_magic_links.client_id', '=', 'clients.id')
                    ->whereNull('client_magic_links.deleted_at');
            })
            ->leftJoin('client_confirmations', function ($j) {
                $j->on('client_confirmations.client_id', '=', 'clients.id')
                    ->whereNull('client_confirmations.deleted_at');
            })
            // Sub-query downloads (source-based, filtered by doc type)
            ->leftJoinSub(
                $this->downloadsSubquery(),
                'dd_meta',
                'dd_meta.client_id',
                '=',
                'clients.id'
            )
            ->whereNull('clients.deleted_at');

        // Server-side PIC scoping
        $query->where(function ($q) use ($pic) {
            if (!$this->isCanGetAll) {
                $q->where('clients.pic', $pic);
            } elseif ($this->bulkPic && $this->bulkPic !== 'all') {
                $q->where('clients.pic', 'ILIKE', '%' . $this->bulkPic . '%');
            }
        });

        if ($this->selectedBatch && $this->selectedBatch !== 'all') {
            $query->where('clients.source_file_name', $this->selectedBatch);
        }
        if ($this->selectedClosing && $this->selectedClosing !== 'all') {
            $query->where('client_confirmations.client_closing_batch_number', $this->selectedClosing);
        }

        $query->groupBy(
            'clients.id',
            'clients.no_jp',
            'clients.name',
            'clients.pic',
            'clients.source_file_name',
            'client_confirmations.current_phone',
            'client_confirmations.client_closing_batch_number',
            'client_confirmations.closed_at',
            'client_magic_links.email',
            'client_magic_links.password',
        );

        return $this->applyStatusFilter($query);
    }

    private function downloadsSubquery()
    {
        $sub = DB::table('document_downloads')
            ->select(
                'client_id',
                'document_id',
                'batch_id',
                'source',
                DB::raw('MAX(downloaded_at) as downloaded_at')
            )
            ->whereIn('source', ['live_tracked', 'proof_high', 'notified_only', 'infra_log']);

        if ($this->documentType && $this->documentType !== 'all') {
            $sub->whereExists(function ($w) {
                $w->select(DB::raw(1))
                    ->from('documents')
                    ->whereColumn('documents.id', 'document_downloads.document_id')
                    ->where('documents.type', $this->documentType);
            });
        }

        return $sub->groupBy('client_id', 'document_id', 'batch_id', 'source');
    }

    private function applyStatusFilter(Builder $query): Builder
    {
        // Keterbatasan PostgreSQL: alias 'status' dari SELECT tidak bisa dirujuk langsung di HAVING
        return $query->havingRaw(match ($this->filterStatus) {
            'downloaded'     => "COALESCE(MAX(CASE WHEN dd_meta.source = 'live_tracked' THEN 1 ELSE 0 END), 0) = 1",
            'seeded'         => "COALESCE(MAX(CASE WHEN dd_meta.source = 'live_tracked' THEN 1 ELSE 0 END), 0) = 0
                                 AND COALESCE(MAX(CASE WHEN dd_meta.source IS NOT NULL THEN 1 ELSE 0 END), 0) = 1",
            'not_downloaded' => "COALESCE(MAX(CASE WHEN dd_meta.source IS NOT NULL THEN 1 ELSE 0 END), 0) = 0",
            default          => '1=1',
        });
    }

    #[On('export')]
    public function export($type)
    {
        $fileName = "Monitoring Bukti Transfer " . \Carbon\Carbon::now()->format('Y-m-d H_i_s');
        $query = $this->datatableGetProcessedQuery();

        $request = [
            'title' => 'Monitoring Bukti Transfer',
            'type' => $type,
            'documentType' => $this->documentType,
            'pic' => $this->bulkPic,
        ];

        return \App\Helpers\ExportHelper::export(
            $type,
            $fileName,
            $query,
            'app.monitoring-bukti-transfer.export',
            $request
        );
    }

    public function getTotals()
    {
        $allRecords = $this->datatableGetProcessedQuery()->get();

        $totals = [
            'total_downloaded' => 0,
            'total_not_downloaded' => 0,
            'total_ai' => 0,
            'total_ai_downloaded' => 0,
            'total_ai_not_downloaded' => 0,
            'total_mt' => 0,
            'total_mt_downloaded' => 0,
            'total_mt_not_downloaded' => 0,
            'total_sn' => 0,
            'total_sn_downloaded' => 0,
            'total_sn_not_downloaded' => 0,
        ];

        foreach ($allRecords as $row) {
            $isDownloaded = ($row->status === 'downloaded' || $row->status === 'seeded');

            if ($isDownloaded) {
                $totals['total_downloaded']++;
            } else {
                $totals['total_not_downloaded']++;
            }

            if ($row->pic === 'ainul') {
                $totals['total_ai']++;
                if ($isDownloaded) {
                    $totals['total_ai_downloaded']++;
                } else {
                    $totals['total_ai_not_downloaded']++;
                }
            }

            if ($row->pic === 'kim') {
                $totals['total_mt']++;
                if ($isDownloaded) {
                    $totals['total_mt_downloaded']++;
                } else {
                    $totals['total_mt_not_downloaded']++;
                }
            }

            if ($row->pic === 'slamet') {
                $totals['total_sn']++;
                if ($isDownloaded) {
                    $totals['total_sn_downloaded']++;
                } else {
                    $totals['total_sn_not_downloaded']++;
                }
            }
        }

        return $totals;
    }

    public function render()
    {
        return view($this->getView(), [
            'data' => $this->datatableGetData(),
            'columns' => $this->getColumns(),
            'totals' => $this->getTotals(),
        ]);
    }

    public function getView(): string
    {
        return 'livewire.monitoring-bukti-transfer.datatable';
    }
}
