<strong class="d-block mb-2"><i class="bi bi-images"></i> Foto Pekerjaan</strong>

@if ($order->photos->isNotEmpty())
    <div class="photo-grid mb-3">
        @foreach ($order->photos as $photo)
            <div class="photo-item">
                <a href="{{ asset('storage/'.$photo->path) }}" target="_blank" rel="noopener">
                    <img src="{{ asset('storage/'.$photo->path) }}" alt="Foto pekerjaan" loading="lazy">
                </a>
                @if ($photoEditable)
                    <form method="POST" action="{{ route('mechanic.photos.destroy', $photo) }}"
                          onsubmit="return confirm('Hapus foto ini?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="photo-del" aria-label="Hapus foto"><i class="bi bi-trash"></i></button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
@endif

@if ($photoEditable)
    @if ($order->photos->count() < 6)
        <form method="POST" action="{{ route('mechanic.jobs.photos.store', $order) }}" enctype="multipart/form-data"
              class="d-flex flex-wrap gap-2 js-once">
            @csrf
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="form-control" style="max-width:340px" required>
            <button type="submit" class="btn-bs btn-sm">Unggah</button>
        </form>
        <div class="text-muted small mt-2">jpg, png, atau webp, maksimal 4 MB. Maksimal 6 foto.</div>
    @else
        <div class="text-muted small">Batas 6 foto tercapai.</div>
    @endif
@endif