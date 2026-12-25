<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $report['config']['title'] }} — {{ $report['period_label'] }}</title>
    <style>
        @page {
            size: A4 {{ ($orientation ?? 'landscape') === 'portrait' ? 'portrait' : 'landscape' }};
            margin: 12mm 10mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: {{ ($orientation ?? 'landscape') === 'portrait' ? '8px' : '8.5px' }};
            color: #1b1d21;
            line-height: 1.38;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .grid {
            table-layout: fixed;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .header-table {
            border-bottom: 2px solid #1b1d21;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .header-table td {
            vertical-align: middle;
        }
        .logo-cell {
            width: 58px;
            padding-right: 10px;
        }
        .logo-img {
            max-width: 50px;
            max-height: 50px;
        }
        .school-name {
            font-size: 13px;
            font-weight: bold;
            margin: 0 0 2px 0;
        }
        .school-addr {
            font-size: 8.5px;
            color: #555e6d;
            margin: 0;
        }
        .doc-title {
            text-align: center;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 0.4px;
            margin: 8px 0 2px 0;
        }
        .doc-subtitle {
            text-align: center;
            font-size: 9px;
            color: #555e6d;
            margin: 0 0 10px 0;
        }
        .meta-table {
            margin-bottom: 10px;
            font-size: 8.5px;
        }
        .meta-table td {
            padding: 2px 4px;
        }
        .kpi-table {
            margin-bottom: 12px;
            border: 1px solid #d0d5dd;
        }
        .kpi-table td {
            width: 25%;
            padding: 6px 8px;
            border-right: 1px solid #d0d5dd;
            background-color: #fafafa;
        }
        .kpi-table td:last-child {
            border-right: none;
        }
        .kpi-label {
            font-size: 7.5px;
            color: #667085;
            text-transform: uppercase;
        }
        .kpi-value {
            font-size: 11px;
            font-weight: bold;
            margin-top: 2px;
        }
        .text-in { color: #047857; }
        .text-out { color: #be123c; }
        .text-muted { color: #667085; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .section-title {
            font-size: 9.5px;
            font-weight: bold;
            margin: 12px 0 4px 0;
            padding-bottom: 2px;
            border-bottom: 1px solid #e4e7ec;
        }
        .grid th {
            background-color: #f4f5f7;
            border: 1px solid #d0d5dd;
            padding: 4px 5px;
            font-size: 8px;
            font-weight: bold;
            text-align: left;
        }
        .grid td {
            border: 1px solid #e4e7ec;
            padding: 3.5px 5px;
            font-size: 8px;
            vertical-align: top;
        }
        .row-opening td {
            background-color: #f9fafb;
            font-weight: bold;
        }
        .row-total td {
            background-color: #f4f5f7;
            font-weight: bold;
            border-top: 1.5px solid #98a2b3;
        }
        .row-void td {
            color: #64748b;
            text-decoration: line-through;
        }
        .note-small {
            font-size: 7.5px;
            color: #667085;
            margin: 3px 0 0 0;
        }
        .sign-table {
            margin-top: 20px;
            page-break-inside: avoid;
        }
        .sign-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 8.5px;
        }
        .sign-space {
            height: 46px;
        }
        .sign-name {
            font-weight: bold;
            text-decoration: underline;
        }
        .footer-note {
            margin-top: 12px;
            padding-top: 6px;
            border-top: 1px dashed #d0d5dd;
            font-size: 7.5px;
            color: #667085;
        }
    </style>
</head>
<body>
@php
    $rp = fn (int $amount): string => ($amount < 0 ? '-' : '').'Rp'.number_format(abs($amount), 0, ',', '.');
    $cfg = $report['config'];
    $sum = $report['summary'];
@endphp

    {{-- Kop Sekolah --}}
    <table class="header-table">
        <tr>
            @if ($cfg['show_logo'] && !empty($report['school']['logo_data_uri']))
                <td class="logo-cell">
                    <img src="{{ $report['school']['logo_data_uri'] }}" alt="Logo" class="logo-img">
                </td>
            @endif
            <td>
                <div class="school-name">{{ $report['school']['name'] }}</div>
                @if (!empty($report['school']['address']))
                    <div class="school-addr">{{ $report['school']['address'] }}</div>
                @endif
            </td>
        </tr>
    </table>

    <div class="doc-title">{{ $cfg['title'] }}</div>
    @if (!empty($cfg['subtitle']))
        <div class="doc-subtitle">{{ $cfg['subtitle'] }}</div>
    @endif

    <table class="meta-table">
        <tr>
            <td style="width: 15%;"><strong>Periode</strong></td>
            <td style="width: 35%;">: {{ $report['period_label'] }} ({{ $report['period'] }})</td>
            <td style="width: 18%;"><strong>Status Periode</strong></td>
            <td style="width: 32%;">: {{ $report['is_period_closed'] ? 'Tertutup (Terkunci)' : 'Terbuka' }}</td>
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
                    <th style="width: 9%;">Tanggal</th>
                    <th style="width: 10%;">No. Bukti</th>
                    <th style="width: 22%;">Uraian</th>
                    <th style="width: 11%;">Kategori</th>
                    <th style="width: 8%;">Sumber</th>
                    <th style="width: 10%;">Akun</th>
                    <th style="width: 10%;" class="text-right">Masuk</th>
                    <th style="width: 10%;" class="text-right">Keluar</th>
                    <th style="width: 10%;" class="text-right">Saldo</th>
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
                            @if (!empty($row['counterparty']))
                                <br><span class="text-muted">{{ $row['counterparty'] }}</span>
                            @endif
                            @if ($row['status'] === 'void' && !empty($row['void_reason']))
                                <br><span>[BATAL: {{ $row['void_reason'] }}]</span>
                            @endif
                        </td>
                        <td>{{ $row['category']['name'] ?? '—' }}</td>
                        <td>{{ $row['fund_source']['name'] ?? '—' }}</td>
                        <td>{{ $row['account']['name'] ?? '—' }}</td>
                        <td class="text-right {{ $row['type'] === 'in' && $row['status'] === 'posted' ? 'text-in' : '' }}">
                            {{ $row['type'] === 'in' ? $rp((int) $row['amount']) : '—' }}
                        </td>
                        <td class="text-right {{ $row['type'] === 'out' && $row['status'] === 'posted' ? 'text-out' : '' }}">
                            {{ $row['type'] === 'out' ? $rp((int) $row['amount']) : '—' }}
                        </td>
                        <td class="text-right">
                            {{ $row['running_balance'] !== null ? $rp((int) $row['running_balance']) : '—' }}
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
                    <th style="width: 15%;">Jenis</th>
                    <th>Kategori</th>
                    <th style="width: 12%;" class="text-right">Jumlah</th>
                    <th style="width: 22%;" class="text-right">Total Nominal</th>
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
                    <th>Nama Akun</th>
                    <th style="width: 12%;">Tipe</th>
                    <th style="width: 18%;" class="text-right">Saldo Awal</th>
                    <th style="width: 17%;" class="text-right">Masuk</th>
                    <th style="width: 17%;" class="text-right">Keluar</th>
                    <th style="width: 18%;" class="text-right">Saldo Akhir</th>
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

    {{-- Rekap per Sumber Dana (BR-10: hanya arus masuk & keluar, tanpa saldo berjalan) --}}
    @if ($cfg['show_fund_source_recap'])
        <div class="section-title">Rekap Arus per Sumber Dana</div>
        <table class="grid">
            <thead>
                <tr>
                    <th>Sumber Dana</th>
                    <th style="width: 12%;" class="text-right">Transaksi</th>
                    <th style="width: 20%;" class="text-right">Arus Masuk</th>
                    <th style="width: 20%;" class="text-right">Arus Keluar</th>
                    <th style="width: 20%;" class="text-right">Selisih Periode</th>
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

    {{-- Daftar Nomor Bukti & Lampiran (FR-RPT-06) --}}
    @if ($cfg['show_attachment_list'])
        <div class="section-title">Daftar Nomor Bukti &amp; Lampiran</div>
        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 14%;">No. Bukti</th>
                    <th style="width: 11%;">Tanggal</th>
                    <th>Uraian</th>
                    <th style="width: 16%;" class="text-right">Nominal</th>
                    <th style="width: 26%;">Nama Berkas Lampiran</th>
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

    {{-- Blok Tanda Tangan (FR-RPT-03) --}}
    <table class="sign-table">
        <tr>
            <td>
                <div>{!! nl2br(e($report['signers']['left_label'])) !!}</div>
                <div class="sign-space"></div>
                <div class="sign-name">{{ $report['signers']['left_name'] ?: '______________________' }}</div>
            </td>
            <td>
                <div>Dicetak pada {{ $report['generated_at'] }}</div>
                <div>{!! nl2br(e($report['signers']['right_label'])) !!}</div>
                <div class="sign-space" style="height: 34px;"></div>
                <div class="sign-name">{{ $report['signers']['right_name'] ?: '______________________' }}</div>
            </td>
        </tr>
    </table>

    @if (!empty($cfg['footer_note']))
        <div class="footer-note">{{ $cfg['footer_note'] }}</div>
    @endif
</body>
</html>
