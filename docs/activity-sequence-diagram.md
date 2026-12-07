# Activity & Sequence Diagram — Rent Vehicles Management System

* **Database Engine:** SQLite (`database/database.sqlite`)
* **Backend Framework:** Laravel 13 (PHP 8.3+)
* **Aktor Sistem:** `Tenant`, `Admin`, `Field Worker`, dan `Laravel System (RentalAutomation)`

---

## 1. Activity Diagram (Alur End-to-End Penyewaan Kendaraan)

```mermaid
flowchart TD
    Start([Mulai]) --> RegLogin[Tenant Register / Login]
    RegLogin --> Browse[Cari & Filter Katalog Kendaraan]
    Browse --> PickSlot[Pilih Tanggal, Durasi 1-14 Hari & Jam Pickup]
    PickSlot --> CheckSlot{Slot Bentrok?}
    CheckSlot -- Ya --> PickSlot
    CheckSlot -- Tidak --> CreateBooking[Buat Appointment pending_payment & Payment pending 30 Menit]
    CreateBooking --> PayChoice{Metode Pembayaran}
    PayChoice -- Transfer Manual --> ManualPay[Klik Saya Sudah Transfer]
    PayChoice -- Midtrans Sandbox --> MidtransPay[Bayar via Midtrans Snap]
    ManualPay --> CheckTimeout{Lewat 30 Menit Belum Lunas?}
    MidtransPay --> CheckTimeout
    CheckTimeout -- Ya --> AutoCancel[Auto-Cancel Booking & Buka Kembali Slot]
    AutoCancel --> End([Selesai])
    CheckTimeout -- Tidak --> AdminApprove[Admin Approve / Webhook Midtrans Paid]
    AdminApprove --> IssueQR[Status Confirmed, Terbit QR Pass & Kirim WA]
    IssueQR --> PickupScan[Field Worker Scan QR Pass saat Pickup]
    PickupScan --> PickupCheck[Isi Checklist Pickup -> Appointment in_use & Mobil rented]
    PickupCheck --> ReturnScan[Field Worker Scan QR Pass saat Return]
    ReturnScan --> ReturnCheck[Isi Checklist Return -> Appointment completed & Mobil available]
    ReturnCheck --> End
```

---

## 2. Sequence Diagram (Booking, Auto-Cancel, QR Pass & Handover)

```mermaid
sequenceDiagram
    actor Tenant
    participant App as Laravel App
    participant DB as SQLite DB
    actor Admin
    actor FW as Field Worker

    Tenant->>App: Select vehicle & schedule in Smart Slot Picker
    App->>DB: Check schedule conflicts (pending_payment, confirmed, in_use)
    DB-->>App: Slot available
    App->>DB: Save appointment (pending_payment) & payment (expires_at +30m)
    App-->>Tenant: Display checkout page & 30-minute countdown

    alt Unpaid after 30 minutes
        App->>DB: RentalAutomation updates status to cancelled
        App->>DB: Log WhatsApp auto-cancellation notification
    else Tenant pays before deadline
        Tenant->>App: Confirm manual transfer / pay via Midtrans
        Admin->>App: Approve payment (or Midtrans webhook received)
        App->>DB: Update payment to paid, appointment to confirmed & generate qr_token
        App->>DB: Log WhatsApp payment approved + Digital QR Pass link
        App-->>Tenant: Display Digital QR Pass

        Tenant->>FW: Show QR Pass during vehicle pickup
        FW->>App: Scan QR Pass & submit pickup checklist
        App->>DB: Save handover_checklists (pickup), status in_use & vehicle rented

        Tenant->>FW: Return vehicle & show QR Pass
        FW->>App: Scan QR Pass & submit return checklist
        App->>DB: Save handover_checklists (return), status completed & vehicle available
    end
```