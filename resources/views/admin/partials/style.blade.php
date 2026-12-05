{{-- Style tambahan untuk halaman Admin & Field Worker (dipakai bersama tenant.partials.style) --}}
<style>
    /* Kartu angka ringkasan */
    .stat-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 12px;
        margin-bottom: 16px;
    }

    .stat {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px;
    }

    .stat small {
        display: block;
        color: #64748b;
        font-size: 13px;
        margin-bottom: 6px;
    }

    .stat b {
        font-size: 24px;
        color: #0f172a;
    }

    .stat-kuning { border-left: 5px solid #f59e0b; }
    .stat-hijau  { border-left: 5px solid #10b981; }
    .stat-biru   { border-left: 5px solid #3b82f6; }

    /* Baris filter di atas tabel */
    .filter-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: end;
        margin-bottom: 14px;
    }

    .filter-bar label {
        display: block;
        font-size: 13px;
        color: #64748b;
        margin-bottom: 4px;
    }

    .filter-bar input,
    .filter-bar select {
        padding: 9px 10px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 14px;
        background: white;
    }

    /* Form isian */
    .isian-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 14px;
    }

    .isian label {
        display: block;
        font-size: 13px;
        color: #475569;
        margin-bottom: 4px;
        font-weight: bold;
    }

    .isian input,
    .isian select,
    .isian textarea {
        width: 100%;
        padding: 10px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 15px;
        background: white;
        font-family: inherit;
    }

    .isian textarea {
        min-height: 90px;
    }

    .isian .salah {
        color: #b91c1c;
        font-size: 13px;
        margin-top: 4px;
    }

    .isian-penuh {
        grid-column: 1 / -1;
    }

    .aksi-form {
        display: flex;
        gap: 8px;
        margin-top: 18px;
    }

    /* Tombol kecil di tabel */
    .tombol-kecil {
        padding: 7px 12px;
        font-size: 13px;
    }

    .tombol-merah { background: #dc2626; color: white; }
    .tombol-merah:hover { background: #b91c1c; }

    .aksi-tabel {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
    }

    .aksi-tabel form {
        margin: 0;
    }

    .atas-halaman {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 14px;
    }
</style>