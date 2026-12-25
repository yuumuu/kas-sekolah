<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $report['config']['title'] }} — {{ $report['period_label'] }}</title>
    @php
        $isPortrait = ($orientation ?? 'landscape') === 'portrait';
        $cfg = $report['config'];
        $sum = $report['summary'];
        $rp = fn (int $amount): string => ($amount < 0 ? '-' : '').'Rp'.number_format(abs($amount), 0, ',', '.');
        $headerAlign = ($cfg['header_align'] ?? 'left') === 'center' ? 'center' : 'left';
        $showHeader = ! array_key_exists('show_header', $cfg) || ! empty($cfg['show_header']);
        $showFooter = ! array_key_exists('show_footer', $cfg) || ! empty($cfg['show_footer']);
        $showPageNumbers = ! array_key_exists('show_page_numbers', $cfg) || ! empty($cfg['show_page_numbers']);
        $showTimestamp = ! array_key_exists('show_print_timestamp', $cfg) || ! empty($cfg['show_print_timestamp']);
        $watermarkEnabled = ! empty($cfg['watermark_enabled']) && trim((string) ($cfg['watermark_text'] ?? '')) !== '';
        $watermarkOpacity = min(30, max(5, (int) ($cfg['watermark_opacity'] ?? 10))) / 100;
        $attachmentImages = $report['attachment_images'] ?? [];
        $imgCols = $isPortrait ? 2 : 3;
    @endphp
    <style>
        @page {
            size: A4 {{ $isPortrait ? 'portrait' : 'landscape' }};
            margin: {{ $isPortrait ? '10mm 8mm 14mm 8mm' : '11mm 10mm 14mm 10mm' }};
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: {{ $isPortrait ? '7.5px' : '8.5px' }};
            color: #1b1d21;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        tr {
            page-break-inside: avoid;
        }
        .watermark {
            position: fixed;
            top: 42%;
            left: 0;
            width: 100%;
            text-align: center;
            font-size: {{ $isPortrait ? '42px' : '54px' }};
            font-weight: bold;
            letter-spacing: 4px;
            color: #64748b;
            opacity: {{ number_format($watermarkOpacity, 2, '.', '') }};
            transform: rotate(-30deg);
            z-index: -1;
        }
        .pdf-footer {
            position: fixed;
            bottom: -9mm;
            left: 0;
            right: 0;
            border-top: 0.5pt solid #d0d5dd;
            padding-top: 3px;
            font-size: 7px;
            color: #667085;
        }
        .header-table {
            border-bottom: 1.5pt solid #1b1d21;
            padding-bottom: 7px;
            margin-bottom: 9px;
        }
        .header-table td {
            vertical-align: middle;
        }
        .logo-cell {
            width: 54px;
            padding-right: 10px;
        }
        .logo-img {
            max-width: 46px;
            max-height: 46px;
        }
        .school-name {
            font-size: {{ $isPortrait ? '12px' : '13px' }};
            font-weight: bold;
            margin: 0 0 2px 0;
        }
        .school-addr {
            font-size: 8px;
            color: #555e6d;
            margin: 0;
        }
        .header-extra {
            font-size: 7.5px;
            color: #667085;
            margin: 2px 0 0 0;
        }
        .doc-title {
            text-align: center;
            font-size: {{ $isPortrait ? '11px' : '12px' }};
            font-weight: bold;
            letter-spacing: 0.3px;
            margin: 7px 0 2px 0;
        }
        .doc-subtitle {
            text-align: center;
            font-size: 8.5px;
            color: #555e6d;
            margin: 0 0 8px 0;
        }
        .meta-table {
            margin-bottom: 8px;
            font-size: {{ $isPortrait ? '7.5px' : '8.5px' }};
        }
        .meta-table td {
            padding: 2px 3px;
        }
        .kpi-table {
            margin-bottom: 10px;
            border: 0.75pt solid #d0d5dd;
            table-layout: fixed;
        }
        .kpi-table td {
            width: 25%;
            padding: 5px 7px;
            border-right: 0.75pt solid #d0d5dd;
            background-color: #fafafa;
        }
        .kpi-table td:last-child {
            border-right: none;
        }
        .kpi-label {
            font-size: 7px;
            color: #667085;
            text-transform: uppercase;
        }
        .kpi-value {
            font-size: {{ $isPortrait ? '9.5px' : '11px' }};
            font-weight: bold;
            margin-top: 2px;
            word-wrap: break-word;
        }
        .text-in { color: #047857; }
        .text-out { color: #be123c; }
        .text-muted { color: #667085; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .section-title {
            font-size: {{ $isPortrait ? '8.5px' : '9.5px' }};
            font-weight: bold;
            margin: 11px 0 4px 0;
            padding-bottom: 2px;
            border-bottom: 0.75pt solid #d0d5dd;
            page-break-after: avoid;
        }
        .grid {
            table-layout: fixed;
            width: 100%;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .grid th {
            background-color: #f4f5f7;
            border: 0.5pt solid #d0d5dd;
            padding: {{ $isPortrait ? '3px 2.5px' : '4px 5px' }};
            font-size: {{ $isPortrait ? '6.6px' : '7.8px' }};
            font-weight: bold;
            text-align: left;
            overflow-wrap: break-word;
            word-break: break-word;
        }
        .grid th.text-right { text-align: right; }
        .grid td {
            border: 0.5pt solid #e4e7ec;
            padding: {{ $isPortrait ? '2.5px 2.5px' : '3.5px 5px' }};
            font-size: {{ $isPortrait ? '6.5px' : '7.8px' }};
            vertical-align: top;
            overflow-wrap: break-word;
            word-break: break-word;
            overflow: hidden;
        }
        .row-opening td {
            background-color: #f9fafb;
            font-weight: bold;
        }
        .row-total td {
            background-color: #f4f5f7;
            font-weight: bold;
            border-top: 1pt solid #98a2b3;
        }
        .row-void td {
            color: #64748b;
            text-decoration: line-through;
        }
        .note-small {
            font-size: 7px;
            color: #667085;
            margin: 3px 0 0 0;
        }
        .sign-table {
            margin-top: 18px;
            page-break-inside: avoid;
        }
        .sign-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 8px;
        }
        .sign-space {
            height: 44px;
        }
        .sign-name {
            font-weight: bold;
            text-decoration: underline;
        }
        .attachment-page {
            page-break-before: always;
        }
        .att-grid {
            width: 100%;
            table-layout: fixed;
            border-collapse: separate;
            border-spacing: 6px;
        }
        .att-card {
            border: 0.75pt solid #d0d5dd;
            padding: 6px;
            vertical-align: top;
            background-color: #fafafa;
            page-break-inside: avoid;
        }
        .att-img-box {
            text-align: center;
            background-color: #ffffff;
            border: 0.5pt solid #e4e7ec;
            padding: 4px;
            margin-bottom: 5px;
        }
        .att-img {
            max-width: 100%;
            max-height: {{ $isPortrait ? '210px' : '165px' }};
        }
        .att-meta-title {
            font-size: 7.5px;
            font-weight: bold;
            margin: 0 0 2px 0;
            color: #1b1d21;
        }
        .att-meta-text {
            font-size: 6.8px;
            color: #555e6d;
            margin: 0;
            overflow-wrap: break-word;
            word-break: break-word;
        }
    </style>
</head>
<body>
    @if ($watermarkEnabled)
        <div class="watermark">{{ $cfg['watermark_text'] }}</div>
    @endif

    @if ($showFooter && (! empty($cfg['footer_note']) || $showTimestamp))
        <div class="pdf-footer">
            @if (! empty($cfg['footer_note']))
                <span>{{ $cfg['footer_note'] }}</span>
            @endif
            @if (! empty($cfg['footer_note']) && $showTimestamp)
                <span> · </span>
            @endif
            @if ($showTimestamp)
                <span>Dicetak {{ $report['generated_at'] }}</span>
            @endif
        </div>
    @endif

    {{-- Header / Kop Sekolah --}}
    @if ($showHeader)
        @if ($headerAlign === 'center')
            <div class="header-table" style="text-align: center;">
                @if ($cfg['show_logo'] && ! empty($report['school']['logo_data_uri']))
                    <div style="margin-bottom: 4px;">
                        <img src="{{ $report['school']['logo_data_uri'] }}" alt="Logo" class="logo-img">
                    </div>
                @endif
                <div class="school-name">{{ $report['school']['name'] }}</div>
                @if (! empty($report['school']['address']))
                    <div class="school-addr">{{ $report['school']['address'] }}</div>
                @endif
                @if (! empty($cfg['header_text']))
                    <div class="header-extra">{{ $cfg['header_text'] }}</div>
                @endif
            </div>
        @else
            <table class="header-table">
                <tr>
                    @if ($cfg['show_logo'] && ! empty($report['school']['logo_data_uri']))
                        <td class="logo-cell">
                            <img src="{{ $report['school']['logo_data_uri'] }}" alt="Logo" class="logo-img">
                        </td>
                    @endif
                    <td>
                        <div class="school-name">{{ $report['school']['name'] }}</div>
                        @if (! empty($report['school']['address']))
                            <div class="school-addr">{{ $report['school']['address'] }}</div>
                        @endif
                        @if (! empty($cfg['header_text']))
                            <div class="header-extra">{{ $cfg['header_text'] }}</div>
                        @endif
                    </td>
                </tr>
            </table>
        @endif
    @endif

    <div class="doc-title">{{ $cfg['title'] }}</div>
    @if (! empty($cfg['subtitle']))
        <div class="doc-subtitle">{{ $cfg['subtitle'] }}</div>
    @endif

    <table class="meta-table">
        <tr>
            <td style="width: 15%;"><strong>Periode</strong></td>
            <td style="width: 35%;">: {{ $report['period_label'] }} ({{ $report['period'] }})</td>
            <td style="width: 18%;"><strong>Status Periode</strong></td>
            <td style="width: 32%;">: {{ $report['is_period_closed'] ? 'Tertutup (Dikunci)' : 'Aktif' }}</td>
        </tr>
        <tr>
            <td><strong>Cakupan Akun</strong></td>
            <td>: {{ $report['account_name'] }}</td>
            <td><strong>Template</strong></td>
            <td>: {{ $report['template']['name'] }}</td>
        </tr>
    </table>

    {{-- Ringkasan 4 Angka Utama --}}
    <table class="kpi-table">
        <tr>
            <td>
                <div class="kpi-label">Saldo Awal Periode</div>
                <div class="kpi-value">{{ $rp($sum['opening_balance']) }}</div>
            </td>
            <td>
                <div class="kpi-label">Total Kas Masuk</div>
                <div class="kpi-value text-in">{{ $rp($sum['total_in']) }}</div>
            </td>
            <td>
                <div class="kpi-label">Total Kas Keluar</div>
                <div class="kpi-value text-out">{{ $rp($sum['total_out']) }}</div>
            </td>
            <td>
                <div class="kpi-label">Saldo Akhir</div>
                <div class="kpi-value">{{ $rp($sum['closing_balance']) }}</div>
            </td>
        </tr>
    </table>

    {{-- Rincian Transaksi --}}
    @if ($cfg['show_transactions'])
        <div class="section-title">Rincian Transaksi ({{ $sum['posted_count'] }} aktif{{ $cfg['show_void_transactions'] && $sum['void_count'] > 0 ? ', '.$sum['void_count'].' batal' : '' }})</div>
        <table class="grid">
            <thead>
                <tr>
                    @if ($isPortrait)
                        <th style="width: 9%;">Tanggal</th>
                        <th style="width: 10%;">No. Bukti</th>
                        <th style="width: 21%;">Uraian</th>
                        <th style="width: 10%;">Kategori</th>
                        <th style="width: 7%;">Sumber</th>
                        <th style="width: 9%;">Akun</th>
                        <th style="width: 11%;" class="text-right">Masuk</th>
                        <th style="width: 11%;" class="text-right">Keluar</th>
                        <th style="width: 12%;" class="text-right">Saldo</th>
                    @else
                        <th style="width: 9%;">Tanggal</th>
                        <th style="width: 10%;">No. Bukti</th>
                        <th style="width: 22%;">Uraian</th>
                        <th style="width: 11%;">Kategori</th>
                        <th style="width: 8%;">Sumber</th>
                        <th style="width: 10%;">Akun</th>
                        <th style="width: 10%;" class="text-right">Masuk</th>
                        <th style="width: 10%;" class="text-right">Keluar</th>
                        <th style="width: 10%;" class="text-right">Saldo</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @if ($cfg['show_opening_balance'])
                    <tr class="row-opening">
                        <td>{{ $report['period'] }}-01</td>
                        <td>SALDO AWAL</td>
                        <td colspan="6">Saldo awal periode {{ $report['period_label'] }}</td>
                        <td class="text-right">{{ $rp($sum['opening_balance']) }}</td>
                    </tr>
                @endif
                @forelse ($report['transactions'] as $row)
                    <tr class="{{ $row['status'] === 'void' ? 'row-void' : '' }}">
                        <td>{{ $row['trx_date'] }}</td>
                        <td>{{ $row['reference_no'] ?: '#'.$row['id'] }}</td>
                        <td>
                            {{ $row['description'] }}
                            @if (! empty($row['counterparty']))
                                <br><span class="text-muted">{{ $row['counterparty'] }}</span>
                            @endif
                            @if ($row['status'] === 'void' && ! empty($row['void_reason']))
                                <br><span>[BATAL: {{ $row['void_reason'] }}]</span>
                            @endif
                        </td>
                        <td>{{ $row['category']['name'] ?? '-' }}</td>
                        <td>{{ $row['fund_source']['name'] ?? '-' }}</td>
                        <td>{{ $row['account']['name'] ?? '-' }}</td>
                        <td class="text-right {{ $row['type'] === 'in' && $row['status'] === 'posted' ? 'text-in' : '' }}">
                            {{ $row['type'] === 'in' ? $rp((int) $row['amount']) : '-' }}
                        </td>
                        <td class="text-right {{ $row['type'] === 'out' && $row['status'] === 'posted' ? 'text-out' : '' }}">
                            {{ $row['type'] === 'out' ? $rp((int) $row['amount']) : '-' }}
                        </td>
                        <td class="text-right">
                            {{ $row['running_balance'] !== null ? $rp((int) $row['running_balance']) : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted">Tidak ada transaksi pada periode ini.</td>
                    </tr>
                @endforelse
                <tr class="row-total">
                    <td colspan="6" class="text-right">Total Periode &amp; Saldo Akhir</td>
                    <td class="text-right text-in">{{ $rp($sum['total_in']) }}</td>
                    <td class="text-right text-out">{{ $rp($sum['total_out']) }}</td>
                    <td class="text-right">{{ $rp($sum['closing_balance']) }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    {{-- Rekap per Kategori --}}
    @if ($cfg['show_category_recap'])
        <div class="section-title">Rekap per Kategori</div>
        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 16%;">Jenis</th>
                    <th style="width: 48%;">Kategori</th>
                    <th style="width: 12%;" class="text-right">Jumlah</th>
                    <th style="width: 24%;" class="text-right">Total Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['category_recap'] as $item)
                    <tr>
                        <td>{{ $item['type'] === 'in' ? 'Kas Masuk' : 'Kas Keluar' }}</td>
                        <td>{{ $item['category_name'] }}</td>
                        <td class="text-right">{{ $item['count'] }}</td>
                        <td class="text-right">{{ $rp((int) $item['total']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted">Belum ada transaksi aktif.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    {{-- Rekap per Akun --}}
    @if ($cfg['show_account_recap'])
        <div class="section-title">Rekap per Akun Kas &amp; Rekening</div>
        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 24%;">Nama Akun</th>
                    <th style="width: 14%;">Tipe</th>
                    <th style="width: 15.5%;" class="text-right">Saldo Awal</th>
                    <th style="width: 15.5%;" class="text-right">Masuk</th>
                    <th style="width: 15.5%;" class="text-right">Keluar</th>
                    <th style="width: 15.5%;" class="text-right">Saldo Akhir</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['account_recap'] as $acc)
                    <tr>
                        <td>{{ $acc['name'] }}</td>
                        <td>{{ $acc['type'] === 'bank' ? 'Rekening' : 'Kas Tunai' }}</td>
                        <td class="text-right">{{ $rp((int) $acc['opening_balance']) }}</td>
                        <td class="text-right text-in">{{ $rp((int) $acc['period_in']) }}</td>
                        <td class="text-right text-out">{{ $rp((int) $acc['period_out']) }}</td>
                        <td class="text-right"><strong>{{ $rp((int) $acc['closing_balance']) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- Rekap per Sumber Dana --}}
    @if ($cfg['show_fund_source_recap'])
        <div class="section-title">Rekap Arus per Sumber Dana</div>
        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 24%;">Sumber Dana</th>
                    <th style="width: 13%;" class="text-right">Transaksi</th>
                    <th style="width: 21%;" class="text-right">Arus Masuk</th>
                    <th style="width: 21%;" class="text-right">Arus Keluar</th>
                    <th style="width: 21%;" class="text-right">Selisih Periode</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['fund_source_recap'] as $src)
                    <tr>
                        <td>{{ $src['fund_source_name'] }}</td>
                        <td class="text-right">{{ $src['count'] }}</td>
                        <td class="text-right text-in">{{ $rp((int) $src['total_in']) }}</td>
                        <td class="text-right text-out">{{ $rp((int) $src['total_out']) }}</td>
                        <td class="text-right">{{ $rp((int) $src['net_flow']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">Belum ada transaksi aktif.</td></tr>
                @endforelse
            </tbody>
        </table>
        <p class="note-small">Catatan: Rekap per sumber dana hanya memuat arus masuk dan keluar periode berjalan (tanpa saldo berjalan terpisah).</p>
    @endif

    {{-- Daftar Nomor Bukti & Lampiran --}}
    @if ($cfg['show_attachment_list'])
        <div class="section-title">Daftar Nomor Bukti &amp; Lampiran</div>
        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 15%;">No. Bukti</th>
                    <th style="width: 12%;">Tanggal</th>
                    <th style="width: 29%;">Uraian</th>
                    <th style="width: 16%;" class="text-right">Nominal</th>
                    <th style="width: 28%;">Nama Berkas Lampiran</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['attachment_list'] as $item)
                    <tr>
                        <td>{{ $item['reference_no'] }}</td>
                        <td>{{ $item['trx_date'] }}</td>
                        <td>{{ $item['description'] }}</td>
                        <td class="text-right">{{ $rp((int) $item['amount']) }}</td>
                        <td>
                            @if (count($item['files']) > 0)
                                {{ implode(', ', array_column($item['files'], 'original_name')) }}
                            @else
                                <span class="text-muted">Tanpa berkas</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">Belum ada nomor bukti atau lampiran.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    {{-- Blok Tanda Tangan --}}
    <table class="sign-table">
        <tr>
            <td>
                <div>{!! nl2br(e($report['signers']['left_label'])) !!}</div>
                <div class="sign-space"></div>
                <div class="sign-name">{{ $report['signers']['left_name'] ?: '______________________' }}</div>
            </td>
            <td>
                @if ($showTimestamp)
                    <div>Dicetak pada {{ $report['generated_at'] }}</div>
                @endif
                <div>{!! nl2br(e($report['signers']['right_label'])) !!}</div>
                <div class="sign-space" style="height: {{ $showTimestamp ? '34px' : '44px' }};"></div>
                <div class="sign-name">{{ $report['signers']['right_name'] ?: '______________________' }}</div>
            </td>
        </tr>
    </table>

    {{-- Halaman Lampiran Foto Bukti Transaksi --}}
    @if (! empty($cfg['show_attachment_images']) && count($attachmentImages) > 0)
        <div class="attachment-page">
            <div class="doc-title" style="margin-top: 0;">LAMPIRAN FOTO BUKTI TRANSAKSI</div>
            <div class="doc-subtitle">{{ $report['period_label'] }} · {{ count($attachmentImages) }} foto bukti terlampir</div>

            <table class="att-grid">
                @foreach (array_chunk($attachmentImages, $imgCols) as $rowChunk)
                    <tr>
                        @foreach ($rowChunk as $img)
                            <td class="att-card" style="width: {{ round(100 / $imgCols, 2) }}%;">
                                @if (! empty($img['data_uri']))
                                    <div class="att-img-box">
                                        <img src="{{ $img['data_uri'] }}" alt="{{ $img['original_name'] }}" class="att-img">
                                    </div>
                                @endif
                                <p class="att-meta-title">{{ $img['reference_no'] }} · {{ $img['trx_date'] }}</p>
                                <p class="att-meta-text">{{ $img['description'] }}</p>
                                <p class="att-meta-text"><strong>{{ $rp((int) $img['amount']) }}</strong> · {{ $img['original_name'] }}</p>
                            </td>
                        @endforeach
                        @for ($empty = count($rowChunk); $empty < $imgCols; $empty++)
                            <td style="width: {{ round(100 / $imgCols, 2) }}%;"></td>
                        @endfor
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    @if ($showFooter && $showPageNumbers)
        <script type="text/php">
            if (isset($pdf)) {
                $font = $fontMetrics->get_font("DejaVu Sans", "normal");
                $size = 7;
                $text = "Halaman {PAGE_NUM} dari {PAGE_COUNT}";
                $w = $pdf->get_width();
                $h = $pdf->get_height();
                $pos = "{{ $cfg['page_number_position'] ?? 'right' }}";
                $textWidth = $fontMetrics->get_text_width("Halaman 99 dari 99", $font, $size);
                $x = match ($pos) {
                    'left' => 24,
                    'center' => ($w - $textWidth) / 2,
                    default => $w - $textWidth - 24,
                };
                $pdf->page_text($x, $h - 24, $text, $font, $size, [0.4, 0.44, 0.52]);
            }
        </script>
    @endif
</body>
</html>
