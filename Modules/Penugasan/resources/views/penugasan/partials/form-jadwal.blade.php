{{-- Jadwal tugas (FR-2.1, FR-2.1a): deadline tanggal + jam opsional, tanpa prioritas dan bobot. --}}
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <label class="form-label" for="tanggalMulai{{ $akhiran }}">Tanggal Mulai <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="tanggalMulai{{ $akhiran }}" name="tanggal_mulai" value="{{ old('tanggal_mulai', now()->toDateString()) }}" required>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="tanggalSelesai{{ $akhiran }}">Tanggal Deadline <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="tanggalSelesai{{ $akhiran }}" name="tanggal_selesai" value="{{ old('tanggal_selesai') ? substr(old('tanggal_selesai'), 0, 10) : '' }}" required>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="jamSelesai{{ $akhiran }}">Jam Deadline <span class="text-muted small">(opsional)</span></label>
        <div class="input-group">
            <input type="time" class="form-control" id="jamSelesai{{ $akhiran }}" name="jam_selesai" value="{{ old('jam_selesai') }}" placeholder="23:59">
            <span class="input-group-text">WIT</span>
        </div>
        <div class="form-text">Kosongkan bila batasnya akhir hari (23.59 WIT).</div>
    </div>
</div>
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <label class="form-label" for="target{{ $akhiran }}">Target</label>
        <input type="number" class="form-control" id="target{{ $akhiran }}" name="target_value" min="0" step="0.01" value="{{ old('target_value') }}" placeholder="Opsional">
    </div>
    <div class="col-md-8">
        <label class="form-label" for="satuan{{ $akhiran }}">Satuan</label>
        <input type="text" class="form-control" id="satuan{{ $akhiran }}" name="satuan" maxlength="30" value="{{ old('satuan') }}" placeholder="dokumen, laporan, kegiatan, dll">
    </div>
</div>
