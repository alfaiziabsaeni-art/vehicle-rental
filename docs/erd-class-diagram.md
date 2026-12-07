# ERD & Class Diagram — Rent Vehicles Management System

* **Database Engine:** SQLite (`database/database.sqlite`)
* **Backend Framework:** Laravel 13 (PHP 8.3+)
* **Total Tabel Inti:** 7 Tabel (`users`, `vehicles`, `register_forms`, `appointments`, `payments`, `handover_checklists`, `whatsapp_notifications`)

---

## 1. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o{ register_forms : "submits"
    vehicles ||--o{ register_forms : "requested_in"
    users ||--o{ appointments : "books"
    vehicles ||--o{ appointments : "booked_for"
    appointments ||--o{ payments : "paid_via"
    appointments ||--o{ handover_checklists : "checked_in"
    users ||--o{ handover_checklists : "inspects"
    appointments ||--o{ whatsapp_notifications : "notifies"

    users {
        bigint id PK
        string name
        string email UK
        string phone
        string password
        string role "tenant | admin | field_worker"
        timestamp created_at
        timestamp updated_at
    }

    vehicles {
        bigint id PK
        string name
        string brand
        string type "mpv | suv | sedan | hatchback"
        string plate_number UK
        string transmission "automatic | manual"
        smallint seats
        decimal price_per_day
        string status "available | rented"
        string image_url
        timestamp created_at
        timestamp updated_at
    }

    register_forms {
        bigint id PK
        bigint tenant_id FK
        bigint vehicle_id FK
        string phone_number
        datetime appointment_date
        timestamp created_at
        timestamp updated_at
    }

    appointments {
        bigint id PK
        string booking_code UK
        bigint tenant_id FK
        bigint vehicle_id FK
        datetime pickup_at
        datetime return_at
        decimal total_price
        string status "pending_payment | confirmed | in_use | completed | cancelled"
        string qr_token UK
        timestamp qr_issued_at
        text notes
        timestamp created_at
        timestamp updated_at
    }

    payments {
        bigint id PK
        bigint appointment_id FK
        string gateway "manual | midtrans"
        string gateway_order_id UK
        decimal amount
        string status "pending | paid | rejected | expired"
        timestamp expires_at
        timestamp paid_at
        string proof_path
        timestamp created_at
        timestamp updated_at
    }

    handover_checklists {
        bigint id PK
        bigint appointment_id FK
        bigint field_worker_id FK
        string handover_type "pickup | return (UK w/ appointment_id)"
        string fuel_level
        boolean mirrors_ok
        boolean body_ok
        text notes
        string photo_path
        timestamp checked_at
        timestamp created_at
        timestamp updated_at
    }

    whatsapp_notifications {
        bigint id PK
        bigint appointment_id FK
        string recipient_phone
        string event_type
        text message_body
        string status "queued | sent | failed"
        timestamp sent_at
        timestamp created_at
        timestamp updated_at
    }
    ```

### Ringkasan Relasi & Aturan Integritas
* **`users` → `appointments` & `register_forms`:** `One-to-Many` dengan aturan `ON DELETE CASCADE`.
* **`vehicles` → `appointments` & `register_forms`:** `One-to-Many` dengan aturan `ON DELETE CASCADE` pada level skema serta validasi aplikasi agar kendaraan yang punya riwayat booking terlindungi.
* **`appointments` → `payments`:** `One-to-Many` dengan aturan `ON DELETE CASCADE` untuk mendukung riwayat pembayaran ulang jika transaksi sebelumnya ditolak atau kedaluwarsa.
* **`appointments` → `handover_checklists`:** `One-to-Many` maksimal 2 baris per booking (`pickup` dan `return`) lewat composite unique `(appointment_id, handover_type)` dengan `ON DELETE CASCADE`.
* **`users` (Field Worker) → `handover_checklists`:** `One-to-Many` dengan aturan `ON DELETE RESTRICT` supaya riwayat serah terima petugas lapangan terjaga.
* **`appointments` → `whatsapp_notifications`:** `One-to-Many` dengan aturan `ON DELETE CASCADE`.

---

## 2. Class Diagram (Eloquent Models & Services)

```mermaid
classDiagram
    class User {
        +int id
        +string name
        +string email
        +string phone
        +string role
        +appointments() HasMany
        +registerForms() HasMany
        +handoverChecklists() HasMany
        +isAdmin() bool
        +isFieldWorker() bool
        +isTenant() bool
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
        +appointments() HasMany
        +registerForms() HasMany
        +isAvailableBetween(pickup, return) bool
    }

    class RegisterForm {
        +int id
        +int tenant_id
        +int vehicle_id
        +string phone_number
        +datetime appointment_date
        +tenant() BelongsTo
        +vehicle() BelongsTo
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
        +tenant() BelongsTo
        +vehicle() BelongsTo
        +payments() HasMany
        +handoverChecklists() HasMany
        +whatsappNotifications() HasMany
    }

    class Payment {
        +int id
        +int appointment_id
        +string gateway
        +string gateway_order_id
        +decimal amount
        +string status
        +datetime expires_at
        +datetime paid_at
        +string proof_path
        +appointment() BelongsTo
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
        +string photo_path
        +datetime checked_at
        +appointment() BelongsTo
        +fieldWorker() BelongsTo
    }

    class WhatsappNotification {
        +int id
        +int appointment_id
        +string recipient_phone
        +string event_type
        +string message_body
        +string status
        +datetime sent_at
        +appointment() BelongsTo
    }

    class RentalAutomation {
        +cancelExpiredBookings() int
        +sendPickupReminders() int
    }

    class WhatsAppService {
        +send(appointment, eventType, phone, message) WhatsappNotification
    }

    class MidtransService {
        +createSnapTransaction(appointment, payment) string
        +verifySignature(payload) bool
    }

    User "1" --> "*" RegisterForm : submits
    Vehicle "1" --> "*" RegisterForm : referenced in
    User "1" --> "*" Appointment : creates
    Vehicle "1" --> "*" Appointment : reserved in
    Appointment "1" --> "*" Payment : has
    Appointment "1" --> "0..2" HandoverChecklist : documented by
    User "1" --> "*" HandoverChecklist : executes
    Appointment "1" --> "*" WhatsappNotification : logs
    RentalAutomation ..> Appointment : updates expired
    RentalAutomation ..> WhatsAppService : triggers H-1h reminder
    MidtransService ..> Payment : updates status
```