<form method="post" action="<?php echo e(appUrl('actions/room_action.php')); ?>">
    <input type="hidden" name="csrf_token" value="<?php echo e(csrfToken()); ?>">
    <input type="hidden" name="action" value="<?php echo e($roomFormAction); ?>">
    <?php if ($roomFormAction === 'update') { ?>
        <input type="hidden" name="id_room" value="<?php echo (int) $roomData['id_room']; ?>">
    <?php } ?>
    <div class="row g-3">
        <div class="col-md-7">
            <label class="form-label" for="nama_room">Nama ruangan</label>
            <input class="form-control" type="text" name="nama_room" id="nama_room" maxlength="100" placeholder="Contoh: Small Room" value="<?php echo e($roomData['nama_room']); ?>" required>
        </div>
        <div class="col-md-5">
            <label class="form-label" for="id_type">Tipe ruangan</label>
            <select class="form-select" name="id_type" id="id_type" required>
                <option value="">Pilih tipe ruangan</option>
                <?php foreach ($roomTypes as $roomType) { ?>
                    <option value="<?php echo (int) $roomType['id_type']; ?>" <?php echo (int) $roomData['id_type'] === (int) $roomType['id_type'] ? 'selected' : ''; ?>><?php echo e($roomType['nama_type']); ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="kapasitas_min">Kapasitas minimum</label>
            <input class="form-control" type="number" name="kapasitas_min" id="kapasitas_min" min="1" step="1" value="<?php echo e($roomData['kapasitas_min']); ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="kapasitas_max">Kapasitas maksimum</label>
            <input class="form-control" type="number" name="kapasitas_max" id="kapasitas_max" min="1" step="1" value="<?php echo e($roomData['kapasitas_max']); ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="harga_per_jam">Harga per jam (Rupiah)</label>
            <input class="form-control" type="number" name="harga_per_jam" id="harga_per_jam" min="0.01" step="0.01" placeholder="75000" value="<?php echo e($roomData['harga_per_jam']); ?>" required>
        </div>
        <div class="col-12">
            <label class="form-label" for="deskripsi">Deskripsi ruangan</label>
            <textarea class="form-control" name="deskripsi" id="deskripsi" rows="4" placeholder="Jelaskan suasana dan kegunaan ruangan." required><?php echo e($roomData['deskripsi']); ?></textarea>
        </div>
    </div>

    <h2 class="form-section-title">Fasilitas</h2>
    <div class="facility-options">
        <?php foreach ($facilityList as $facility) { ?>
            <label class="facility-option">
                <input type="checkbox" name="facilities[]" value="<?php echo (int) $facility['id_facility']; ?>" <?php echo in_array((int) $facility['id_facility'], $selectedFacilityIds, true) ? 'checked' : ''; ?>>
                <i class="bi <?php echo e($facility['ikon']); ?>" aria-hidden="true"></i>
                <span><?php echo e($facility['nama_fasilitas']); ?></span>
            </label>
        <?php } ?>
    </div>
    <span class="form-help">Pilih fasilitas yang tersedia di ruangan ini.</span>

    <h2 class="form-section-title">Status publikasi</h2>
    <div class="col-md-5">
        <label class="form-label" for="status">Status ruangan</label>
        <select class="form-select" name="status" id="status" required>
            <option value="aktif" <?php echo $roomData['status'] === 'aktif' ? 'selected' : ''; ?>>Aktif - tampil dan dapat dipesan</option>
            <option value="nonaktif" <?php echo $roomData['status'] === 'nonaktif' ? 'selected' : ''; ?>>Nonaktif - tidak tampil dan tidak dapat dipesan</option>
        </select>
    </div>

    <div class="d-flex gap-2 mt-4">
        <button class="button button--pink" type="submit"><?php echo $roomFormAction === 'create' ? 'Simpan Ruangan' : 'Simpan Perubahan'; ?></button>
        <a class="button button--light-outline" href="<?php echo e(appUrl('admin/rooms/index.php')); ?>">Kembali</a>
    </div>
</form>
