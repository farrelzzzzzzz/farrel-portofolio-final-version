    <div class="af-status" hidden role="status" aria-live="polite">
        <div class="af-bar"><i></i></div>
        <p></p>
        <button type="button" class="af-btn af-retry" hidden>Coba lagi</button>
    </div>
    <div class="af-actions">
        <button type="submit" class="af-btn af-primary">{{ $editing ? 'Simpan perubahan' : 'Simpan aset' }}</button>
        <a class="af-btn af-cancel" href="{{ route('admin.assets', $filter) }}">Batal</a>
    </div>
</form>
