# ERD, Class Diagram & Catatan Penyesuaian Database
**Proyek:** Rent Vehicles Management System ("Fast & Transparent Rental")  
**Database:** PostgreSQL (Supabase) — Laravel 13

---

## 1. Entity Relationship Diagram (ERD Final)

```mermaid
erDiagram
    USERS ||--o{ REGISTER_FORMS : "submits (as tenant)"
    VEHICLES ||--o{ REGISTER_FORMS : "requested in"
    USERS ||--o{ APPOINTMENTS : "books (as tenant)"
    USERS ||--o{ HANDOVER_CHECKLISTS : "inspects (as field_worker)"
    VEHICLES ||--o{ APPOINTMENTS : "reserved in"
    APPOINTMENTS ||--o{ PAYMENTS : "has"
    APPOINTMENTS ||--o{ HANDOVER_CHECKLISTS : "verified by"
    APPOINTMENTS ||--o{ WHATSAPP_NOTIFICATIONS : "triggers"

    USERS {
        bigint id PK
        string name
        string email UK
        string phone
        string password
        string role "tenant | admin | field_worker"
        timestamp created_at
        timestamp updated_at
    }

    VEHICLES {
        bigint id PK
        string name
        string brand
        string type
        string plate_number UK
        string transmission "automatic | manual"
        tinyint seats
        decimal price_per_day
        string status "available | rented"
        string image_url
        text description
        timestamp created_at
        timestamp updated_at
    }

    REGISTER_FORMS {
        bigint id PK
        bigint tenant_id FK
        bigint vehicle_id FK
        string phone_number
        timestamp appointment_date
        timestamp created_at
        timestamp updated_at
    }

    APPOINTMENTS {
        bigint id PK
        string booking_code UK
        bigint tenant_id FK
        bigint vehicle_id FK
        timestamp pickup_at
        timestamp return_at
        decimal total_price
        string status "pending_payment | confirmed | completed | cancelled"
        uuid qr_token UK
        timestamp qr_issued_at
        timestamp created_at
        timestamp updated_at
    }

    PAYMENTS {
        bigint id PK
        bigint appointment_id FK
        string gateway "midtrans (default)"
        string gateway_order_id UK
        decimal amount
        string status "pending | paid | rejected"
        string snap_token
        text payment_url
        timestamp expires_at
        timestamp paid_at
        timestamp created_at
        timestamp updated_at
    }

    HANDOVER_CHECKLISTS {
        bigint id PK
        bigint appointment_id FK
        bigint field_worker_id FK
        string handover_type "pickup | return"
        string fuel_level "full | 3/4 | 1/2 | 1/4 | empty"
        boolean mirrors_ok
        boolean body_ok
        text notes
        string evidence_photo_url
        timestamp checked_at
        timestamp created_at
        timestamp updated_at
    }

    WHATSAPP_NOTIFICATIONS {
        bigint id PK
        bigint appointment_id FK
        string recipient_phone
        string event_type "payment_pending | payment_approved | reminder_h1h | qr_resend | auto_cancelled"
        text message_body
        string status "queued | sent | failed"
        timestamp sent_at
        timestamp created_at
        timestamp updated_at
    }
```

---

## 2. Class Diagram Final

```mermaid
classDiagram
    class User {
        +int id
        +string name
        +string email
        +string phone
        +string role
        +registerForms()
        +appointments()
        +handoverChecklists()
    }

    class Vehicle {
        +int id
        +string name
        +string brand
        +string type
        +string plate_number
        +string transmission
        +int seats
        +decimal price_per_day
        +string status
        +string image_url
        +string description
        +registerForms()
        +appointments()
        +isAvailableForSlot(pickupAt, returnAt) bool
    }

    class RegisterForm {
        +int id
        +int tenant_id
        +int vehicle_id
        +string phone_number
        +datetime appointment_date
        +tenant()
        +vehicle()
    }

    class Appointment {
        +int id
        +string booking_code
        +int tenant_id
        +int vehicle_id
        +datetime pickup_at
        +datetime return_at
        +decimal total_price
        +string status
        +string qr_token
        +datetime qr_issued_at
        +tenant()
        +vehicle()
        +payments()
        +handoverChecklists()
        +whatsappNotifications()
    }

    class Payment {
        +int id
        +int appointment_id
        +string gateway
        +string gateway_order_id
        +decimal amount
        +string status
        +string snap_token
        +string payment_url
        +datetime expires_at
        +datetime paid_at
        +appointment()
    }

    class HandoverChecklist {
        +int id
        +int appointment_id
        +int field_worker_id
        +string handover_type
        +string fuel_level
        +bool mirrors_ok
        +bool body_ok
        +string notes
        +string evidence_photo_url
        +datetime checked_at
        +appointment()
        +fieldWorker()
    }

    class WhatsappNotification {
        +int id
        +int appointment_id
        +string recipient_phone
        +string event_type
        +string message_body
        +string status
        +datetime sent_at
        +appointment()
    }

    User "1" --> "0..*" RegisterForm : submits
    Vehicle "1" --> "0..*" RegisterForm : selected in
    User "1" --> "0..*" Appointment : books
    Vehicle "1" --> "0..*" Appointment : assigned to
    Appointment "1" --> "0..*" Payment : has
    Appointment "1" --> "0..2" HandoverChecklist : checked via
    User "1" --> "0..*" HandoverChecklist : performs
    Appointment "1" --> "0..*" WhatsappNotification : logs
```

---

## 3. Catatan Penyesuaian ERD & Class Diagram ke Database Laravel

1. **Tabel `users`:** Ditambahkan kolom `phone` (kontak penyewa/WA) dan `role` (`tenant`, `admin`, `field_worker`) untuk pemisahan hak akses middleware.
2. **Tabel `vehicles`:** Disesuaikan dengan implementasi CRUD backend menggunakan kolom `type`, `price_per_day`, `transmission`, `seats`, `plate_number` (unik), dan `status` (`available` / `rented`) beserta composite index `(type, status)`.
3. **Tabel `register_forms`:** Dipertahankan sebagai entitas terpisah sesuai diagram awal, berelasi ke `users` (`tenant_id`) dan `vehicles` (`vehicle_id`) dengan kolom `phone_number` dan `appointment_date` (keduanya *on delete cascade*).
4. **Tabel `appointments`:** Menggunakan `booking_code` unik, `qr_token` (UUID unik), `qr_issued_at`, composite index `(vehicle_id, pickup_at, return_at)` untuk validasi anti double-booking (*Smart Slot Picker*), dan nilai status terstandarisasi: `pending_payment`, `confirmed`, `completed`, `cancelled`.
5. **Tabel `payments`:** Dipisah dari `appointments` dengan nilai status `pending`, `paid`, `rejected`. Saat ini verifikasi pembayaran menggunakan approval manual oleh Admin, sementara kolom `gateway`, `gateway_order_id`, `snap_token`, `payment_url`, dan `expires_at` tetap disiapkan untuk integrasi Midtrans & countdown.
6. **Tabel `handover_checklists` & `whatsapp_notifications`:** Ditambahkan sebagai pendukung fitur *Digital Handover Checklist* (serah-terima Field Worker) dan log notifikasi WhatsApp otomatis pada skema MVP.