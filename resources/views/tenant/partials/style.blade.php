{{-- Style bersama untuk halaman-halaman tenant (booking, pembayaran, QR Pass) --}}
<style>
    .kotak {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 16px;
    }

    .kotak h2 {
        font-size: 17px;
        margin: 0 0 12px;
        color: #0f172a;
    }

    .teks-abu {
        color: #64748b;
        font-size: 14px;
    }

    .badge {
        display: inline-block;
        font-size: 12px;
        font-weight: bold;
        padding: 4px 10px;
        border-radius: 20px;
        background: #f1f5f9;
        color: #475569;
    }

    .badge-kuning { background: #fef3c7; color: #92400e; }
    .badge-hijau  { background: #d1fae5; color: #065f46; }
    .badge-biru   { background: #dbeafe; color: #1e40af; }
    .badge-merah  { background: #fee2e2; color: #991b1b; }

    .tombol {
        display: inline-block;
        padding: 11px 18px;
        border-radius: 8px;
        font-weight: bold;
        font-size: 14px;
        text-decoration: none;
        border: none;
        cursor: pointer;
        text-align: center;
    }

    .tombol-hijau { background: #10b981; color: white; }
    .tombol-hijau:hover { background: #059669; }
    .tombol-gelap { background: #0f172a; color: white; }
    .tombol-putih { background: white; color: #0f172a; border: 1px solid #cbd5e1; }
    .tombol:disabled { background: #e2e8f0; color: #94a3b8; cursor: not-allowed; }

    .tabel {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
    }

    .tabel th {
        text-align: left;
        color: #64748b;
        font-weight: normal;
        padding: 8px 6px;
        border-bottom: 1px solid #e2e8f0;
    }

    .tabel td {
        padding: 10px 6px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: top;
    }

    .baris-info {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px solid #f1f5f9;
        font-size: 15px;
    }

    .baris-info span:first-child { color: #64748b; }
    .baris-info span:last-child { font-weight: bold; color: #0f172a; text-align: right; }

    .kosong {
        text-align: center;
        color: #64748b;
        padding: 40px;
        background: white;
        border-radius: 12px;
        border: 1px dashed #cbd5e1;
    }

    /* Tabel jadi kartu di layar HP */
    @media (max-width: 700px) {
        .tabel thead { display: none; }
        .tabel tr { display: block; border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 10px; padding: 6px 10px; }
        .tabel td { display: flex; justify-content: space-between; gap: 10px; border: none; padding: 6px 0; }
        .tabel td::before { content: attr(data-label); color: #64748b; }
    }
</style>