<div class="table-responsive mt-2">
    <table class="table table-sm align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Tugas</th>
                <th>Deadline</th>
                <th>Status</th>
                <th>Waktu</th>
                <th>Kualitas</th>
                <th>Capaian</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($tugas as $item)
                <tr>
                    <td><a href="{{ route('penugasan.show', $item['id']) }}">{{ $item['nama_tugas'] }}</a></td>
                    <td class="text-nowrap">{{ $item['deadline'] }}</td>
                    <td>{{ $item['status'] }}</td>
                    <td>{{ $item['ketepatan_waktu'] ?? '—' }}</td>
                    <td>{{ $item['kualitas'] ?? '—' }}</td>
                    <td>{{ $item['capaian'] ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
