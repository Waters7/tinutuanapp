<span class="keadaan {{ $operasional['status'] }}">{{ match ($operasional['status']) { 'buka' => __('Buka'), 'istirahat' => __('Istirahat'), default => __('Tutup') } }}</span>
