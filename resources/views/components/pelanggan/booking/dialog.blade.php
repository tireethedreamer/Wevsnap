<dialog x-ref="dialog" class="booking-dialog" aria-labelledby="booking-dialog-title" aria-describedby="booking-dialog-message"
    @cancel="if (submitting) $event.preventDefault()" @click="if ($event.target === $el && !submitting) $el.close()">
    <div class="booking-dialog-content">
        <h2 id="booking-dialog-title" x-text="dialogTitle"></h2>
        <p id="booking-dialog-message" role="status" x-text="dialogMessage"></p>
        <div class="booking-actions">
            <button type="button" class="booking-secondary" @click="$refs.dialog.close()" :disabled="submitting" x-text="dialogKind === 'confirm' ? 'Periksa Kembali' : 'Tutup'" autofocus></button>
            <button type="button" class="booking-primary" x-show="dialogKind === 'confirm'" @click="send()" :disabled="submitting" x-text="submitting ? 'Mengirim…' : 'Kirim Permintaan'"></button>
            <a href="{{ route('beranda') }}" class="booking-primary" x-cloak x-show="dialogKind === 'success'">Kembali ke Beranda</a>
        </div>
    </div>
</dialog>
