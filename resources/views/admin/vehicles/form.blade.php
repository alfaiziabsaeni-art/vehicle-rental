{{-- Isian form kendaraan, dipakai di halaman tambah & ubah. $vehicle = null saat tambah --}}
<div class="isian-grid">
    <div class="isian">
        <label for="name">Nama kendaraan</label>
        <input type="text" id="name" name="name" value="{{ old('name', $vehicle->name ?? '') }}" placeholder="Toyota Avanza 1.5 G" required>
        @error('name') <div class="salah">{{ $message }}</div> @enderror
    </div>
    <div class="isian">
        <label for="brand">Merk</label>
        <input type="text" id="brand" name="brand" value="{{ old('brand', $vehicle->brand ?? '') }}" placeholder="Toyota" required>
        @error('brand') <div class="salah">{{ $message }}</div> @enderror
    </div>
    <div class="isian">
        <label for="type">Tipe</label>
        <input type="text" id="type" name="type" value="{{ old('type', $vehicle->type ?? '') }}" placeholder="MPV / City car / SUV" required>
        @error('type') <div class="salah">{{ $message }}</div> @enderror
    </div>
    <div class="isian">
        <label for="plate_number">Plat nomor</label>
        <input type="text" id="plate_number" name="plate_number" value="{{ old('plate_number', $vehicle->plate_number ?? '') }}" placeholder="B 1234 ABC" required>
        @error('plate_number') <div class="salah">{{ $message }}</div> @enderror
    </div>
    <div class="isian">
        <label for="transmission">Transmisi</label>
        <select id="transmission" name="transmission" required>
            <option value="automatic" @selected(old('transmission', $vehicle->transmission ?? '') == 'automatic')>Otomatis</option>
            <option value="manual" @selected(old('transmission', $vehicle->transmission ?? '') == 'manual')>Manual</option>
        </select>
        @error('transmission') <div class="salah">{{ $message }}</div> @enderror
    </div>
    <div class="isian">
        <label for="seats">Jumlah kursi</label>
        <input type="number" id="seats" name="seats" min="1" max="20" value="{{ old('seats', $vehicle->seats ?? 4) }}" required>
        @error('seats') <div class="salah">{{ $message }}</div> @enderror
    </div>
    <div class="isian">
        <label for="price_per_day">Harga sewa per hari (Rp)</label>
        <input type="number" id="price_per_day" name="price_per_day" min="0" step="1000" value="{{ old('price_per_day', isset($vehicle) ? (int) $vehicle->price_per_day : '') }}" placeholder="450000" required>
        @error('price_per_day') <div class="salah">{{ $message }}</div> @enderror
    </div>
    <div class="isian">
        <label for="status">Status</label>
        <select id="status" name="status" required>
            <option value="available" @selected(old('status', $vehicle->status ?? 'available') == 'available')>Tersedia</option>
            <option value="rented" @selected(old('status', $vehicle->status ?? '') == 'rented')>Disewa</option>
        </select>
        @error('status') <div class="salah">{{ $message }}</div> @enderror
    </div>
    <div class="isian isian-penuh">
        <label for="image_url">Link foto (opsional)</label>
        <input type="url" id="image_url" name="image_url" value="{{ old('image_url', $vehicle->image_url ?? '') }}" placeholder="https://...">
        @error('image_url') <div class="salah">{{ $message }}</div> @enderror
    </div>
    <div class="isian isian-penuh">
        <label for="description">Deskripsi (opsional)</label>
        <textarea id="description" name="description" placeholder="Contoh: MPV keluarga irit bahan bakar, AC double blower.">{{ old('description', $vehicle->description ?? '') }}</textarea>
        @error('description') <div class="salah">{{ $message }}</div> @enderror
    </div>
</div>