# Hotelio API Specification

**Base URL:** `http://127.0.0.1:8000/api`  
**Format:** JSON  
**Auth:** Bearer Token (Laravel Sanctum)

---

## Conventions

### Request Headers
```
Content-Type: application/json
Accept: application/json
Authorization: Bearer {token}   ← wajib untuk endpoint yang butuh auth
```

### Response Format
Semua response menggunakan format JSON. Untuk endpoint yang mengembalikan list, response menggunakan pagination:
```json
{
  "data": [],
  "current_page": 1,
  "last_page": 5,
  "per_page": 10,
  "total": 48,
  "next_page_url": "...",
  "prev_page_url": null
}
```

### HTTP Status Codes
| Code | Meaning |
|------|---------|
| 200 | OK |
| 201 | Created |
| 401 | Unauthorized — token tidak ada atau tidak valid |
| 403 | Forbidden — token valid tapi role tidak punya akses |
| 404 | Not Found |
| 422 | Unprocessable — validasi gagal |
| 502 | Bad Gateway — error dari payment gateway |

### Roles
| Role | Keterangan |
|------|-----------|
| `customer` | User biasa yang melakukan booking |
| `owner` | Pemilik hotel yang listing properti |
| `admin` | Administrator platform |

---

## 1. Authentication

### POST `/register`
Mendaftarkan akun baru. Role otomatis menjadi `customer`.

**Auth:** Tidak diperlukan

**Request Body:**
```json
{
  "name": "Ilham",
  "email": "ilham@gmail.com",
  "password": "12345678",
  "password_confirmation": "12345678",
  "phone": "081234567890"
}
```

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|-----------|
| name | string | ✓ | Maks 255 karakter |
| email | string | ✓ | Harus unik, format email valid |
| password | string | ✓ | Min 8 karakter |
| password_confirmation | string | ✓ | Harus sama dengan password |
| phone | string | ✗ | Nomor telepon |

**Response 201:**
```json
{
  "message": "Register berhasil",
  "token": "1|abc123...",
  "user": {
    "id": 1,
    "name": "Ilham",
    "email": "ilham@gmail.com",
    "role": "customer",
    "phone": "081234567890",
    "is_active": true,
    "created_at": "2024-04-14T10:00:00.000000Z"
  }
}
```

---

### POST `/login`
Login dan mendapatkan Bearer token.

**Auth:** Tidak diperlukan

**Request Body:**
```json
{
  "email": "ilham@gmail.com",
  "password": "12345678"
}
```

**Response 200:**
```json
{
  "message": "Login berhasil",
  "token": "1|abc123...",
  "user": {
    "id": 1,
    "name": "Ilham",
    "email": "ilham@gmail.com",
    "role": "customer"
  }
}
```

**Response 401:**
```json
{ "message": "Email atau password salah" }
```

**Response 403:**
```json
{ "message": "Akun kamu telah dinonaktifkan" }
```

---

### POST `/logout`
Menghapus token yang sedang aktif (logout device saat ini saja).

**Auth:** Bearer Token (semua role)

**Response 200:**
```json
{ "message": "Logout berhasil" }
```

---

## 2. User

### GET `/user`
Melihat profil sendiri.

**Auth:** Bearer Token (semua role)

**Response 200:**
```json
{
  "id": 1,
  "name": "Ilham",
  "email": "ilham@gmail.com",
  "role": "customer",
  "phone": "081234567890",
  "is_active": true,
  "created_at": "2024-04-14T10:00:00.000000Z"
}
```

---

### PUT `/user`
Update profil sendiri. Semua field bersifat opsional — kirim hanya field yang ingin diubah.

**Auth:** Bearer Token (semua role)

**Request Body:**
```json
{
  "name": "Ilham Updated",
  "email": "ilham.new@gmail.com",
  "phone": "089999999999",
  "password": "newpassword123",
  "password_confirmation": "newpassword123"
}
```

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|-----------|
| name | string | ✗ | Maks 255 karakter |
| email | string | ✗ | Harus unik |
| phone | string | ✗ | |
| password | string | ✗ | Min 8 karakter |
| password_confirmation | string | ✗ | Wajib jika password diisi |

**Response 200:**
```json
{
  "message": "Profil berhasil diupdate",
  "user": { ... }
}
```

---

### GET `/users/{id}`
Melihat profil user lain berdasarkan ID.

**Auth:** Bearer Token — `admin`

**Response 200:**
```json
{
  "id": 5,
  "name": "Budi",
  "email": "budi@gmail.com",
  "role": "customer",
  "is_active": true
}
```

---

### PUT `/users/{id}`
Update data user lain termasuk role.

**Auth:** Bearer Token — `admin`

**Request Body:**
```json
{
  "name": "Budi Updated",
  "email": "budi.new@gmail.com",
  "phone": "081111111111",
  "role": "owner",
  "password": "newpassword123"
}
```

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|-----------|
| name | string | ✗ | |
| email | string | ✗ | |
| phone | string | ✗ | |
| role | string | ✗ | `customer` / `owner` / `admin` |
| password | string | ✗ | Min 8 karakter |

**Response 200:**
```json
{
  "message": "User berhasil diupdate",
  "user": { ... }
}
```

---

### PUT `/users/{id}/toggle-active`
Ban atau unban user. Membalik nilai `is_active`.

**Auth:** Bearer Token — `admin`

**Response 200:**
```json
{
  "message": "User berhasil dinonaktifkan",
  "user": { ... }
}
```

---

## 3. Hotel

### GET `/hotels`
Mencari dan memfilter daftar hotel yang sudah approved. Mendukung pagination.

**Auth:** Tidak diperlukan

**Query Parameters:**

| Parameter | Tipe | Keterangan |
|-----------|------|-----------|
| search | string | Cari berdasarkan nama hotel |
| city | string | Filter berdasarkan kota |
| min_price | number | Harga minimum per malam |
| max_price | number | Harga maksimum per malam |
| capacity | integer | Kapasitas minimum tamu |
| sort_by | string | `rating_avg` / `created_at` / `name` (default: `created_at`) |
| sort_order | string | `asc` / `desc` (default: `desc`) |
| per_page | integer | Jumlah data per halaman (default: 10) |
| page | integer | Halaman ke- (default: 1) |

**Contoh Request:**
```
GET /api/hotels?city=Bandung&min_price=200000&capacity=2&sort_by=rating_avg&sort_order=desc
```

**Response 200:**
```json
{
  "data": [
    {
      "id": 1,
      "name": "Grand Melati Bandung",
      "city": "Bandung",
      "province": "Jawa Barat",
      "rating_avg": 4.5,
      "status": "approved",
      "primary_image": { "image_url": "hotels/foto.jpg" },
      "rooms": [ ... ]
    }
  ],
  "current_page": 1,
  "last_page": 3,
  "total": 25
}
```

---

### GET `/hotels/{id}`
Melihat detail hotel beserta semua kamar, foto, dan review.

**Auth:** Tidak diperlukan

**Response 200:**
```json
{
  "id": 1,
  "name": "Grand Melati Bandung",
  "slug": "grand-melati-bandung-x7k2mq",
  "description": "...",
  "address": "Jl. Asia Afrika No.1",
  "city": "Bandung",
  "province": "Jawa Barat",
  "latitude": -6.9175,
  "longitude": 107.6191,
  "rating_avg": 4.5,
  "status": "approved",
  "owner": { "id": 2, "name": "Owner A" },
  "images": [
    { "id": 1, "image_url": "hotels/foto1.jpg", "is_primary": true }
  ],
  "rooms": [
    {
      "id": 1,
      "name": "Deluxe Room",
      "price_per_night": "450000.00",
      "capacity": 2,
      "available_rooms": 5,
      "facilities": ["WiFi", "AC", "TV"],
      "images": [ ... ]
    }
  ],
  "reviews": [
    {
      "id": 1,
      "rating": 5,
      "comment": "Sangat memuaskan!",
      "user": { "id": 3, "name": "Ilham" }
    }
  ]
}
```

**Response 404:**
```json
{ "message": "No query results for model [Hotel]." }
```

---

### POST `/hotels`
Membuat listing hotel baru. Status otomatis `pending` menunggu approval admin.

**Auth:** Bearer Token — `owner`

**Request Body:**
```json
{
  "name": "Hotel Nusantara Yogyakarta",
  "description": "Hotel mewah di pusat kota Yogyakarta.",
  "address": "Jl. Malioboro No.10",
  "city": "Yogyakarta",
  "province": "DI Yogyakarta",
  "latitude": -7.7956,
  "longitude": 110.3695
}
```

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|-----------|
| name | string | ✓ | Maks 255 karakter |
| description | string | ✗ | |
| address | string | ✓ | |
| city | string | ✓ | Maks 100 karakter |
| province | string | ✓ | Maks 100 karakter |
| latitude | number | ✓ | Antara -90 dan 90 |
| longitude | number | ✓ | Antara -180 dan 180 |

**Response 201:**
```json
{
  "message": "Hotel berhasil dibuat, menunggu persetujuan admin",
  "hotel": {
    "id": 5,
    "name": "Hotel Nusantara Yogyakarta",
    "status": "pending",
    ...
  }
}
```

---

### PUT `/hotels/{id}`
Update data hotel.

**Auth:** Bearer Token — `owner` (hanya hotel miliknya) atau `admin`

**Request Body:** *(semua field opsional)*
```json
{
  "name": "Hotel Nusantara Baru",
  "description": "Deskripsi baru.",
  "address": "Jl. Malioboro No.20",
  "city": "Yogyakarta",
  "province": "DI Yogyakarta",
  "latitude": -7.7956,
  "longitude": 110.3695
}
```

**Response 200:**
```json
{
  "message": "Hotel berhasil diupdate",
  "hotel": { ... }
}
```

**Response 403:**
```json
{ "message": "Kamu bukan pemilik hotel ini" }
```

---

### DELETE `/hotels/{id}`
Menghapus hotel beserta semua kamar dan data terkait (cascade).

**Auth:** Bearer Token — `owner` (hanya hotel miliknya) atau `admin`

**Response 200:**
```json
{ "message": "Hotel berhasil dihapus" }
```

---

### PUT `/hotels/{id}/status`
Approve atau reject hotel oleh admin.

**Auth:** Bearer Token — `admin`

**Request Body:**
```json
{
  "status": "approved",
  "reason": null
}
```

```json
{
  "status": "rejected",
  "reason": "Foto hotel tidak sesuai standar platform."
}
```

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|-----------|
| status | string | ✓ | `approved` atau `rejected` |
| reason | string | ✓ jika rejected | Alasan penolakan |

**Response 200:**
```json
{
  "message": "Status hotel berhasil diupdate",
  "hotel": { ... }
}
```

---

### GET `/owner/hotels`
Melihat semua hotel milik owner yang sedang login.

**Auth:** Bearer Token — `owner`

**Response 200:** *(paginated)*
```json
{
  "data": [
    {
      "id": 1,
      "name": "Grand Melati Bandung",
      "status": "approved",
      "rating_avg": 4.5
    }
  ],
  ...
}
```

---

### POST `/hotels/{id}/images`
Upload satu foto hotel.

**Auth:** Bearer Token — `owner` (hanya hotel miliknya)

**Request:** `multipart/form-data`

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|-----------|
| image | file | ✓ | jpg/jpeg/png/webp, maks 4MB |
| is_primary | boolean | ✓ | Jadikan foto utama? |

**Response 201:**
```json
{
  "message": "foto berhasil diupload",
  "image_url": "hotels/namafile.jpg"
}
```

---

### DELETE `/hotels/{id}/images/{imageId}`
Menghapus foto hotel.

**Auth:** Bearer Token — `owner` (hanya hotel miliknya)

**Response 200:**
```json
{ "message": "Foto berhasil dihapus" }
```

---

## 4. Room

### GET `/hotels/{hotelId}/rooms`
Melihat semua kamar aktif dari hotel tertentu.

**Auth:** Tidak diperlukan

**Response 200:**
```json
{
  "hotel": { "id": 1, "name": "Grand Melati Bandung", "city": "Bandung" },
  "rooms": [
    {
      "id": 1,
      "name": "Deluxe Room",
      "description": "Kamar luas dengan view kota.",
      "price_per_night": "450000.00",
      "capacity": 2,
      "total_rooms": 10,
      "available_rooms": 7,
      "facilities": ["WiFi", "AC", "TV", "Balkon"],
      "is_active": true,
      "images": [ ... ]
    }
  ]
}
```

---

### GET `/hotels/{hotelId}/rooms/{roomId}`
Melihat detail satu kamar.

**Auth:** Tidak diperlukan

**Response 200:**
```json
{
  "id": 1,
  "hotel_id": 1,
  "name": "Deluxe Room",
  "price_per_night": "450000.00",
  "capacity": 2,
  "total_rooms": 10,
  "available_rooms": 7,
  "facilities": ["WiFi", "AC"],
  "is_active": true,
  "images": [ ... ]
}
```

---

### POST `/hotels/{hotelId}/rooms`
Menambah tipe kamar baru ke hotel.

**Auth:** Bearer Token — `owner` (hanya hotel miliknya)

**Request Body:**
```json
{
  "name": "Suite Room",
  "description": "Kamar suite dengan fasilitas premium.",
  "price_per_night": 1500000,
  "capacity": 4,
  "total_rooms": 5,
  "facilities": ["WiFi", "AC", "Bathtub", "Balkon", "City View"]
}
```

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|-----------|
| name | string | ✓ | |
| description | string | ✗ | |
| price_per_night | number | ✓ | Min 0 |
| capacity | integer | ✓ | Min 1 |
| total_rooms | integer | ✓ | Min 1 |
| facilities | array of string | ✗ | |

**Response 201:**
```json
{
  "message": "Kamar berhasil ditambahkan",
  "room": { ... }
}
```

---

### PUT `/hotels/{hotelId}/rooms/{roomId}`
Update data kamar. Semua field opsional.

**Auth:** Bearer Token — `owner` (hanya hotel miliknya)

**Request Body:**
```json
{
  "name": "Suite Room Premium",
  "price_per_night": 1750000,
  "total_rooms": 8,
  "is_active": true
}
```

**Response 200:**
```json
{
  "message": "Kamar berhasil diupdate",
  "room": { ... }
}
```

---

### DELETE `/hotels/{hotelId}/rooms/{roomId}`
Menghapus kamar. Tidak bisa dihapus jika masih ada booking aktif.

**Auth:** Bearer Token — `owner` (hanya hotel miliknya)

**Response 200:**
```json
{ "message": "Kamar berhasil dihapus" }
```

**Response 422:**
```json
{
  "message": "Kamar tidak bisa dihapus karena masih ada booking aktif",
  "active_bookings": 3
}
```

---

### POST `/hotels/{hotelId}/rooms/{roomId}/images`
Upload satu foto kamar.

**Auth:** Bearer Token — `owner` (hanya hotel miliknya)

**Request:** `multipart/form-data`

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|-----------|
| image | file | ✓ | jpg/jpeg/png/webp, maks 4MB |
| is_primary | boolean | ✓ | Jadikan foto utama? |

**Response 201:**
```json
{
  "message": "foto berhasil diupload",
  "image_url": "rooms/namafile.jpg"
}
```

---

### DELETE `/hotels/{hotelId}/rooms/{roomId}/images/{imageId}`
Menghapus foto kamar.

**Auth:** Bearer Token — `owner` (hanya hotel miliknya)

**Response 200:**
```json
{ "message": "Foto berhasil dihapus" }
```

---

## 5. Booking

### GET `/bookings`
Melihat daftar booking. Customer dan owner hanya melihat booking milik sendiri. Admin melihat semua.

**Auth:** Bearer Token (semua role)

**Query Parameters:**

| Parameter | Tipe | Keterangan |
|-----------|------|-----------|
| status | string | Filter: `pending` / `confirmed` / `cancelled` / `completed` |
| page | integer | Halaman ke- |

**Response 200:** *(paginated)*
```json
{
  "data": [
    {
      "id": 1,
      "booking_code": "HTL-AX7KM2QP",
      "check_in": "2024-05-01",
      "check_out": "2024-05-03",
      "total_nights": 2,
      "total_price": "900000.00",
      "status": "confirmed",
      "room": {
        "id": 1,
        "name": "Deluxe Room",
        "hotel": { "id": 1, "name": "Grand Melati Bandung" }
      },
      "payment": {
        "id": 1,
        "amount": "900000.00",
        "method": "bank_transfer"
      }
    }
  ]
}
```

---

### GET `/bookings/{id}`
Melihat detail satu booking beserta payment dan review.

**Auth:** Bearer Token — pemilik booking atau `admin`

**Response 200:**
```json
{
  "id": 1,
  "booking_code": "HTL-AX7KM2QP",
  "check_in": "2024-05-01",
  "check_out": "2024-05-03",
  "total_nights": 2,
  "total_price": "900000.00",
  "status": "confirmed",
  "room": { ... },
  "payment": {
    "id": 1,
    "amount": "900000.00",
    "method": "bank_transfer"
  },
  "review": null
}
```

**Response 403:**
```json
{ "message": "Akses ditolak" }
```

---

### POST `/bookings`
Membuat booking baru dan menginisiasi pembayaran Midtrans. `snap_token` digunakan React untuk menampilkan popup pembayaran.

**Auth:** Bearer Token — `customer`

**Request Body:**
```json
{
  "room_id": 1,
  "check_in": "2024-06-01",
  "check_out": "2024-06-03"
}
```

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|-----------|
| room_id | integer | ✓ | Harus ada di database |
| check_in | date | ✓ | Format YYYY-MM-DD, harus setelah hari ini |
| check_out | date | ✓ | Format YYYY-MM-DD, harus setelah check_in |

**Response 201:**
```json
{
  "message": "Booking berhasil dibuat, silakan selesaikan pembayaran",
  "booking": {
    "id": 10,
    "booking_code": "HTL-AX7KM2QP",
    "check_in": "2024-06-01",
    "check_out": "2024-06-03",
    "total_nights": 2,
    "total_price": "900000.00",
    "status": "pending"
  },
  "snap_token": "abc123xyz..."
}
```

**Response 422:**
```json
{ "message": "Kamar sudah penuh" }
{ "message": "Kamar tidak tersedia" }
{ "message": "Hotel tidak tersedia" }
```

**Response 502:**
```json
{ "message": "Gagal menghubungi payment gateway, silakan coba lagi" }
```

> **Cara pakai snap_token di React:**
> ```javascript
> window.snap.pay(snap_token, { onSuccess, onPending, onError, onClose })
> ```
> Jangan update status booking dari callback React — tunggu webhook dari Midtrans.

---

### PUT `/bookings/{id}/cancel`
Membatalkan booking. Hanya booking berstatus `pending` yang bisa dibatalkan.

**Auth:** Bearer Token — pemilik booking atau `admin`

**Response 200:**
```json
{ "message": "Booking berhasil dibatalkan" }
```

**Response 422:**
```json
{ "message": "Hanya booking dengan status pending yang bisa dibatalkan" }
```

---

### GET `/owner/hotels/{hotelId}/bookings`
Melihat semua booking yang masuk ke hotel tertentu milik owner.

**Auth:** Bearer Token — `owner`

**Query Parameters:**

| Parameter | Tipe | Keterangan |
|-----------|------|-----------|
| page | integer | Halaman ke- |

**Response 200:** *(paginated)*
```json
{
  "data": [
    {
      "id": 1,
      "booking_code": "HTL-AX7KM2QP",
      "status": "confirmed",
      "user": { "id": 3, "name": "Ilham", "email": "ilham@gmail.com", "phone": "081234567890" },
      "room": { "id": 1, "name": "Deluxe Room" },
      "payment": { ... }
    }
  ]
}
```

---

## 6. Payment

### GET `/bookings/{bookingId}/payment`
Melihat detail pembayaran dari sebuah booking.

**Auth:** Bearer Token — pemilik booking atau `admin`

**Response 200:**
```json
{
  "id": 1,
  "booking_id": 10,
  "amount": "900000.00",
  "method": "bank_transfer"
}
```

**Response 404:** Jika booking belum dibayar (belum ada record payment).

---

### POST `/payments/webhook` *(Internal)*
Endpoint ini dipanggil otomatis oleh server Midtrans — **bukan oleh frontend**.

**Auth:** Tidak diperlukan (diverifikasi via signature Midtrans)

**Request Body (dari Midtrans):**
```json
{
  "order_id": "HTL-AX7KM2QP",
  "status_code": "200",
  "gross_amount": "900000.00",
  "transaction_status": "settlement",
  "payment_type": "bank_transfer",
  "signature_key": "hash_sha512..."
}
```

**Behavior:**
| transaction_status | Aksi |
|-------------------|------|
| `settlement` / `capture` | Buat record payment, booking → `confirmed` |
| `cancel` / `deny` / `expire` | Booking → `cancelled`, kembalikan stok kamar |

**Response 200:** Selalu return 200 (Midtrans akan retry jika tidak dapat 200).

---

## 7. Review

### GET `/hotels/{hotelId}/reviews`
Melihat semua review hotel. Diurutkan dari terbaru.

**Auth:** Tidak diperlukan

**Query Parameters:**

| Parameter | Tipe | Keterangan |
|-----------|------|-----------|
| page | integer | Halaman ke- |

**Response 200:** *(paginated)*
```json
{
  "data": [
    {
      "id": 1,
      "rating": 5,
      "comment": "Pelayanan sangat memuaskan!",
      "created_at": "2024-05-03T12:00:00.000000Z",
      "user": { "id": 3, "name": "Ilham" }
    }
  ]
}
```

---

### POST `/hotels/{hotelId}/reviews`
Membuat review untuk hotel. Syarat: harus punya booking `completed` di hotel tersebut, dan belum pernah review booking yang sama.

**Auth:** Bearer Token — `customer`

**Request Body:**
```json
{
  "booking_id": 10,
  "rating": 5,
  "comment": "Pelayanan sangat memuaskan, kamar bersih dan nyaman."
}
```

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|-----------|
| booking_id | integer | ✓ | Harus booking milik sendiri & berstatus completed |
| rating | integer | ✓ | Antara 1 - 5 |
| comment | string | ✗ | Maks 1000 karakter |

**Response 201:**
```json
{
  "message": "Review berhasil ditambahkan",
  "review": {
    "id": 1,
    "rating": 5,
    "comment": "Pelayanan sangat memuaskan!",
    "user": { "id": 3, "name": "Ilham" }
  }
}
```

**Response 422:**
```json
{ "message": "Hanya booking yang sudah selesai yang bisa direview" }
{ "message": "Booking ini sudah pernah direview" }
```

**Response 403:**
```json
{ "message": "Bukan booking milikmu" }
```

---

### PUT `/reviews/{id}`
Update review milik sendiri. Semua field opsional.

**Auth:** Bearer Token — `customer` (hanya review miliknya)

**Request Body:**
```json
{
  "rating": 4,
  "comment": "Review diupdate: secara keseluruhan bagus."
}
```

**Response 200:**
```json
{
  "message": "Review berhasil diupdate",
  "review": { ... }
}
```

---

### DELETE `/reviews/{id}`
Menghapus review.

**Auth:** Bearer Token — `customer` (hanya miliknya) atau `admin`

**Response 200:**
```json
{ "message": "Review berhasil dihapus" }
```

---

## Appendix — Enum Values

| Field | Nilai yang Valid |
|-------|----------------|
| User.role | `customer`, `owner`, `admin` |
| Hotel.status | `pending`, `approved`, `rejected` |
| Booking.status | `pending`, `confirmed`, `cancelled`, `completed` |
| Payment.method | `bank_transfer`, `gopay`, `qris`, `credit_card`, `virtual_account` |
| Review.rating | `1`, `2`, `3`, `4`, `5` |

---

## Appendix — Cara Pakai Foto

URL foto diakses dengan menambahkan prefix `/storage/` ke `image_url`:

```
image_url dari API  : "hotels/abc123.jpg"
URL lengkap         : http://127.0.0.1:8000/storage/hotels/abc123.jpg
```